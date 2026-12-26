<?php
$err = null; $sent = false; $resetUser = null;
$open = setting('registration') === '1';
if ($page === 'nowe-haslo') {
    $tok = get('t');
    $r = row('SELECT * FROM resets WHERE hash = ? AND expires > ?', [hash('sha256', $tok), time()]);
    $resetUser = $r ? row('SELECT * FROM users WHERE id = ? AND blocked = 0', [$r['user_id']]) : null;
}
$byMail = cfg('mail_method') === 'smtp'; // z działającą pocztą konto powstaje dopiero po kliknięciu linku z e-maila
$later = null; // praca po wysłaniu odpowiedzi
$pend = null;
if ($page === 'potwierdz') $pend = row('SELECT * FROM pending WHERE hash = ? AND expires > ?', [hash('sha256', get('t')), time()]);
$two = $_SESSION['two'] ?? null; $twoUser = null;
if ($page === 'kod') {
    $x = $two && $two['at'] > time() - 600 ? row('SELECT * FROM users WHERE id = ? AND blocked = 0', [$two['id']]) : null;
    if ($x && $x['totp'] && hash_equals($two['mark'], pass_mark($x))) $twoUser = $x;
    else { unset($_SESSION['two']); redirect(url('login')); }
}
$gnew = $_SESSION['google_new'] ?? null;
if ($page === 'google-nowe' && (!$gnew || $gnew['at'] < time() - 900)) { unset($_SESSION['google_new']); redirect(url('login')); }
if ($isPost) {
    $ip = client_key();
    if ($page === 'login') {
        $login = post('login'); $k = 'in' . $ip; $ku = 'iu' . hash('sha256', mb_strtolower($login));
        if (throttled($k, 15, 15) || throttled($ku, 30, 15)) $err = 'Za dużo nieudanych prób. Odczekaj 15 minut albo ustaw nowe hasło.';
        else {
            $u = row('SELECT * FROM users WHERE login = ? OR email = ?', [$login, $login]);
            $ok = password_verify(raw_pass('pass'), $u && has_password($u) ? $u['pass'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            if (!$u || !$ok || !has_password($u)) { hit_attempt($k); hit_attempt($ku); $err = 'Login lub hasło się nie zgadza.'; }
            elseif ($u['blocked']) $err = 'To konto jest zablokowane. Napisz do administratora.';
            else {
                q('DELETE FROM attempts WHERE k IN (?, ?)', [$k, $ku]);
                if (password_needs_rehash($u['pass'], PASSWORD_DEFAULT)) { q('UPDATE users SET pass = ? WHERE id = ?', [password_hash(raw_pass('pass'), PASSWORD_DEFAULT), $u['id']]); $u = row('SELECT * FROM users WHERE id = ?', [$u['id']]); }
                if (weak_password(raw_pass('pass'), [$u['login'], $u['email']])) flash('Twoje hasło łatwo odgadnąć. Zmień je w zakładce Konto.', 'warn');
                finish_login($u, post('remember') === '1');
            }
        }
    } elseif ($page === 'rejestracja' && $open) {
        $k = 'reg' . $ip;
        if (post('www') !== '') redirect(url()); // pole-pułapka dla botów
        $login = post('login'); $mail = post('email');
        if (throttled($k, 15, 60)) $err = 'Za dużo prób założenia konta z tego łącza. Spróbuj za godzinę.';
        else {
            hit_attempt($k); // liczy się każda próba, także nieudana
            $err = password_error(raw_pass('pass'), raw_pass('pass2'), [$login, $mail]) ?? login_error($login, $mail);
            if (!$err && $byMail) {
                // Odpowiedź jest zawsze taka sama. O tym, że konto już istnieje, dowie się tylko właściciel skrzynki.
                $hash = password_hash(raw_pass('pass'), PASSWORD_DEFAULT); $sent = true;
                $later = function () use ($login, $mail, $hash) {
                    $km = 'regm' . hash('sha256', mb_strtolower($mail));
                    if (throttled($km, 3, 60)) return;
                    hit_attempt($km); $site = cfg('base_url');
                    if (email_taken($mail)) $ok = send_mail($mail, 'Masz już konto', "Cześć!\n\nKtoś próbował założyć konto na $site z tym adresem e-mail, ale Ty już je masz.\nJeśli to Ty i nie pamiętasz hasła, ustaw nowe:\n\n$site/" . url('haslo') . "\n\nJeśli to nie Ty, zignoruj tę wiadomość.\n");
                    else {
                        $t = bin2hex(random_bytes(32));
                        q('DELETE FROM pending WHERE expires < ? OR email = ?', [time(), $mail]);
                        q('INSERT INTO pending VALUES (?, ?, ?, ?, ?)', [hash('sha256', $t), $login, $mail, $hash, time() + 86400]);
                        $ok = send_mail($mail, 'Potwierdź konto', "Cześć $login!\n\nŻeby dokończyć zakładanie konta na $site, otwórz ten link w ciągu 24 godzin:\n\n$site/" . url('potwierdz', ['t' => $t]) . "\n\nJeśli to nie Ty, zignoruj tę wiadomość. Konto nie powstanie.\n");
                    }
                    if (!$ok) error_log('Nie udało się wysłać e-maila z potwierdzeniem konta. Sprawdź ustawienia SMTP.');
                };
            } elseif (!$err && email_taken($mail)) $err = 'Nie można założyć konta z tymi danymi. Jeśli masz już konto, zaloguj się albo ustaw nowe hasło.';
            elseif (!$err) { create_user($login, $mail, raw_pass('pass')); login_user(row('SELECT * FROM users WHERE login = ?', [$login]), false); flash('Konto założone. Dodaj swoją pierwszą postać.'); redirect(url()); }
        }
    } elseif ($page === 'potwierdz' && $pend && $open) {
        q('DELETE FROM pending WHERE hash = ?', [$pend['hash']]);
        if (email_taken($pend['email']) || login_error($pend['login'], $pend['email'])) { flash('Ten login został w międzyczasie zajęty. Załóż konto z innym.', 'err'); redirect(url('rejestracja')); }
        insert_user($pend['login'], $pend['email'], $pend['pass']);
        login_user(row('SELECT * FROM users WHERE login = ?', [$pend['login']]), false); flash('Konto założone. Dodaj swoją pierwszą postać.'); redirect(url());
    } elseif ($page === 'google-nowe') {
        $k = 'reg' . $ip;
        if (throttled($k, 15, 60)) $err = 'Za dużo prób założenia konta z tego łącza. Spróbuj za godzinę.';
        elseif (!$open) $err = 'Zakładanie kont jest teraz wyłączone. Poproś administratora o konto.';
        else {
            hit_attempt($k); $err = login_error(post('login'), $gnew['email']);
            if (!$err && (email_taken($gnew['email']) || val('SELECT 1 FROM users WHERE google = ?', [$gnew['sub']]))) { unset($_SESSION['google_new']); flash('To konto już istnieje. Zaloguj się.', 'err'); redirect(url('login')); }
            if (!$err) {
                insert_user(post('login'), $gnew['email'], no_password());
                q('UPDATE users SET google = ?, google_email = ? WHERE login = ?', [$gnew['sub'], $gnew['email'], post('login')]);
                $_SESSION['google_ok'] = time(); flash('Konto założone. Dodaj swoją pierwszą postać.');
                enter(row('SELECT * FROM users WHERE login = ?', [post('login')]), $gnew['remember']);
            }
        }
    } elseif ($page === 'kod') {
        $k = 'kod' . $twoUser['id'];
        if (throttled($k, 8, 15)) $err = 'Za dużo błędnych kodów. Odczekaj 15 minut.';
        elseif (second_factor($twoUser, post('code', 20))) { q('DELETE FROM attempts WHERE k = ?', [$k]); enter($twoUser, $two['remember']); }
        else { hit_attempt($k); $err = 'Ten kod nie pasuje albo został już użyty. Poczekaj na następny.'; }
    } elseif ($page === 'haslo') {
        $k = 'pw' . $ip;
        if (throttled($k, 5, 60)) $err = 'Wysłano już kilka wiadomości. Sprawdź skrzynkę i folder ze spamem albo spróbuj za godzinę.';
        else {
            hit_attempt($k);
            $mail = post('email');
            $later = function () use ($mail) {
                $u = row('SELECT * FROM users WHERE email = ? AND blocked = 0', [$mail]);
                if ($u && !throttled('pwu' . $u['id'], 3, 60)) {
                    hit_attempt('pwu' . $u['id']);
                    $ok = send_mail($u['email'], 'Nowe hasło', "Cześć {$u['login']}!\n\nKtoś poprosił o nowe hasło do Twojego konta na " . cfg('base_url') . ".\nAby je ustawić, otwórz ten link w ciągu godziny:\n\n" . reset_link((int)$u['id'], 60) . "\n\nJeśli to nie Ty, zignoruj tę wiadomość. Hasło się nie zmieni.\n");
                    if (!$ok) error_log('Nie udało się wysłać e-maila z przypomnieniem hasła (użytkownik ' . $u['id'] . ').');
                }
            };
            $sent = true;
        }
    } elseif ($page === 'nowe-haslo' && $resetUser) {
        $err = password_error(raw_pass('pass'), raw_pass('pass2'), [$resetUser['login'], $resetUser['email']]);
        if (!$err) { set_password((int)$resetUser['id'], raw_pass('pass')); logout_user(); flash('Nowe hasło zapisane. Możesz się zalogować.'); redirect(url('login')); }
    }
}
$title = ['login' => 'Logowanie', 'rejestracja' => 'Nowe konto', 'kod' => 'Kod z aplikacji', 'google-nowe' => 'Wybierz login', 'potwierdz' => 'Potwierdź konto', 'haslo' => 'Przypomnienie hasła', 'nowe-haslo' => 'Nowe hasło'][$page];
if ($later) ob_start();
page_top($title, '', 'guest'); ?>
<div class="gate">
<section class="card form-card"><h1><?= $title ?></h1>
<?php if ($err) echo '<p class="msg msg-err" role="alert">' . h($err) . '</p>';
if ($page === 'login'): ?>
<form method="post" action="<?= url('login') ?>"><?= csrf_field(),
 field('Login lub e-mail', 'login', post('login'), 'text', 'required autocomplete="username" autofocus'),
 field('Hasło', 'pass', '', 'password', 'required autocomplete="current-password"') ?>
 <label class="check"><input type="checkbox" name="remember" value="1"> Pamiętaj mnie przez 14 dni</label>
 <button class="btn">Zaloguj się</button></form>
<?= google_button('Zaloguj się przez Google', 'login', true) ?>
<p class="under"><a href="<?= url('haslo') ?>">Nie pamiętam hasła</a><?php if ($open): ?><a href="<?= url('rejestracja') ?>">Załóż konto</a><?php endif ?></p>
<?php elseif ($page === 'google-nowe'): ?>
<p>Zakładasz konto z adresem <?= h($gnew['email']) ?>. Wybierz login, który zobaczą inni gracze.</p>
<form method="post"><?= csrf_field(), field('Login', 'login', post('login'), 'text', 'required minlength="3" maxlength="24" autocomplete="off" autofocus', 'Nie używaj loginu z gry.') ?><button class="btn">Załóż konto</button></form>
<p class="under"><a href="<?= url('login') ?>">Wróć do logowania</a></p>
<?php elseif ($page === 'kod'): ?>
<p>Otwórz aplikację z kodami w telefonie i przepisz 6 cyfr dla tej strony. Nie masz telefonu? Wpisz kod zapasowy.</p>
<form method="post"><?= csrf_field(), field('Kod', 'code', '', 'text', 'required inputmode="text" autocomplete="one-time-code" maxlength="12" autofocus') ?><button class="btn">Zaloguj się</button></form>
<p class="under"><a href="<?= url('login') ?>">Wróć do logowania</a></p>
<?php elseif ($page === 'potwierdz'): if ($pend && $open): ?>
<p>Zakładasz konto <b><?= h($pend['login']) ?></b>.</p><form method="post"><?= csrf_field() ?><button class="btn">Załóż konto</button></form>
<?php else: ?><p>Ten link wygasł albo został już użyty.</p><p class="under"><a href="<?= url('login') ?>">Przejdź do logowania</a></p><?php endif ?>
<?php elseif ($page === 'rejestracja'): if ($sent): ?>
<p>Wysłaliśmy wiadomość na podany adres. Otwórz link z tej wiadomości, żeby dokończyć zakładanie konta. Działa 24 godziny. Zajrzyj też do spamu.</p>
<?php elseif (!$open): ?>
<p>Zakładanie kont jest teraz wyłączone. Poproś administratora o konto.</p>
<?php else: ?>
<form method="post"><?= csrf_field(),
 field('Login', 'login', post('login'), 'text', 'required minlength="3" maxlength="24" autocomplete="username"', 'Nie używaj loginu ani hasła z gry.'),
 field('E-mail', 'email', post('email'), 'email', 'required autocomplete="email"', $byMail ? 'Wyślemy na niego link do dokończenia zakładania konta.' : 'Potrzebny tylko do przypomnienia hasła.'),
 field('Hasło', 'pass', '', 'password', 'required minlength="10" autocomplete="new-password"', 'Co najmniej 10 znaków. Najlepiej kilka niezwiązanych ze sobą słów.'),
 field('Powtórz hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?>
 <p class="trap" aria-hidden="true"><label>Nie wypełniaj <input name="www" tabindex="-1" autocomplete="off"></label></p>
 <button class="btn">Załóż konto</button></form>
<?= google_button('Załóż konto przez Google', 'login') ?>
<?php endif ?><p class="under"><a href="<?= url('login') ?>">Wróć do logowania</a></p>
<?php elseif ($page === 'haslo'): if ($sent): ?>
<p>Jeśli konto z tym adresem istnieje, link do ustawienia hasła jest już w drodze. Działa przez godzinę. Zajrzyj też do spamu.</p>
<?php else: ?>
<p>Podaj e-mail swojego konta. Wyślemy link do ustawienia nowego hasła.</p>
<form method="post"><?= csrf_field(), field('E-mail', 'email', post('email'), 'email', 'required autocomplete="email"') ?><button class="btn">Wyślij link</button></form>
<?php endif ?><p class="under"><a href="<?= url('login') ?>">Wróć do logowania</a></p>
<?php elseif (!$resetUser): ?>
<p>Ten link wygasł albo został już użyty.</p><p class="under"><a href="<?= url('haslo') ?>">Wyślij nowy link</a></p>
<?php else: ?>
<form method="post"><?= csrf_field(), '<input type="text" name="u" value="' . h($resetUser['login']) . '" autocomplete="username" hidden>',
 field('Nowe hasło', 'pass', '', 'password', 'required minlength="10" autocomplete="new-password"', 'Co najmniej 10 znaków. Najlepiej kilka niezwiązanych ze sobą słów.'),
 field('Powtórz hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?><button class="btn">Zapisz hasło</button></form>
<?php endif ?></section>
<aside><p class="end-label">Do końca serwera</p><?= countdown(setting('server_end'), 'count-xl') ?>
<p class="muted">Serwer zamyka się <?= pl_date(setting('server_end'), true) ?>.</p></aside>
</div>
<?php page_end();
if ($later) after_response($later);

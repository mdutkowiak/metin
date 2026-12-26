<?php
$err = null; $sent = false; $resetUser = null;
$open = setting('registration') === '1';
if ($page === 'nowe-haslo') {
    $tok = get('t');
    $r = row('SELECT * FROM resets WHERE hash = ? AND expires > ?', [hash('sha256', $tok), time()]);
    $resetUser = $r ? row('SELECT * FROM users WHERE id = ? AND blocked = 0', [$r['user_id']]) : null;
}
if ($isPost) {
    $ip = client_key();
    if ($page === 'login') {
        $login = post('login'); $k = 'in' . $ip; $ku = 'iu' . hash('sha256', mb_strtolower($login));
        if (throttled($k, 15, 15) || throttled($ku, 30, 15)) $err = 'Za dużo nieudanych prób. Odczekaj 15 minut albo ustaw nowe hasło.';
        else {
            $u = row('SELECT * FROM users WHERE login = ? OR email = ?', [$login, $login]);
            $ok = password_verify(raw_pass('pass'), $u['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            if (!$u || !$ok) { hit_attempt($k); hit_attempt($ku); $err = 'Login lub hasło się nie zgadza.'; }
            elseif ($u['blocked']) $err = 'To konto jest zablokowane. Napisz do administratora.';
            else {
                q('DELETE FROM attempts WHERE k IN (?, ?)', [$k, $ku]);
                if (password_needs_rehash($u['pass'], PASSWORD_DEFAULT)) { q('UPDATE users SET pass = ? WHERE id = ?', [password_hash(raw_pass('pass'), PASSWORD_DEFAULT), $u['id']]); $u = row('SELECT * FROM users WHERE id = ?', [$u['id']]); }
                login_user($u, post('remember') === '1');
                $to = $_SESSION['back'] ?? url(); unset($_SESSION['back']); redirect($to);
            }
        }
    } elseif ($page === 'rejestracja' && $open) {
        $k = 'reg' . $ip;
        if (post('www') !== '') redirect(url()); // pole-pułapka dla botów
        if (throttled($k, 5, 60)) $err = 'Z tego łącza założono już kilka kont. Spróbuj za godzinę.';
        else $err = password_error(raw_pass('pass'), raw_pass('pass2')) ?? create_user(post('login'), post('email'), raw_pass('pass'));
        if (!$err) { hit_attempt($k); login_user(row('SELECT * FROM users WHERE login = ?', [post('login')]), false); flash('Konto założone. Dodaj swoją pierwszą postać.'); redirect(url()); }
    } elseif ($page === 'haslo') {
        $k = 'pw' . $ip;
        if (throttled($k, 5, 60)) $err = 'Wysłano już kilka wiadomości. Sprawdź skrzynkę i folder ze spamem albo spróbuj za godzinę.';
        else {
            hit_attempt($k);
            $u = row('SELECT * FROM users WHERE email = ? AND blocked = 0', [post('email')]);
            if ($u && !throttled('pwu' . $u['id'], 3, 60)) {
                hit_attempt('pwu' . $u['id']);
                $ok = send_mail($u['email'], 'Nowe hasło', "Cześć {$u['login']}!\n\nKtoś poprosił o nowe hasło do Twojego konta na " . cfg('base_url') . ".\nAby je ustawić, otwórz ten link w ciągu godziny:\n\n" . reset_link((int)$u['id'], 60) . "\n\nJeśli to nie Ty, zignoruj tę wiadomość. Hasło się nie zmieni.\n");
                if (!$ok) error_log('Nie udało się wysłać e-maila z przypomnieniem hasła (użytkownik ' . $u['id'] . ').');
            }
            $sent = true;
        }
    } elseif ($page === 'nowe-haslo' && $resetUser) {
        $err = password_error(raw_pass('pass'), raw_pass('pass2'));
        if (!$err) { set_password((int)$resetUser['id'], raw_pass('pass')); logout_user(); flash('Nowe hasło zapisane. Możesz się zalogować.'); redirect(url('login')); }
    }
}
$title = ['login' => 'Logowanie', 'rejestracja' => 'Nowe konto', 'haslo' => 'Przypomnienie hasła', 'nowe-haslo' => 'Nowe hasło'][$page];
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
<p class="under"><a href="<?= url('haslo') ?>">Nie pamiętam hasła</a><?php if ($open): ?><a href="<?= url('rejestracja') ?>">Załóż konto</a><?php endif ?></p>
<?php elseif ($page === 'rejestracja'): if (!$open): ?>
<p>Zakładanie kont jest teraz wyłączone. Poproś administratora o konto.</p>
<?php else: ?>
<form method="post"><?= csrf_field(),
 field('Login', 'login', post('login'), 'text', 'required minlength="3" maxlength="24" autocomplete="username"', 'Nie używaj loginu ani hasła z gry.'),
 field('E-mail', 'email', post('email'), 'email', 'required autocomplete="email"', 'Potrzebny tylko do przypomnienia hasła.'),
 field('Hasło', 'pass', '', 'password', 'required minlength="8" autocomplete="new-password"', 'Co najmniej 8 znaków.'),
 field('Powtórz hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?>
 <p class="trap" aria-hidden="true"><label>Nie wypełniaj <input name="www" tabindex="-1" autocomplete="off"></label></p>
 <button class="btn">Załóż konto</button></form>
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
 field('Nowe hasło', 'pass', '', 'password', 'required minlength="8" autocomplete="new-password"', 'Co najmniej 8 znaków.'),
 field('Powtórz hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?><button class="btn">Zapisz hasło</button></form>
<?php endif ?></section>
<aside><p class="end-label">Do końca serwera</p><?= countdown(setting('server_end'), 'count-xl') ?>
<p class="muted">Serwer zamyka się <?= pl_date(setting('server_end'), true) ?>.</p></aside>
</div>
<?php page_end();

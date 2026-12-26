<?php
$u = user(); $id = (int)$u['id'];
if ($isPost) {
    $k = 'acc' . $u['id'];
    if (throttled($k, 10, 15)) flash('Za dużo nieudanych prób. Odczekaj 15 minut.', 'err');
    elseif (!identity_ok($u)) { if (has_password($u)) hit_attempt($k); flash(has_password($u) ? 'Obecne hasło się nie zgadza.' : 'Najpierw potwierdź tożsamość przez Google.', 'err'); }
    elseif (post('a') === 'google-off') {
        if (!has_password($u)) flash('Najpierw ustaw hasło, bo inaczej nie da się zalogować.', 'err');
        else { q('UPDATE users SET google = NULL, google_email = NULL WHERE id = ?', [$id]); flash('Konto Google odłączone.'); }
    }
    elseif (post('a') === 'pass') {
        if ($e = password_error(raw_pass('pass'), raw_pass('pass2'), [$u['login'], $u['email']])) flash($e, 'err');
        else { set_password((int)$u['id'], raw_pass('pass')); login_user(row('SELECT * FROM users WHERE id = ?', [$u['id']]), false); flash('Hasło zmienione. Inne urządzenia zostały wylogowane.'); }
    } elseif (post('a') === 'email') {
        $m = post('email');
        if (!filter_var($m, FILTER_VALIDATE_EMAIL)) flash('Podaj poprawny adres e-mail.', 'err');
        elseif (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$m, $u['id']])) { hit_attempt($k); flash('Nie można użyć tego adresu e-mail.', 'err'); }
        else { q('UPDATE users SET email = ? WHERE id = ?', [$m, $u['id']]); flash('Adres e-mail zmieniony.'); }
    }
    elseif (post('a') === 'kod-start') $_SESSION['totp'] = totp_secret();
    elseif (post('a') === 'kod-on' && isset($_SESSION['totp']) && !$u['totp']) {
        $step = totp_match($_SESSION['totp'], preg_replace('/\s+/', '', post('code', 12)));
        if ($step === null) { hit_attempt($k); flash('Kod z aplikacji się nie zgadza. Sprawdź, czy telefon ma dobrze ustawioną godzinę.', 'err'); }
        else {
            q('UPDATE users SET totp = ?, totp_step = ? WHERE id = ?', [$_SESSION['totp'], $step, $id]); q('DELETE FROM remember WHERE user_id = ?', [$id]);
            unset($_SESSION['totp']); $_SESSION['codes'] = new_backup_codes($id);
            login_user(row('SELECT * FROM users WHERE id = ?', [$id]), false); flash('Kod z aplikacji włączony. Inne urządzenia zostały wylogowane.');
        }
    } elseif (post('a') === 'kod-off' && $u['totp']) {
        if (!second_factor($u, post('code', 20))) { hit_attempt($k); flash('Kod się nie zgadza albo został już użyty.', 'err'); }
        else { totp_off($id); login_user(row('SELECT * FROM users WHERE id = ?', [$id]), false); flash('Kod z aplikacji wyłączony.'); }
    }
    redirect(url('konto'));
}
$codes = $_SESSION['codes'] ?? null; unset($_SESSION['codes']);
$setup = $u['totp'] ? null : ($_SESSION['totp'] ?? null);
$pw = has_password($u); $oldField = $pw ? field('Obecne hasło', 'old', '', 'password', 'required autocomplete="current-password"') : '';
page_top('Konto', 'konto'); ?>
<h1>Konto <?= h($u['login']) ?></h1>
<?php if (!$pw && !google_fresh()): ?><div class="msg msg-warn"><p>To konto nie ma hasła. Żeby zmienić jego ustawienia, potwierdź, że to Ty.</p><?= google_button('Potwierdź przez Google', 'confirm') ?></div><?php endif ?>
<div class="cols">
<section class="card"><h2><?= $pw ? 'Zmień hasło' : 'Ustaw hasło' ?></h2><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="pass">
<?= $oldField, field('Nowe hasło', 'pass', '', 'password', 'required minlength="10" autocomplete="new-password"', 'Co najmniej 10 znaków. Najlepiej kilka niezwiązanych ze sobą słów.'), field('Powtórz nowe hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?><button class="btn"><?= $pw ? 'Zmień hasło' : 'Ustaw hasło' ?></button></form></section>
<section class="card"><h2>Zmień e-mail</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="email">
<?= field('E-mail', 'email', $u['email'], 'email', 'required autocomplete="email"', 'Tu przyjdzie link, jeśli zapomnisz hasła.'), $oldField ?><button class="btn">Zmień e-mail</button></form></section>
<?php if (google_on() || $u['google']): ?><section class="card" id="google"><h2>Logowanie przez Google</h2>
<?php if ($u['google']): ?><p>Połączone z <?= h($u['google_email']) ?>.</p><?php if ($pw): ?><details class="line"><summary>Odłącz konto Google</summary><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="google-off"><?= $oldField ?><button class="btn">Odłącz Google</button></form></details><?php endif ?>
<?php else: ?><p>Po połączeniu zalogujesz się jednym kliknięciem. Postacie, historia i uprawnienia zostają bez zmian, a hasło nadal będzie działać.</p>
<form method="post" action="<?= url('google') ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="link"><?= $oldField ?><button class="btn">Połącz z Google</button></form><?php endif ?></section><?php endif ?>
<section class="card" id="kod"><h2>Kod z aplikacji przy logowaniu</h2>
<?php if ($codes): ?><p><b>Zapisz kody zapasowe.</b> Każdy zadziała raz, gdy nie będziesz mieć telefonu. Nie pokażemy ich ponownie.</p><ul class="codes"><?php foreach ($codes as $c) echo '<li>' . h($c) . '</li>' ?></ul>
<?php elseif ($u['totp']): ?><p>Włączony. Przy logowaniu, poza hasłem, trzeba podać kod z telefonu.</p><p class="muted">Zostało kodów zapasowych: <?= val('SELECT COUNT(*) FROM backup_codes WHERE user_id = ?', [$id]) ?>. Nowe dostaniesz po wyłączeniu i ponownym włączeniu.</p>
<details class="line"><summary>Wyłącz kod z aplikacji</summary><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="kod-off"><?= $oldField, field('Kod z aplikacji lub zapasowy', 'code', '', 'text', 'required autocomplete="one-time-code" maxlength="12"') ?><button class="btn">Wyłącz kod</button></form></details>
<?php elseif ($setup): $uri = 'otpauth://totp/' . rawurlencode(parse_url(cfg('base_url'), PHP_URL_HOST) . ':' . $u['login']) . '?secret=' . $setup . '&issuer=' . rawurlencode((string)parse_url(cfg('base_url'), PHP_URL_HOST)); ?>
<ol><li>Zainstaluj aplikację z kodami, np. Google Authenticator albo Aegis.</li><li>Zeskanuj nią ten obrazek albo wpisz klucz ręcznie.</li><li>Wpisz poniżej swoje hasło i 6 cyfr z aplikacji.</li></ol>
<div id="qr" data-qr="<?= h($uri) ?>"></div><p>Klucz: <code><?= h(trim(chunk_split($setup, 4, ' '))) ?></code></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="kod-on"><?= $oldField, field('Kod z aplikacji', 'code', '', 'text', 'required inputmode="numeric" autocomplete="one-time-code" maxlength="7"') ?><button class="btn">Włącz kod</button></form>
<script src="assets/qrcode.js"></script><script src="assets/qr.js"></script>
<?php else: ?><p><?= $u['is_admin'] ? '<b>Zalecane dla administratora.</b> ' : '' ?>Nawet jeśli ktoś pozna Twoje hasło, nie zaloguje się bez Twojego telefonu.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="kod-start"><?= $oldField ?><button class="btn">Włącz kod z aplikacji</button></form><?php endif ?></section></div>
<?php page_end();

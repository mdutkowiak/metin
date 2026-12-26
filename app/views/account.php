<?php
$u = user();
if ($isPost) {
    $k = 'acc' . $u['id'];
    if (throttled($k, 10, 15)) flash('Za dużo nieudanych prób. Odczekaj 15 minut.', 'err');
    elseif (!password_verify(raw_pass('old'), $u['pass'])) { hit_attempt($k); flash('Obecne hasło się nie zgadza.', 'err'); }
    elseif (post('a') === 'pass') {
        if ($e = password_error(raw_pass('pass'), raw_pass('pass2'))) flash($e, 'err');
        else { set_password((int)$u['id'], raw_pass('pass')); login_user(row('SELECT * FROM users WHERE id = ?', [$u['id']]), false); flash('Hasło zmienione. Inne urządzenia zostały wylogowane.'); }
    } elseif (post('a') === 'email') {
        $m = post('email');
        if (!filter_var($m, FILTER_VALIDATE_EMAIL)) flash('Podaj poprawny adres e-mail.', 'err');
        elseif (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$m, $u['id']])) flash('Konto z tym adresem e-mail już istnieje.', 'err');
        else { q('UPDATE users SET email = ? WHERE id = ?', [$m, $u['id']]); flash('Adres e-mail zmieniony.'); }
    }
    redirect(url('konto'));
}
page_top('Konto', 'konto'); ?>
<h1>Konto <?= h($u['login']) ?></h1><div class="cols">
<section class="card"><h2>Zmień hasło</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="pass">
<?= field('Obecne hasło', 'old', '', 'password', 'required autocomplete="current-password"'), field('Nowe hasło', 'pass', '', 'password', 'required minlength="8" autocomplete="new-password"', 'Co najmniej 8 znaków.'), field('Powtórz nowe hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?><button class="btn">Zmień hasło</button></form></section>
<section class="card"><h2>Zmień e-mail</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="email">
<?= field('E-mail', 'email', $u['email'], 'email', 'required autocomplete="email"', 'Tu przyjdzie link, jeśli zapomnisz hasła.'), field('Obecne hasło', 'old', '', 'password', 'required autocomplete="current-password"') ?><button class="btn">Zmień e-mail</button></form></section></div>
<?php page_end();

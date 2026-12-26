<?php
$err = null; setup_code();
if ($isPost) {
    $k = 'setup' . client_key();
    if (throttled($k, 10, 30)) $err = 'Za dużo prób. Odczekaj pół godziny.';
    elseif (!hash_equals(setup_code(), strtoupper(post('code')))) { hit_attempt($k); $err = 'Kod się nie zgadza. Znajdziesz go w pliku kod-administratora.txt w folderze z danymi.'; }
    else $err = password_error(raw_pass('pass'), raw_pass('pass2'), [post('login'), post('email')]) ?? create_user(post('login'), post('email'), raw_pass('pass'), true);
    if (!$err) { @unlink(setup_code_file()); login_user(row('SELECT * FROM users LIMIT 1'), false); flash('Konto administratora jest gotowe. Możesz dodać swoją postać.'); redirect(url()); }
}
page_top('Pierwsze uruchomienie', '', 'plain'); ?>
<section class="card form-card"><h1>Załóż konto administratora</h1>
<p>Ten formularz pojawia się tylko raz. Kod jest na serwerze w pliku <b>kod-administratora.txt</b>, w folderze z danymi (w Dockerze: <b>storage/data</b>).</p>
<?php if ($err) echo '<p class="msg msg-err" role="alert">' . h($err) . '</p>' ?>
<form method="post"><?= csrf_field(),
 field('Kod z pliku kod-administratora.txt', 'code', post('code'), 'text', 'required autocomplete="off"'),
 field('Login', 'login', post('login'), 'text', 'required minlength="3" maxlength="24" autocomplete="username"'),
 field('E-mail', 'email', post('email'), 'email', 'required autocomplete="email"', 'Na ten adres przyjdzie link, jeśli zapomnisz hasła.'),
 field('Hasło', 'pass', '', 'password', 'required minlength="10" autocomplete="new-password"', 'Co najmniej 10 znaków. Najlepiej kilka niezwiązanych ze sobą słów.'),
 field('Powtórz hasło', 'pass2', '', 'password', 'required autocomplete="new-password"') ?>
<button class="btn">Załóż konto</button></form></section>
<?php page_end();

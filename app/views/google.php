<?php
$back = user() ? url('konto') : url('login');
if (!google_on()) redirect($back);
if ($isPost) {
    $m = post('mode');
    if (user() && $m === 'link') {
        $k = 'acc' . user()['id'];
        if (user()['google']) redirect($back);
        if (throttled($k, 10, 15)) { flash('Za dużo nieudanych prób. Odczekaj 15 minut.', 'err'); redirect($back); }
        if (!identity_ok(user())) { hit_attempt($k); flash('Obecne hasło się nie zgadza.', 'err'); redirect($back); }
        google_start('link');
    }
    if (user() && $m === 'confirm' && user()['google']) google_start('confirm');
    if (!user() && $m === 'login') google_start('login', post('remember') === '1');
    redirect($back);
}
// Powrót z Google
$g = $_SESSION['google'] ?? null; unset($_SESSION['google']);
if (!$g || $g['at'] < time() - 900 || !hash_equals($g['state'], get('state')) || $g['uid'] !== (user()['id'] ?? null)) { flash('Logowanie przez Google wygasło. Spróbuj jeszcze raz.', 'err'); redirect($back); }
if (get('code') === '') { flash('Logowanie przez Google zostało przerwane.', 'err'); redirect($back); }
try { $id = google_identity($g, get('code')); }
catch (Throwable $e) { error_log($e->getMessage()); flash('Google nie potwierdziło logowania. Spróbuj jeszcze raz.', 'err'); redirect($back); }
$owner = row('SELECT * FROM users WHERE google = ?', [$id['sub']]);

if ($g['mode'] === 'confirm') {
    if ($owner && $owner['id'] === user()['id']) { $_SESSION['google_ok'] = time(); flash('Tożsamość potwierdzona. Przez 10 minut możesz zmieniać ustawienia konta.'); }
    else flash('To inne konto Google niż połączone z tą stroną.', 'err');
    redirect($back);
}
if ($g['mode'] === 'link') {
    if ($owner) flash('To konto Google jest już połączone z innym kontem na tej stronie.', 'err');
    else { q('UPDATE users SET google = ?, google_email = ? WHERE id = ? AND google IS NULL', [$id['sub'], $id['email'], user()['id']]); flash('Połączono z kontem Google ' . $id['email'] . '. Możesz się nim teraz logować.'); }
    redirect($back);
}
if ($owner) {
    if ($owner['blocked']) { flash('To konto jest zablokowane. Napisz do administratora.', 'err'); redirect($back); }
    $_SESSION['google_ok'] = time();
    finish_login($owner, $g['remember']);
}
// Konta z tym samym e-mailem nie łączymy sami: mógł je założyć ktoś obcy, kto wpisał cudzy adres.
if (email_taken($id['email'])) { flash('Masz już tu konto z adresem ' . $id['email'] . '. Zaloguj się hasłem, a potem połącz Google w zakładce Konto.', 'err'); redirect($back); }
if (setting('registration') !== '1') { flash('Zakładanie kont jest teraz wyłączone. Poproś administratora o konto.', 'err'); redirect($back); }
session_regenerate_id(true);
$_SESSION['google_new'] = $id + ['at' => time(), 'remember' => $g['remember']];
redirect(url('google-nowe'));

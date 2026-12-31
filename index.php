<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Warsaw');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
foreach (['lib', 'db', 'exp', 'events', 'auth', 'mail', 'ui', 'uriel', 'totp', 'google', 'metiny', 'party'] as $f) require __DIR__ . "/app/$f.php";

header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'" . (google_on() ? ' ' . preg_replace('~^(https?://[^/]+).*~', '$1', cfg('google_auth')) : '') . "; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
if (is_https()) header('Strict-Transport-Security: max-age=31536000'); // przez rok tylko https
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
set_exception_handler(function (Throwable $e) {
    error_log((string)$e); http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Błąd strony</title><p>Strona nie mogła się wczytać. Sprawdź, czy serwer ma PHP 8.1 lub nowsze z obsługą SQLite i czy folder z danymi ma prawo zapisu. Szczegóły są w dzienniku błędów hostingu.</p>';
});

start_session();
$page = get('s');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($isPost) {
    // Za duży plik: PHP odrzuca wtedy cały formularz razem z kodem zabezpieczającym.
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('Wysłany plik jest za duży. Wybierz obrazek do 1 MB.', 'err'); redirect(url($page)); }
    check_csrf();
}

if (!val('SELECT 1 FROM users LIMIT 1')) { require __DIR__ . '/app/views/start.php'; exit; }

$guest = ['login', 'kod', 'rejestracja', 'potwierdz', 'google-nowe', 'haslo', 'nowe-haslo'];
$member = ['' => 'home', 'postac' => 'character', 'eventy' => 'events', 'event' => 'event', 'konto' => 'account', 'admin' => 'admin', 'uriel' => 'uriel', 'metiny' => 'metiny', 'party' => 'party'];
if ($page === 'wyloguj') { if ($isPost) { logout_user(); flash('Wylogowano.'); } redirect(url()); }
if ($page === 'google') { require __DIR__ . '/app/views/google.php'; exit; }
if (in_array($page, $guest, true)) {
    if (user() && $page !== 'nowe-haslo') redirect(url());
    if (!$isPost) track(['kod' => 'login', 'potwierdz' => 'rejestracja', 'google-nowe' => 'rejestracja'][$page] ?? $page);
    require __DIR__ . '/app/views/guest.php'; exit;
}
if (!isset($member[$page])) { http_response_code(404); $page = ''; if (user()) { flash('Nie ma takiej strony.', 'err'); redirect(url()); } }
if (!user()) {
    if (in_array($page, ['uriel', 'party'], true) || ($page === 'metiny' && isset($_SERVER['HTTP_X_METIN']))) { http_response_code(401); exit; }
    if ($page !== '' && !$isPost) $_SESSION['back'] = url($page, array_diff_key(array_filter($_GET, 'is_string'), ['s' => 1, 'okno' => 1]));
    if ($page !== '') redirect(url('login'));
    track('login'); $page = 'login'; require __DIR__ . '/app/views/guest.php'; exit;
}
if ($page === 'admin' && !user()['is_admin']) { flash('Ta część jest tylko dla administratora.', 'err'); redirect(url()); }
if (!$isPost && !in_array($page, ['admin', 'uriel', 'party'], true) && !isset($_SERVER['HTTP_X_METIN'])) track($page === '' ? 'start' : $page);
require __DIR__ . '/app/views/' . $member[$page] . '.php';

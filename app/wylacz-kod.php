<?php
// Awaryjne wyłączenie kodu z aplikacji. Działa tylko z terminala serwera:
//   docker compose exec -u www-data metin php app/wylacz-kod.php LOGIN
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Europe/Warsaw');
foreach (['lib', 'db', 'totp'] as $f) require __DIR__ . "/$f.php";
$u = row('SELECT id, login FROM users WHERE login = ?', [$argv[1] ?? '']);
if (!$u) { fwrite(STDERR, "Nie ma takiego konta. Użycie: php app/wylacz-kod.php LOGIN\n"); exit(1); }
totp_off((int)$u['id']);
echo "Wyłączono kod z aplikacji dla konta {$u['login']}.\n";

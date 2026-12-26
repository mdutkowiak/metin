<?php
// Ustawienia strony. W Dockerze wpisz je w pliku .env, a nie tutaj.
$e = fn(string $k, string $default): string => ($v = getenv($k)) === false || $v === '' ? $default : $v;
return [
    'base_url'    => rtrim($e('METIN_URL', 'https://metin.daqu.eu'), '/'), // trafia do linków w e-mailach
    'mail_method' => $e('SMTP_HOST', '') === '' ? 'mail' : 'smtp',
    'mail_from'   => $e('MAIL_FROM', 'no-reply@daqu.eu'),
    'smtp_host'   => $e('SMTP_HOST', ''),
    'smtp_port'   => (int)$e('SMTP_PORT', '465'), // 465 = SSL, 587 = STARTTLS
    'smtp_user'   => $e('SMTP_USER', ''),
    'smtp_pass'   => $e('SMTP_PASS', ''),
    // Logowanie przez Google. Puste = wyłączone.
    'google_id'     => $e('GOOGLE_CLIENT_ID', ''),
    'google_secret' => $e('GOOGLE_CLIENT_SECRET', ''),
    'google_auth'   => $e('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth'),
    'google_token'  => $e('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token'),
    'data_dir'    => $e('METIN_DATA', __DIR__ . '/data'), // baza danych i kod administratora
];

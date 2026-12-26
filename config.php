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
    'data_dir'    => $e('METIN_DATA', __DIR__ . '/data'), // baza danych i kod administratora
];

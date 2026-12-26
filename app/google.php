<?php
/** Logowanie przez Google (OpenID Connect, kod autoryzacji z PKCE). */
function google_on(): bool { return cfg('google_id') !== '' && cfg('google_secret') !== ''; }
function has_password(array $u): bool { return $u['pass'][0] !== '!'; } // konto założone przez Google nie ma hasła
function no_password(): string { return '!' . bin2hex(random_bytes(16)); }
function b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

/** Przenosi do Google. $mode: login, link (połącz konto) albo confirm (potwierdź tożsamość). */
function google_start(string $mode, bool $remember = false): never {
    $g = ['mode' => $mode, 'remember' => $remember, 'uid' => user()['id'] ?? null, 'at' => time(),
        'state' => b64url(random_bytes(24)), 'nonce' => b64url(random_bytes(24)), 'verifier' => b64url(random_bytes(48))];
    $_SESSION['google'] = $g;
    redirect(cfg('google_auth') . '?' . http_build_query([
        'client_id' => cfg('google_id'), 'redirect_uri' => cfg('base_url') . '/google.php', 'response_type' => 'code', 'scope' => 'openid email',
        'state' => $g['state'], 'nonce' => $g['nonce'], 'code_challenge' => b64url(hash('sha256', $g['verifier'], true)), 'code_challenge_method' => 'S256', 'prompt' => 'select_account']));
}
/** Wymienia kod na dane konta Google: ['sub', 'email']. Rzuca wyjątek, gdy cokolwiek się nie zgadza. */
function google_identity(array $g, string $code): array {
    $c = curl_init(cfg('google_token'));
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code, 'client_id' => cfg('google_id'), 'client_secret' => cfg('google_secret'), 'redirect_uri' => cfg('base_url') . '/google.php',
        'grant_type' => 'authorization_code', 'code_verifier' => $g['verifier']])]);
    $body = curl_exec($c); $status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    if ($body === false) throw new RuntimeException('Google: ' . curl_error($c));
    $r = json_decode($body, true);
    if ($status !== 200 || !is_string($r['id_token'] ?? null)) throw new RuntimeException('Google: odpowiedź ' . $status . ' ' . (is_string($r['error'] ?? null) ? $r['error'] : ''));
    // Token przyszedł prosto z Google po sprawdzonym https, więc podpisu nie trzeba weryfikować osobno.
    $t = json_decode((string)base64_decode(strtr(explode('.', $r['id_token'])[1] ?? '', '-_', '+/')), true) ?: [];
    if (!in_array($t['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true) || ($t['aud'] ?? '') !== cfg('google_id')
        || (int)($t['exp'] ?? 0) < time() || !is_string($t['nonce'] ?? null) || !hash_equals($g['nonce'], $t['nonce'])
        || !is_string($t['sub'] ?? null) || $t['sub'] === '') throw new RuntimeException('Google: nieprawidłowy token');
    if (($t['email_verified'] ?? false) !== true || !filter_var($t['email'] ?? '', FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Google: niepotwierdzony e-mail');
    return ['sub' => $t['sub'], 'email' => $t['email']];
}
function google_button(string $text, string $mode, bool $remember = false): string {
    if (!google_on()) return '';
    return '<form method="post" action="' . url('google') . '" class="google">' . csrf_field() . '<input type="hidden" name="mode" value="' . $mode . '"><button class="btn btn-2">' . h($text) . '</button>'
        . ($remember ? '<label class="check"><input type="checkbox" name="remember" value="1"> Pamiętaj mnie przez 14 dni</label>' : '') . '</form>';
}
/** Potwierdzenie tożsamości przed zmianami na koncie: hasło albo, gdy go nie ma, świeże logowanie Google. */
function google_fresh(): bool { return ($_SESSION['google_ok'] ?? 0) > time() - 600; }
function identity_ok(array $u): bool { return has_password($u) ? password_verify(raw_pass('old'), $u['pass']) : google_fresh(); }

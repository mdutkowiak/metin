<?php
const REMEMBER_DAYS = 14;
function is_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function start_session(): void {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '43200'); // 12 godzin, żeby odliczanie Uriela nie wylogowało gracza
    session_name('metin_s');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function remember_cookie(string $v, int $exp): void { setcookie('metin_r', $v, ['expires' => $exp, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']); }
function pass_mark(array $u): string { return substr(hash('sha256', $u['pass'] . ($u['totp'] ?? '')), 0, 16); } // zmiana hasła lub włączenie kodu unieważnia inne sesje

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (isset($_SESSION['uid'])) {
        $r = row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
        if ($r && !$r['blocked'] && hash_equals(pass_mark($r), $_SESSION['mark'] ?? '')) $u = $r;
        else unset($_SESSION['uid'], $_SESSION['mark']);
    }
    if (!$u && is_string($_COOKIE['metin_r'] ?? null) && substr_count($_COOKIE['metin_r'], ':') === 1) {
        [$sel, $tok] = explode(':', $_COOKIE['metin_r']);
        $r = row('SELECT * FROM remember WHERE selector = ? AND expires > ?', [$sel, time()]);
        if ($r && hash_equals($r['hash'], hash('sha256', $tok))) {
            $x = row('SELECT * FROM users WHERE id = ? AND blocked = 0', [$r['user_id']]);
            if ($x) { session_regenerate_id(true); $_SESSION['uid'] = $x['id']; $_SESSION['mark'] = pass_mark($x); $u = $x; }
        }
        if (!$u) remember_cookie('', time() - 3600);
    }
    if ($u && $u['last_seen'] !== today()) q('UPDATE users SET last_seen = ? WHERE id = ?', [today(), $u['id']]);
    return $u;
}
function login_user(array $u, bool $remember): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id']; $_SESSION['mark'] = pass_mark($u);
    if ($remember) {
        $sel = bin2hex(random_bytes(9)); $tok = bin2hex(random_bytes(32)); $exp = time() + REMEMBER_DAYS * 86400;
        q('DELETE FROM remember WHERE expires < ?', [time()]);
        q('INSERT INTO remember VALUES (?, ?, ?, ?)', [$sel, hash('sha256', $tok), $u['id'], $exp]);
        remember_cookie("$sel:$tok", $exp);
    }
}
function logout_user(): void {
    if (is_string($_COOKIE['metin_r'] ?? null)) q('DELETE FROM remember WHERE selector = ?', [explode(':', $_COOKIE['metin_r'])[0]]);
    remember_cookie('', time() - 3600);
    $_SESSION = []; session_regenerate_id(true);
}
function set_password(int $id, string $pass): void {
    q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
    q('DELETE FROM remember WHERE user_id = ?', [$id]);
    q('DELETE FROM resets WHERE user_id = ?', [$id]);
}
const PASS_MIN = 10;
/** Czy hasło da się łatwo odgadnąć: popularne, z loginem w środku, same cyfry albo powtórzenia. */
function weak_password(string $p, array $about = []): bool {
    $l = mb_strtolower($p);
    if (mb_strlen($p) < PASS_MIN || ctype_digit($p) || count(array_unique(mb_str_split($l))) < 5) return true;
    foreach ($about as $a) { $a = mb_strtolower(explode('@', $a)[0]); if (mb_strlen($a) >= 4 && str_contains($l, $a)) return true; }
    // „Haslo2026!” to dalej „haslo”: obetnij cyfry i znaki z brzegów, jeśli reszta to prawie całe hasło.
    $core = preg_replace('/^[^\p{L}]+|[^\p{L}]+$/u', '', $l);
    $list = array_flip(file(__DIR__ . '/hasla.txt', FILE_IGNORE_NEW_LINES));
    if (isset($list[$l])) return true;
    if (mb_strlen($l) - mb_strlen($core) <= 6 && isset($list[$core])) return true;
    $half = mb_substr($l, 0, intdiv(mb_strlen($l), 2)); // „metinmetin”
    return $half . $half === $l;
}
function password_error(string $p, string $p2, array $about = []): ?string {
    if (mb_strlen($p) < PASS_MIN) return 'Hasło musi mieć co najmniej ' . PASS_MIN . ' znaków.';
    if (strlen($p) > 72) return 'Hasło jest za długie. Skróć je do 72 znaków.';
    if (weak_password($p, $about)) return 'To hasło łatwo odgadnąć. Połącz np. trzy niezwiązane ze sobą słowa i nie używaj w nim swojego loginu.';
    return $p !== $p2 ? 'Hasła nie są takie same. Wpisz je jeszcze raz.' : null;
}
function raw_pass(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? $v : ''; }
function reset_link(int $userId, int $minutes): string {
    $t = bin2hex(random_bytes(32));
    q('DELETE FROM resets WHERE user_id = ? OR expires < ?', [$userId, time()]);
    q('INSERT INTO resets VALUES (?, ?, ?)', [hash('sha256', $t), $userId, time() + $minutes * 60]);
    return cfg('base_url') . '/' . url('nowe-haslo', ['t' => $t]);
}
function login_error(string $login, string $email): ?string {
    if (!preg_match('/^[\p{L}\p{N}_.-]{3,24}$/u', $login)) return 'Login musi mieć od 3 do 24 znaków: litery, cyfry, kropka, myślnik lub podkreślenie.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Podaj poprawny adres e-mail.';
    return val('SELECT 1 FROM users WHERE login = ?', [$login]) ? 'Ten login jest już zajęty.' : null;
}
function email_taken(string $email): bool { return (bool)val('SELECT 1 FROM users WHERE email = ?', [$email]); }
function insert_user(string $login, string $email, string $hash, bool $admin = false): void {
    q('INSERT INTO users (login, email, pass, is_admin, created) VALUES (?, ?, ?, ?, ?)', [$login, $email, $hash, (int)$admin, today()]);
}
function create_user(string $login, string $email, string $pass, bool $admin = false): ?string {
    if ($e = login_error($login, $email)) return $e;
    if (email_taken($email)) return 'Konto z tym adresem e-mail już istnieje.';
    insert_user($login, $email, password_hash($pass, PASSWORD_DEFAULT), $admin);
    return null;
}
/** Kończy odpowiedź, a resztę robi po jej wysłaniu. Czas odpowiedzi nie zdradza wtedy, czy e-mail jest w bazie. */
function after_response(callable $work): void {
    ignore_user_abort(true); session_write_close();
    if (function_exists('apache_setenv')) @apache_setenv('no-gzip', '1');
    while (ob_get_level() > 1) ob_end_flush();
    header('Content-Length: ' . ob_get_length()); header('Connection: close');
    ob_end_flush(); flush();
    $work();
}
/** Po haśle lub Google: poproś o kod z aplikacji, jeśli jest włączony, a w przeciwnym razie zaloguj. */
function finish_login(array $u, bool $remember): never {
    if ($u['totp']) { session_regenerate_id(true); $_SESSION['two'] = ['id' => $u['id'], 'mark' => pass_mark($u), 'remember' => $remember, 'at' => time()]; redirect(url('kod')); }
    enter($u, $remember);
}
function enter(array $u, bool $remember): never {
    login_user($u, $remember);
    $to = $_SESSION['back'] ?? url(); unset($_SESSION['back'], $_SESSION['two'], $_SESSION['google_new']); redirect($to);
}

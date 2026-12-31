<?php
const DAYS = [1=>'Poniedziałek','Wtorek','Środa','Czwartek','Piątek','Sobota','Niedziela'];
const DAYS_SHORT = [1=>'pon.','wt.','śr.','czw.','pt.','sob.','niedz.'];
const MONTHS = [1=>'stycznia','lutego','marca','kwietnia','maja','czerwca','lipca','sierpnia','września','października','listopada','grudnia'];
const SLOTS = [0 => [0, 12], 12 => [12, 16], 16 => [16, 20], 20 => [20, 24]];
const FOCUS = ['' => 'Bez oznaczenia', 'zarobek' => 'Zarobek', 'exp' => 'Doświadczenie', 'rozwoj' => 'Rozwój postaci', 'walka' => 'Walka'];

function cfg(string $k) { static $c; $c ??= require __DIR__ . '/../config.php'; return $c[$k] ?? null; }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function now(): DateTimeImmutable { static $n; return $n ??= new DateTimeImmutable('now'); }
function today(): string { return now()->format('Y-m-d'); }
function days_between(string $a, string $b): int {
    $u = new DateTimeZone('UTC');
    return (int)round(((new DateTime($b, $u))->getTimestamp() - (new DateTime($a, $u))->getTimestamp()) / 86400);
}
function shift_day(string $d, int $n): string { return (new DateTimeImmutable($d))->modify(($n < 0 ? '' : '+') . $n . ' days')->format('Y-m-d'); }
function num(float $n, int $d = 0): string { return number_format($n, $d, ',', "\u{00A0}"); }
/** Procent bez zbędnych zer po przecinku. */
function pc(float $n, int $d = 2): string { $s = num($n, $d); if (strpos($s, ',') !== false) $s = rtrim(rtrim($s, '0'), ','); return ($s === '-0' ? '0' : $s) . '%'; }
function signed_pc(float $n): string { return ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . pc(abs($n)); }
function short_exp(float $n): string {
    if ($n >= 1e9) return num($n / 1e9, 2) . ' mld';
    if ($n >= 1e6) return num($n / 1e6, 1) . ' mln';
    if ($n >= 1e4) return num($n / 1e3, 0) . ' tys.';
    return num($n);
}
function plural(int $n, string $one, string $few, string $many): string {
    if ($n === 1) return $one;
    $d = $n % 10; $h = $n % 100;
    return ($d >= 2 && $d <= 4 && ($h < 12 || $h > 14)) ? $few : $many;
}
function days_txt(int $n): string { return $n . "\u{00A0}" . plural($n, 'dzień', 'dni', 'dni'); }
function pl_date(string $d, bool $time = false, bool $year = true): string {
    $t = new DateTimeImmutable($d);
    return $t->format('j') . "\u{00A0}" . MONTHS[(int)$t->format('n')] . ($year ? ' ' . $t->format('Y') : '') . ($time ? ', ' . $t->format('H:i') : '');
}
function short_date(string $d): string { $t = new DateTimeImmutable($d); return DAYS_SHORT[(int)$t->format('N')] . ' ' . $t->format('d.m'); }
function url(string $page = '', array $q = []): string { $q = ($page === '' ? [] : ['s' => $page]) + $q; return 'index.php' . ($q ? '?' . http_build_query($q) : ''); }
function redirect(string $to): never { header('Location: ' . $to, true, 303); exit; }
function flash(?string $msg = null, string $type = 'ok'): array {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return []; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function csrf(): string { $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function check_csrf(): void {
    if (!is_string($_POST['_t'] ?? null) || !hash_equals(csrf(), $_POST['_t'])) {
        flash('Formularz stracił ważność. Spróbuj jeszcze raz.', 'err'); redirect(url());
    }
}
function post(string $k, int $max = 200): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? $v : ''; }
function valid_day(string $d): bool { $t = DateTime::createFromFormat('!Y-m-d', $d); return $t && $t->format('Y-m-d') === $d; }
/** Data z pola datetime-local -> "Y-m-d H:i" albo null. */
function input_dt(string $v): ?string { $t = DateTime::createFromFormat('!Y-m-d\TH:i', $v); return $t && $t->format('Y-m-d\TH:i') === $v ? $t->format('Y-m-d H:i') : null; }
function safe_url(string $u): string { return preg_match('~^(https?://|uploads/)[^\s"\'<>]+$~i', $u) ? $u : ''; }
function lines(string $t): array { return explode("\n", str_replace(["\r\n", "\r"], "\n", $t)); }
/** Prosty tekst -> akapity i listy (wiersze zaczynające się od "- "). */
function rich(string $t): string {
    $out = ''; $list = false;
    foreach (lines(trim($t)) as $line) {
        $line = trim($line);
        if (strncmp($line, '- ', 2) === 0) { if (!$list) { $out .= '<ul>'; $list = true; } $out .= '<li>' . h(substr($line, 2)) . '</li>'; continue; }
        if ($list) { $out .= '</ul>'; $list = false; }
        if (strncmp($line, 'obraz:', 6) === 0) { // „obraz: adres | podpis” pokazuje zrzut ekranu
            [$src, $cap] = array_map('trim', explode('|', substr($line, 6), 2)) + [1 => ''];
            if ($src = safe_url($src)) $out .= '<figure><img src="' . h($src) . '" alt="' . h($cap) . '" loading="lazy" referrerpolicy="no-referrer">' . ($cap !== '' ? '<figcaption>' . h($cap) . '</figcaption>' : '') . '</figure>';
            continue;
        }
        if ($line !== '') $out .= '<p>' . h($line) . '</p>';
    }
    return $out . ($list ? '</ul>' : '');
}
function icon(string $src, string $name, string $cls = ''): string {
    $s = safe_url($src);
    $letter = h(mb_substr($name, 0, 1));
    return '<span class="slot ' . $cls . '">' . ($s ? '<img src="' . h($s) . '" alt="" loading="lazy" referrerpolicy="no-referrer" data-letter="' . $letter . '">' : '<i>' . $letter . '</i>') . '</span>';
}
function client_key(): string { return substr(hash('sha256', setting('secret') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 24); }
function throttled(string $key, int $max, int $minutes): bool {
    q('DELETE FROM attempts WHERE at < ?', [time() - 86400]);
    return (int)val('SELECT COUNT(*) FROM attempts WHERE k = ? AND at > ?', [$key, time() - $minutes * 60]) >= $max;
}
function hit_attempt(string $key): void { q('INSERT INTO attempts (k, at) VALUES (?, ?)', [$key, time()]); }
function track(string $page): void {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget/i', $ua)) return;
    $u = user(); // zalogowany gracz to jedna osoba na wszystkich urządzeniach
    $who = $u ? 'gracz' . $u['id'] : ($_SERVER['REMOTE_ADDR'] ?? '') . $ua;
    $v = substr(hash('sha256', setting('secret') . today() . $who), 0, 16); // skrót zmienia się co dzień
    q('INSERT INTO hits (day, page, visitor, n) VALUES (?, ?, ?, 1) ON CONFLICT(day, page, visitor) DO UPDATE SET n = n + 1', [today(), $page, $v]);
}

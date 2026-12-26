<?php
/** Kody z aplikacji (TOTP, RFC 6238): 6 cyfr co 30 sekund, zgodne z Google Authenticator, Aegis itp. */
const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
function totp_secret(): string { $s = ''; foreach (str_split(random_bytes(32)) as $c) $s .= B32[ord($c) & 31]; return $s; }
function totp_at(string $secret, int $step): string {
    $bits = ''; foreach (str_split($secret) as $c) $bits .= str_pad(decbin((int)strpos(B32, $c)), 5, '0', STR_PAD_LEFT);
    $key = ''; foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $key .= chr(bindec($b));
    $h = hash_hmac('sha1', pack('J', $step), $key, true); $o = ord($h[19]) & 15;
    return str_pad((string)((unpack('N', substr($h, $o, 4))[1] & 0x7fffffff) % 1000000), 6, '0', STR_PAD_LEFT);
}
/** Numer pasującego okna czasu albo null. Dopuszcza zegar przesunięty o 30 sekund; $after odrzuca kody już użyte. */
function totp_match(string $secret, string $code, int $after = 0): ?int {
    $now = intdiv(time(), 30); $hit = null;
    foreach ([-1, 0, 1] as $d) if (hash_equals(totp_at($secret, $now + $d), $code) && $now + $d > $after) $hit = $now + $d;
    return $hit;
}
/** Sprawdza kod z aplikacji albo jednorazowy kod zapasowy i od razu oznacza go jako użyty. */
function second_factor(array $u, string $code): bool {
    $code = strtoupper(preg_replace('/[\s-]+/', '', $code));
    if (preg_match('/^\d{6}$/', $code)) {
        $step = totp_match($u['totp'], $code, (int)$u['totp_step']);
        return $step !== null && q('UPDATE users SET totp_step = ? WHERE id = ? AND totp_step < ?', [$step, $u['id'], $step])->rowCount() === 1;
    }
    return strlen($code) === 10 && q('DELETE FROM backup_codes WHERE user_id = ? AND hash = ?', [$u['id'], hash('sha256', $code)])->rowCount() === 1;
}
function new_backup_codes(int $id): array {
    q('DELETE FROM backup_codes WHERE user_id = ?', [$id]); $out = [];
    for ($i = 0; $i < 8; $i++) {
        $c = substr(totp_secret(), 0, 10);
        q('INSERT INTO backup_codes VALUES (?, ?)', [$id, hash('sha256', $c)]); $out[] = substr($c, 0, 5) . '-' . substr($c, 5);
    }
    return $out;
}
function totp_off(int $id): void {
    q('UPDATE users SET totp = NULL, totp_step = 0 WHERE id = ?', [$id]);
    q('DELETE FROM backup_codes WHERE user_id = ?', [$id]);
}

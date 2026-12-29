<?php
/** Przedziały bonusu Uriela: [['from','to','pct','hours'], ...]. Do zmiany w panelu, dział Serwer. */
function uriel_bands(): array { return json_decode(setting('uriel'), true) ?: []; }
function uriel_band(int $level): ?array { foreach (uriel_bands() as $b) if ($level >= $b['from'] && $level <= $b['to']) return $b; return null; }
function hours_txt(float $h): string { return pc_num($h) . "\u{00A0}" . (floor($h) == $h ? plural((int)$h, 'godzina', 'godziny', 'godzin') : 'godziny'); }
function pc_num(float $n): string { return rtrim(rtrim(num($n, 1), '0'), ','); }
/** Trwające i zakończone, ale jeszcze niepotwierdzone bonusy gracza. */
function uriel_list(int $userId): array {
    return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'until' => (int)$r['uriel_until'], 'pct' => (int)$r['uriel_pct']],
        rows('SELECT id, name, uriel_until, uriel_pct FROM characters WHERE user_id = ? AND uriel_until IS NOT NULL ORDER BY uriel_until', [$userId]));
}
const BIO_LEVEL = 30; // od tego poziomu dostępne są Badania Biologa 1
function bio_hours(): float { return (float)(setting('bio_hours') ?: 22); }
function bio_list(int $userId): array {
    return array_map(fn($r) => ['id' => (int)$r['id'], 'until' => (int)$r['bio_until']], rows('SELECT id, bio_until FROM characters WHERE user_id = ? AND bio_until IS NOT NULL', [$userId]));
}
/** Poziom z ostatniego zapisu postaci. */
function char_level(array $c): int { return (int)(val('SELECT level FROM entries WHERE character_id = ? ORDER BY day DESC LIMIT 1', [$c['id']]) ?: $c['start_level']); }
function bio_box(array $c, int $level): string {
    $u = (int)$c['bio_until'];
    if ($level < BIO_LEVEL && !$u) return '';
    $f = fn(string $a) => '<form method="post" action="' . url('uriel') . '" data-uriel="' . (int)$c['id'] . '">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '"><input type="hidden" name="a" value="' . $a . '">';
    if ($u > time()) return '<div class="uriel bio"><span>Biolog</span> ' . countdown('@' . $u) . ' <button type="button" class="link" data-bioset="' . (int)$c['id'] . '">Popraw</button>'
        . $f('bio-stop') . '<button class="link" data-ask="Zatrzymać odliczanie biologa dla postaci ' . h($c['name']) . '?">Zatrzymaj</button></form></div>';
    return '<div class="uriel bio">' . $f('bio-start') . '<button class="btn ' . ($u ? 'ready' : 'btn-2') . '">' . ($u ? 'Biolog: możesz oddać' : 'Biolog') . '</button></form> <small>' . ($u ? 'Kliknij po oddaniu' : 'co ' . hours_txt(bio_hours())) . '</small></div>';
}
/** Oba liczniki postaci. */
function char_timers(array $c, int $level): string { return '<div class="timers" data-timers="' . (int)$c['id'] . '">' . uriel_box($c, $level) . bio_box($c, $level) . '</div>'; }
function uriel_box(array $c, int $level): string {
    $b = uriel_band($level); $on = (int)$c['uriel_until'] > time();
    if (!$b && !$on) return '';
    $o = '<form class="uriel" method="post" action="' . url('uriel') . '" data-uriel="' . (int)$c['id'] . '">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '">';
    if ($on) return $o . '<input type="hidden" name="a" value="stop"><span title="+' . (int)$c['uriel_pct'] . '% doświadczenia">Uriel</span> ' . countdown('@' . $c['uriel_until']) . ' <button class="link" data-ask="Zatrzymać odliczanie bonusu dla postaci ' . h($c['name']) . '?">Zatrzymaj</button></form>';
    return $o . '<input type="hidden" name="a" value="start"><button class="btn btn-2">Uriel</button> <small>+' . (int)$b['pct'] . '% na ' . hours_txt((float)$b['hours']) . '</small></form>';
}

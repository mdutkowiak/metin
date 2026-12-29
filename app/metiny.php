<?php
require_once __DIR__ . '/maps.php';
/** Ustawienia map z panelu: [klucz => ['minutes' => .., 'hidden' => ..]]. */
function metin_config(): array { return json_decode(setting('metiny'), true) ?: []; }
function metin_minutes(string $m): int { return (int)(metin_config()[$m]['minutes'] ?? METIN_MAPS[$m]['minutes']); }
function metin_maps(): array { $c = metin_config(); return array_filter(METIN_MAPS, fn($k) => empty($c[$k]['hidden']), ARRAY_FILTER_USE_KEY); }
function metin_color(string $map, string $stone): string { return METIN_COLORS[(int)array_search($stone, array_map('strval', array_keys(METIN_MAPS[$map]['stones'])), true)]; }
function metin_levels(string $m): string {
    $l = array_unique(array_map(fn($s) => METIN_STONES[$s]['level'], array_keys(METIN_MAPS[$m]['stones'])));
    return count($l) > 1 ? min($l) . '–' . max($l) : (string)min($l);
}
/** Licznik działa w kółko: 'until' to koniec pierwszej rundy, kolejne wypadają co 'len' sekund. */
function metin_timer(array $r): array {
    $len = (int)$r['len'] ?: metin_minutes($r['map']) * 60;
    return ['m' => $r['map'], 'c' => (int)$r['ch'], 'until' => (int)$r['until'], 'len' => $len, 'started' => (int)($r['started'] ?? $r['until'] - $len), 'by' => $r['login'] ?? 'usunięte konto'];
}
function metin_timers(): array {
    return array_map('metin_timer', array_filter(rows('SELECT t.*, u.login FROM metin_timers t LEFT JOIN users u ON u.id = t.user_id'), fn($r) => isset(METIN_MAPS[$r['map']])));
}
/** Koniec trwającej rundy. */
function metin_round_end(array $t, int $now): int { return $now < $t['until'] ? $t['until'] : $t['until'] + (intdiv($now - $t['until'], $t['len']) + 1) * $t['len']; }
function metin_marks(string $map): array {
    $me = user();
    return array_map(fn($r) => ['id' => (int)$r['id'], 's' => $r['stone'], 'x' => (int)$r['x'], 'y' => (int)$r['y'], 'by' => $r['login'], 'del' => (bool)$me['is_admin'] || (int)$r['user_id'] === (int)$me['id']],
        rows('SELECT k.*, u.login FROM metin_marks k JOIN users u ON u.id = k.user_id WHERE k.map = ? ORDER BY k.id', [$map]));
}
/** Mapa: podkład z wiki, obszary i miejsce na znaczniki. Nakładane kawałki zasłaniają pomalowane fragmenty podkładu. */
function metin_svg(string $key): string {
    $m = METIN_MAPS[$key]; $h = (int)round(1000 * $m['ratio']);
    $o = '<svg id="mapa" viewBox="0 0 1000 ' . $h . '" role="img" aria-label="Mapa: ' . h($m['name']) . '" data-h="' . $h . '">';
    foreach ($m['layers'] as $i => [$src, $rects, $light]) {
        $clip = '';
        if ($rects) {
            $o .= '<clipPath id="kawalek' . $i . '">';
            foreach (explode(';', $rects) as $r) { [$x, $y, $w, $hh] = explode(',', $r); $o .= '<rect x="' . $x . '" y="' . $y * $h / 1000 . '" width="' . $w . '" height="' . $hh * $h / 1000 . '"/>'; }
            $o .= '</clipPath>'; $clip = ' clip-path="url(#kawalek' . $i . ')"';
        }
        $o .= '<image href="' . h($src) . '" width="1000" height="' . $h . '" preserveAspectRatio="none"' . $clip . ($light != 1 ? ' style="filter:brightness(' . $light . ')"' : '') . '/>';
    }
    $o .= '<g id="obszary">';
    foreach ($m['stones'] as $s => $d) foreach (array_filter(explode('|', $d['zones'])) as $z) {
        $p = implode(' ', array_map(function ($q) use ($h) { [$x, $y] = explode(',', $q); return $x . ',' . round($y * $h / 1000); }, explode(' ', $z)));
        $o .= '<polygon data-s="' . $s . '" points="' . $p . '" style="--k:' . metin_color($key, (string)$s) . '"/>';
    }
    return $o . '</g><g id="znaczniki"></g></svg>';
}

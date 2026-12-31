<?php
function event_items(array $e): array {
    $out = [];
    foreach (lines($e['items']) as $l) {
        if (trim($l) === '') continue;
        $p = array_map('trim', explode('|', $l, 3));
        $out[] = ['name' => $p[0], 'image' => $p[1] ?? '', 'price' => $p[2] ?? ''];
    }
    return $out;
}
function weekly_events(): array { $o = []; foreach (rows("SELECT * FROM events WHERE kind = 'weekly' AND visible = 1 ORDER BY id") as $e) $o[$e['id']] = $e; return $o; }
/** [dzień tygodnia][godzina startu] => lista eventów */
function week_plan(): array {
    $ev = weekly_events(); $plan = [];
    foreach (rows('SELECT * FROM slots ORDER BY event_id') as $s) if (isset($ev[$s['event_id']])) $plan[$s['weekday']][$s['hour']][] = $ev[$s['event_id']];
    return $plan;
}
function current_slot(): int { $h = (int)now()->format('G'); foreach (SLOTS as $k => [$a, $b]) if ($h >= $a && $h < $b) return $k; return 0; }
function slot_end(): DateTimeImmutable { $e = SLOTS[current_slot()][1]; return $e === 24 ? now()->modify('tomorrow') : now()->setTime($e, 0); }
function extra_events(string $which): array {
    $n = now()->format('Y-m-d H:i');
    $w = ['active' => 'starts_at <= :n AND ends_at >= :n', 'upcoming' => 'starts_at > :n', 'past' => 'ends_at < :n'][$which];
    return rows("SELECT * FROM events WHERE kind = 'extra' AND visible = 1 AND $w ORDER BY " . ($which === 'past' ? 'ends_at DESC' : ($which === 'upcoming' ? 'starts_at' : 'ends_at')), [':n' => $n]);
}
/** Krótki event (do 2 dni): liczą się godziny, więc trafia do „Teraz w grze”. */
function is_short(array $e): bool { return $e['kind'] === 'extra' && strtotime($e['ends_at']) - strtotime($e['starts_at']) <= 2 * 86400; }
function event_when(array $e): string {
    if ($e['kind'] === 'extra') return 'Od ' . pl_date($e['starts_at'], true) . ' do ' . pl_date($e['ends_at'], true);
    $by = [];
    foreach (rows('SELECT weekday, hour FROM slots WHERE event_id = ? ORDER BY hour, weekday', [$e['id']]) as $s) $by[$s['hour']][] = $s['weekday'];
    $t = [];
    foreach ($by as $h => $d) $t[] = (count($d) === 7 ? 'codziennie' : implode(', ', array_map(fn($x) => DAYS_SHORT[$x], $d))) . ' ' . slot_label($h);
    return $t ? ucfirst(implode('; ', $t)) : 'Bez terminu w planie tygodnia';
}
function slot_label(int $h): string { return sprintf('%02d:00–%02d:00', SLOTS[$h][0], SLOTS[$h][1]); }
/** Nazwa eventu otwierająca okienko ze szczegółami; bez JavaScriptu prowadzi na podstronę. */
function event_link(array $e, string $inner = ''): string {
    return '<a class="ev" href="' . h(url('event', ['id' => $e['id']])) . '" data-event>' . ($inner ?: h($e['name'])) . '</a>';
}
function focus_tag(array $e): string { return $e['focus'] ? '<span class="tag tag-' . h($e['focus']) . '">' . h(FOCUS[$e['focus']] ?? '') . '</span>' : ''; }

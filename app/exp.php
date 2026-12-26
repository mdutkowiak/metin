<?php
// Doświadczenie wymagane na każdym poziomie (źródło: pl-wiki.metin2, hasło „Doświadczenie”).
const EXP_TABLE = [1=>300,800,1500,2500,4300,7200,11000,17000,24000,33000,43000,58000,76000,100000,130000,169000,219000,283000,365000,472000,
610000,705000,813000,937000,1077000,1237000,1418000,1624000,1857000,2122000,2421000,2761000,3145000,3580000,4073000,4632000,5194000,5717000,6264000,6837000,
7600000,8274000,8990000,9753000,10560000,11410000,12320000,13270000,14280000,15340000,16870000,18960000,19980000,21420000,22930000,24580000,26200000,27960000,29800000,32780000,
36060000,39670000,43640000,48000000,52800000,58080000,63890000,70280000,77310000,85040000,93540000,102900000,113200000,121000000,137000000,150700000,165700000,236990000,260650000,286780000,
315000000,346970000,381680000,419770000,461760000,508040000,558740000,614640000,676130000,743130000,1041222000,1145344200,1259878620,1385866482,1524453130,1676898443,1844588288,2029047116,2050000000,2150000000,
2210000000,2250000000,2280000000,2310000000,2330000000,2350000000,2370000000,2390000000,2400000000,2410000000,2420000000,2430000000,2440000000,2450000000,2460000000,2470000000,2480000000,2490000000,2500000000,
2500000000]; // 120: jedna kulka (25%) to 625 000 000, pełny pasek liczony jako 4 kulki

const GOAL_LEVEL = 120;
const GOAL_PCT = 25.0;

function exp_total(int $level, float $pct): float {
    static $cum = null;
    if ($cum === null) { $cum = [1 => 0.0]; foreach (EXP_TABLE as $l => $n) $cum[$l + 1] = $cum[$l] + $n; }
    return $cum[$level] + EXP_TABLE[$level] * $pct / 100;
}
function exp_goal(): float { return exp_total(GOAL_LEVEL, GOAL_PCT); }
/** Zamienia sumę EXP na [poziom, procent]. */
function exp_position(float $exp): array {
    $exp = max(0.0, min($exp, exp_goal()));
    for ($l = GOAL_LEVEL; $l > 1; $l--) if ($exp >= exp_total($l, 0) - 0.5) break;
    return [$l, max(0.0, min(100.0, ($exp - exp_total($l, 0)) / EXP_TABLE[$l] * 100))];
}
/** Punkty procentowe: jeden pełny poziom = 100%. */
function pp(int $level, float $pct): float { return $level * 100 + $pct; }
function pp_left(int $level, float $pct): float { return max(0.0, pp(GOAL_LEVEL, GOAL_PCT) - pp($level, $pct)); }
function exp_left(int $level, float $pct): float { return max(0.0, exp_goal() - exp_total($level, $pct)); }

/**
 * Liczy wszystko, co strona pokazuje o postaci.
 * $entries: wpisy dzienne rosnąco po dniu [day, level, pct].
 */
function progress(array $c, array $entries, string $today, string $serverEnd): array {
    $prev = ['day' => $c['start_day'], 'level' => (int)$c['start_level'], 'pct' => (float)$c['start_pct']];
    $history = []; $beforeToday = $prev;
    foreach ($entries as $e) {
        $e['level'] = (int)$e['level']; $e['pct'] = (float)$e['pct'];
        $e['gain_pp'] = pp($e['level'], $e['pct']) - pp($prev['level'], $prev['pct']);
        $e['gain_exp'] = exp_total($e['level'], $e['pct']) - exp_total($prev['level'], $prev['pct']);
        $e['left_pp'] = pp_left($e['level'], $e['pct']);
        $e['span'] = max(1, days_between($prev['day'], $e['day']));
        $history[] = $e;
        if ($e['day'] < $today) $beforeToday = $e;
        $prev = $e;
    }
    $level = $prev['level']; $pct = $prev['pct'];
    $deadline = $c['target_day'] ?: substr($serverEnd, 0, 10);
    if ($deadline > substr($serverEnd, 0, 10)) $deadline = substr($serverEnd, 0, 10);
    $days = max(1, days_between($today, $deadline)); // dzień terminu się nie liczy, serwer zamyka się rano
    $leftExp = exp_left($level, $pct);
    $morningExp = exp_total($beforeToday['level'], $beforeToday['pct']);
    $dayGoal = max(0.0, exp_goal() - $morningExp) / $days;
    $nowExp = exp_total($level, $pct);
    [$tl, $tp] = exp_position($morningExp + $dayGoal);
    // Tempo: ostatnie 7 dni (albo tyle, ile postać jest śledzona)
    $since = shift_day($today, -6); if ($since < $c['start_day']) $since = $c['start_day'];
    $base = ['level' => (int)$c['start_level'], 'pct' => (float)$c['start_pct']];
    foreach ($entries as $e) if ($e['day'] < $since) $base = $e;
    $span = days_between($since, $today) + 1;
    $pace = max(0.0, $nowExp - exp_total((int)$base['level'], (float)$base['pct'])) / $span;
    $eta = ($pace > 0 && $leftExp > 0) ? (int)ceil($leftExp / $pace) : null;
    $todayGain = $nowExp - $morningExp;
    return [
        'level' => $level, 'pct' => $pct, 'done' => $leftExp <= 0, 'history' => $history,
        'left_pp' => pp_left($level, $pct), 'left_exp' => $leftExp,
        'share' => min(100, $nowExp / exp_goal() * 100),
        'days' => $days, 'deadline' => $deadline,
        'goal_exp' => $dayGoal, 'goal_level' => $tl, 'goal_pct' => $tp,
        'goal_pp' => max(0.0, pp($tl, $tp) - pp($beforeToday['level'], $beforeToday['pct'])),
        'today_exp' => $todayGain, 'today_pp' => pp($level, $pct) - pp($beforeToday['level'], $beforeToday['pct']),
        'today_share' => $dayGoal > 0 ? max(0, min(100, $todayGain / $dayGoal * 100)) : 100,
        'morning_exp' => $morningExp, 'pace' => $pace, 'eta_days' => $eta,
        'eta_day' => $eta !== null && $eta < 3650 ? shift_day($today, $eta) : null,
        'updated' => $prev['day'], 'gap' => days_between($beforeToday['day'], $today),
    ];
}
/** Plan dzień po dniu: gdzie trzeba być na koniec każdego dnia. */
function day_plan(array $p, string $today): array {
    $rows = []; $prev = exp_position($p['morning_exp']);
    // Cel na dziś przekroczony: reszta rozkłada się na kolejne dni od obecnego stanu.
    $ahead = $p['today_exp'] > $p['goal_exp'] && $p['days'] > 1;
    for ($i = 1; $i <= $p['days']; $i++) {
        [$l, $pc] = $ahead ? exp_position(exp_goal() - $p['left_exp'] * ($p['days'] - $i) / ($p['days'] - 1)) : exp_position($p['morning_exp'] + $p['goal_exp'] * $i);
        if ($i === $p['days']) { $l = GOAL_LEVEL; $pc = GOAL_PCT; }
        $rows[] = ['day' => shift_day($today, $i - 1), 'level' => $l, 'pct' => $pc, 'pp' => pp($l, $pc) - pp($prev[0], $prev[1]), 'left' => pp_left($l, $pc)];
        $prev = [$l, $pc];
    }
    return $rows;
}

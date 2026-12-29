<?php
$json = ($_SERVER['HTTP_X_METIN'] ?? '') === '1';
$maps = metin_maps(); $key = get('m'); if (!isset($maps[$key])) $key = '';
$me = user(); $id = (int)$me['id'];

if ($isPost) {
    $err = null; $a = post('a'); $m = post('map'); $ch = (int)post('ch'); $k = 'met' . $id;
    if (throttled($k, 240, 10)) $err = 'Za dużo zmian naraz. Odczekaj kilka minut.';
    elseif ($a === 'unmark') {
        $r = row('SELECT * FROM metin_marks WHERE id = ?', [(int)post('id')]);
        if ($r && ((int)$r['user_id'] === $id || $me['is_admin'])) q('DELETE FROM metin_marks WHERE id = ?', [$r['id']]);
        elseif ($r) $err = 'Znacznik może usunąć jego autor albo administrator.';
        if ($r) $key = isset($maps[$r['map']]) ? $r['map'] : $key;
    } elseif (!isset($maps[$m])) $err = 'Nie ma takiej mapy.';
    elseif ($a === 'mark') {
        $key = $m; $s = post('stone'); $x = (int)post('x'); $y = (int)post('y');
        if (!isset($maps[$m]['stones'][$s]) || $x < 0 || $x > 1000 || $y < 0 || $y > 1000) $err = 'Nie udało się zapisać tego miejsca. Spróbuj jeszcze raz.';
        elseif ((int)val('SELECT COUNT(*) FROM metin_marks WHERE map = ?', [$m]) >= 300) $err = 'Ta mapa ma już 300 znaczników. Usuń zbędne.';
        elseif (val('SELECT 1 FROM metin_marks WHERE map = ? AND stone = ? AND ABS(x - ?) < 14 AND ABS(y - ?) < 14', [$m, $s, $x, $y])) $err = 'Ten kamień jest już zaznaczony w tym miejscu.';
        else q('INSERT INTO metin_marks (map, stone, x, y, user_id, created) VALUES (?, ?, ?, ?, ?, ?)', [$m, $s, $x, $y, $id, date('Y-m-d H:i')]);
    } elseif ($ch < 1 || $ch > METIN_CHANNELS) $err = 'Nie ma takiego kanału.';
    else {
        $now = time(); $len = metin_minutes($m) * 60;
        $old = row('SELECT * FROM metin_timers WHERE map = ? AND ch = ?', [$m, $ch]);
        if ($a === 'start') { // zawsze od nowa; poprzedni stan zostaje, żeby dało się cofnąć pomyłkę
            $prev = $old ? json_encode(array_intersect_key($old, ['until' => 1, 'len' => 1, 'started' => 1, 'user_id' => 1])) : null;
            if ($old && (int)$old['user_id'] === $id && (int)$old['started'] >= $now - 3) $prev = $old['prev']; // podwójne kliknięcie
            q('INSERT OR REPLACE INTO metin_timers (map, ch, until, user_id, len, started, prev) VALUES (?, ?, ?, ?, ?, ?, ?)', [$m, $ch, $now + $len, $id, $len, $now, $prev]);
        } elseif ($a === 'undo') {
            $p = $old && (int)$old['user_id'] === $id ? json_decode((string)$old['prev'], true) : null;
            if (!$p) $err = 'Tej zmiany nie da się już cofnąć.';
            else q('UPDATE metin_timers SET until = ?, len = ?, started = ?, user_id = (SELECT id FROM users WHERE id = ?), prev = NULL WHERE map = ? AND ch = ?', [$p['until'], $p['len'], $p['started'], $p['user_id'], $m, $ch]);
        } elseif ($a === 'stop') q('DELETE FROM metin_timers WHERE map = ? AND ch = ?', [$m, $ch]);
        elseif ($a === 'plus' || $a === 'minus') {
            if ($old) {
                $t = metin_timer($old); $end = metin_round_end($t, $now) + ($a === 'plus' ? 60 : -60);
                q('UPDATE metin_timers SET until = ?, len = ?, started = ? WHERE map = ? AND ch = ?', [max($now + 1, min($now + $t['len'], $end)), $t['len'], $t['started'], $m, $ch]);
            }
        }
        else $err = 'Nieznane polecenie.';
    }
    hit_attempt($k);
    if (!$json) { if ($err) flash($err, 'err'); redirect(url('metiny', $key ? ['m' => $key] : [])); }
}
if ($json) {
    $out = ['now' => time(), 'token' => csrf(), 'timers' => metin_timers(), 'marks' => $key ? metin_marks($key) : null, 'error' => $err ?? null];
    session_write_close();
    header('Content-Type: application/json; charset=utf-8'); echo json_encode($out); exit;
}
function metin_channels(string $m): string {
    $o = '<div class="chs" role="group" aria-label="Kanały, ' . h(METIN_MAPS[$m]['name']) . '">';
    for ($c = 1; $c <= METIN_CHANNELS; $c++) $o .= '<div class="chw"><button type="button" class="ch" data-map="' . $m . '" data-ch="' . $c . '"><b>CH' . $c . '</b><span>Start</span></button><button type="button" class="chm" aria-label="Opcje licznika CH' . $c . '" hidden>⋯</button></div>';
    return $o . '</div>';
}
$state = ['now' => time(), 'token' => csrf(), 'timers' => metin_timers(), 'marks' => $key ? metin_marks($key) : null, 'map' => $key];
page_top($key ? 'Metiny: ' . $maps[$key]['name'] : 'Metiny', 'metiny'); ?>
<script src="assets/metiny.js?v=<?= filemtime(__DIR__ . '/../../assets/metiny.js') ?>" defer></script>
<div id="metiny" data-state="<?= h(json_encode($state)) ?>">
<noscript><p class="msg msg-err">Odliczanie i znaczniki wymagają włączonego JavaScriptu.</p></noscript>
<?php if (!$key): ?>
<h1>Metiny</h1>
<p>Gdy na kanale spadną metiny, kliknij jego przycisk. Licznik widzą wszyscy gracze i po dojściu do zera sam zaczyna od nowa. Kolejne kliknięcie ustawia go od początku.</p>
<div class="mlist">
<?php foreach ($maps as $k => $m): ?>
<article><h2><a href="<?= url('metiny', ['m' => $k]) ?>"><?= h($m['name']) ?></a></h2>
<p class="muted small"><?= $m['alias'] ? h($m['alias']) . ', ' : '' ?>metiny <?= metin_levels($k) ?> poz., co <?= metin_minutes($k) ?> min</p>
<?= metin_channels($k) ?></article>
<?php endforeach ?></div>
<p class="muted small">Czasy to średnie z angielskiej wiki Metin2 i na Yohara Boost mogą być inne. Lista pomija instancje, np. Wieżę Demonów, oraz mapy Yohary, bo na tym serwerze nie są dostępne.</p>
<?php else: $m = $maps[$key]; ?>
<div class="row mhead"><h1><?= h($m['name']) ?></h1>
<form method="get" action="index.php" class="mpick"><input type="hidden" name="s" value="metiny"><label>Mapa <select name="m" data-go><?php foreach ($maps as $k => $x) echo '<option value="' . $k . '"' . ($k === $key ? ' selected' : '') . '>' . h($x['name']) . ' (' . metin_levels($k) . ')</option>' ?></select></label><noscript><button class="btn">Pokaż</button></noscript></form></div>
<p><a href="<?= url('metiny') ?>">Wszystkie mapy i liczniki</a></p>
<section class="mbar"><h2>Następne metiny</h2><?= metin_channels($key) ?>
<p class="muted small">Kliknij kanał, gdy spadną na nim metiny. Licznik odmierza <?= metin_minutes($key) ?> min w kółko i widzą go wszyscy. Kolejne kliknięcie ustawia go od początku, a przycisk ⋯ pozwala go poprawić lub zatrzymać.</p>
<label class="check"><input type="checkbox" id="mdzwon"> Zadzwoń, gdy na tej mapie mają spaść metiny</label></section>
<div class="mgrid">
<div style="--rr:<?= $m['ratio'] ?>"><div class="mzoom" role="group" aria-label="Powiększenie mapy"><button type="button" data-zoom="-1" aria-label="Pomniejsz">−</button><button type="button" data-zoom="1" aria-label="Powiększ">+</button></div>
<div class="mwrap"><?= metin_svg($key) ?></div></div>
<aside><h2>Zaznacz metin</h2><p id="mhint">Wybierz kamień, a potem kliknij miejsce na mapie.</p>
<ul class="mstones"><?php foreach ($m['stones'] as $s => $d): $st = METIN_STONES[$s]; ?>
<li style="--k:<?= metin_color($key, (string)$s) ?>"><button type="button" class="mstone" data-stone="<?= $s ?>" data-level="<?= $st['level'] ?>" data-name="<?= h($st['name']) ?>" aria-pressed="false"><i><?= $st['level'] ?></i><span><?= h($st['name']) ?><small><?= $st['level'] ?> poziom<?= $d['count'] ? ', do ' . $d['count'] . ' na kanał' : '' ?>, co <?= $d['minutes'] ?> min</small></span></button>
<label><input type="checkbox" data-show="<?= $s ?>" checked> <span class="vh"><?= h($st['name']) ?>: </span>Pokaż</label></li><?php endforeach ?></ul>
<label class="check"><input type="checkbox" id="mobszary" checked> Pokaż obszary z wiki</label>
<p class="muted small"><?= array_filter(array_column($m['stones'], 'zones')) ? 'Kolorowe obszary są przybliżone. Znaczniki dodają gracze i widzą je wszyscy.' : 'Na tej mapie metiny pojawiają się w różnych miejscach, więc wiki nie podaje obszarów.' ?> Kliknij znacznik, żeby zobaczyć, kto go dodał, albo go usunąć.</p></aside></div>
<?php endif ?>
<dialog id="mokno" aria-labelledby="mokno-t"><button class="close" data-mclose aria-label="Zamknij">×</button><h2 id="mokno-t"></h2><p></p><div class="actions"></div></dialog>
<p id="minfo" class="msg msg-err" role="alert" hidden></p>
<p id="mcofnij" class="msg" role="status" hidden><span></span> <button type="button" class="link">Cofnij</button></p>
</div>
<?php page_end();

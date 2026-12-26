<?php
// Bonus Uriela: start, stop i potwierdzenie końca. Skrypt strony dostaje JSON, formularz bez skryptu przekierowanie.
$json = ($_SERVER['HTTP_X_METIN'] ?? '') === '1'; $err = null; $html = null;
if ($isPost) {
    $c = row('SELECT * FROM characters WHERE id = ? AND user_id = ?', [(int)post('id'), user()['id']]);
    if (!$c) $err = 'Nie ma takiej postaci na Twoim koncie.';
    else {
        $id = (int)$c['id'];
        $last = row('SELECT level FROM entries WHERE character_id = ? ORDER BY day DESC LIMIT 1', [$id]);
        $level = (int)($last['level'] ?? $c['start_level']);
        if (post('a') === 'start') {
            $b = uriel_band($level);
            if (!$b) $err = 'Dla tego poziomu nie ma ustawionego bonusu Uriela.';
            elseif ((int)$c['uriel_until'] <= time()) q('UPDATE characters SET uriel_until = ?, uriel_pct = ? WHERE id = ?', [time() + (int)round($b['hours'] * 3600), $b['pct'], $id]);
        } elseif (post('a') === 'stop') q('UPDATE characters SET uriel_until = NULL WHERE id = ?', [$id]);
        // „OK” kasuje tylko ten bonus, który już się skończył, a nie nowo włączony na innym urządzeniu.
        elseif (post('a') === 'ok') q('UPDATE characters SET uriel_until = NULL WHERE id = ? AND uriel_until <= ?', [$id, time()]);
        $html = uriel_box(row('SELECT * FROM characters WHERE id = ?', [$id]), $level);
    }
}
if (!$json) { if ($err) flash($err, 'err'); redirect(url()); }
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['now' => time(), 'token' => csrf(), 'list' => uriel_list((int)user()['id']), 'html' => $html, 'error' => $err]);

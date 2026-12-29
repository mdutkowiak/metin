<?php
// Bonus Uriela i oddawanie przedmiotów Biologowi: start, stop i potwierdzenie końca. Skrypt strony dostaje JSON, formularz bez skryptu przekierowanie.
$json = ($_SERVER['HTTP_X_METIN'] ?? '') === '1'; $err = null; $html = null;
if ($isPost) {
    $c = row('SELECT * FROM characters WHERE id = ? AND user_id = ?', [(int)post('id'), user()['id']]);
    if (!$c) $err = 'Nie ma takiej postaci na Twoim koncie.';
    else {
        $id = (int)$c['id'];
        $level = char_level($c);
        if (post('a') === 'start') {
            $b = uriel_band($level);
            if (!$b) $err = 'Dla tego poziomu nie ma ustawionego bonusu Uriela.';
            elseif ((int)$c['uriel_until'] <= time()) q('UPDATE characters SET uriel_until = ?, uriel_pct = ? WHERE id = ?', [time() + (int)round($b['hours'] * 3600), $b['pct'], $id]);
        } elseif (post('a') === 'stop') q('UPDATE characters SET uriel_until = NULL WHERE id = ?', [$id]);
        // „OK” kasuje tylko ten bonus, który już się skończył, a nie nowo włączony na innym urządzeniu.
        elseif (post('a') === 'ok') q('UPDATE characters SET uriel_until = NULL WHERE id = ? AND uriel_until <= ?', [$id, time()]);
        elseif (post('a') === 'bio-start') q('UPDATE characters SET bio_until = ? WHERE id = ? AND (bio_until IS NULL OR bio_until <= ?)', [time() + (int)round(bio_hours() * 3600), $id, time()]);
        elseif (post('a') === 'bio-stop') q('UPDATE characters SET bio_until = NULL WHERE id = ?', [$id]);
        elseif (post('a') === 'bio-set') {
            // Czas do końca wpisany przez gracza, np. po użyciu Spirali Czasu albo spóźnionym kliknięciu.
            if (!preg_match('/^(\d{1,2})(?:[:.,](\d{1,2}))?$/', post('left'), $t) || (int)($t[2] ?? 0) > 59 || ($sec = $t[1] * 3600 + (int)($t[2] ?? 0) * 60) > bio_hours() * 3600) $err = 'Wpisz czas jako godziny:minuty, np. 5:30, najwyżej ' . hours_txt(bio_hours()) . '.';
            else q('UPDATE characters SET bio_until = ? WHERE id = ?', [time() + $sec, $id]);
        }
        $html = char_timers(row('SELECT * FROM characters WHERE id = ?', [$id]), $level);
    }
}
elseif ($json && ($c = row('SELECT * FROM characters WHERE id = ? AND user_id = ?', [(int)get('id'), user()['id']]))) $html = char_timers($c, char_level($c));
if (!$json) { if ($err) flash($err, 'err'); redirect(url()); }
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['now' => time(), 'token' => csrf(), 'list' => uriel_list((int)user()['id']), 'bio' => bio_list((int)user()['id']), 'html' => $html, 'error' => $err]);

<?php
// Party i licznik Księgi Lidera+. Skrypt strony dostaje JSON, formularz bez skryptu przekierowanie.
$json = ($_SERVER['HTTP_X_METIN'] ?? '') === '1'; $uid = (int)user()['id']; $err = null;
if (!$isPost && $json && isset($_GET['szukaj'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(party_suggest($uid, mb_substr(trim(get('szukaj')), 0, 60))); exit;
}
party_clean();
if ($isPost) {
    db()->exec('BEGIN IMMEDIATE'); // dwie osoby mogą kliknąć w tej samej chwili
    try { $err = party_do($uid, post('a')); db()->exec('COMMIT'); } catch (Throwable $e) { db()->exec('ROLLBACK'); throw $e; }
}
if (!$json) { if ($err) flash($err, 'err'); redirect(url()); }
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['token' => csrf(), 'alarm' => party_alarm(party_of($uid)), 'html' => party_html($uid, isset($_GET['pelne'])), 'error' => $err]);

<?php
function page_top(string $title, string $active = '', string $cls = ''): void {
    $u = user(); $v = filemtime(__DIR__ . '/../assets/style.css'); $vj = filemtime(__DIR__ . '/../assets/app.js'); ?>
<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#12262e">
<title><?= h($title) ?> | <?= h(setting('server_name')) ?></title>
<link rel="icon" href="assets/ikona.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css?v=<?= $v ?>">
<script src="assets/app.js?v=<?= $vj ?>" defer></script>
</head>
<body class="<?= h($cls) ?>" data-now="<?= time() ?>"<?= $u ? ' data-bonus="' . h(json_encode(uriel_list((int)$u['id']))) . '" data-bio="' . h(json_encode(bio_list((int)$u['id']))) . '" data-lead="' . h(json_encode(party_alarm_for((int)$u['id']))) . '"' : '' ?>>
<a class="skip" href="#tresc">Przejdź do treści</a>
<header class="top"><div class="wrap">
  <a class="brand" href="<?= url() ?>"><?= orbs(100, false, 'orbs-s') ?><span><?= h(setting('server_name')) ?></span></a>
  <?php if ($u): ?>
  <nav aria-label="Menu główne">
    <?php foreach (['' => 'Start', 'metiny' => 'Metiny', 'eventy' => 'Eventy i daty', 'konto' => 'Konto'] + ($u['is_admin'] ? ['admin' => 'Panel'] : []) as $k => $t): ?>
    <a href="<?= url($k) ?>"<?= $k === $active ? ' aria-current="page"' : '' ?>><?= $t ?></a>
    <?php endforeach ?>
    <form method="post" action="<?= url('wyloguj') ?>"><?= csrf_field() ?><button class="link">Wyloguj</button></form>
  </nav>
  <?php endif ?>
</div></header>
<main id="tresc" class="wrap">
<?php foreach (flash() as [$t, $m]) echo '<p class="msg msg-' . h($t) . '" role="status">' . h($m) . '</p>';
    if ($u && get('s') !== '') party_box((int)$u['id'], false); // na stronie Start pasek stoi niżej, pod „Teraz w grze”
}
function page_end(): void { ?>
</main>
<footer class="wrap foot">
  <p>Strona graczy. Nie jest powiązana z Gameforge. Dane i obrazki przedmiotów: <a href="<?= h(safe_url(setting('server_link')) ?: 'https://pl-wiki.metin2.gameforge.com/') ?>" rel="noopener" target="_blank">Metin2 Wiki</a>.</p>
</footer>
<dialog id="alarm" aria-labelledby="alarm-t"><h2 id="alarm-t">Bonus Uriela się skończył</h2><ul></ul><button class="btn">OK</button></dialog>
<p id="dzwiek" class="sound" hidden><button type="button" class="btn">Włącz dźwięk dzwoneczków</button><span>Przeglądarka czeka na kliknięcie, zanim pozwoli stronie zagrać.</span></p>
<dialog id="okno" aria-label="Szczegóły eventu"><button class="close" data-close aria-label="Zamknij">×</button><div></div></dialog>
</body></html>
<?php }

/** Cztery kulki doświadczenia, jak w grze: każda to 25%. Na 120 poziomie liczy się tylko pierwsza. */
function orbs(float $pct, bool $last = false, string $cls = ''): string {
    $o = '<span class="orbs ' . $cls . '" role="img" aria-label="' . h(pc($pct)) . ' doświadczenia">';
    for ($i = 0; $i < 4; $i++) {
        $f = max(0, min(100, ($pct - $i * 25) * 4));
        $o .= '<i class="orb' . ($last && $i ? ' off' : '') . '" style="--f:' . round($f, 1) . '%"></i>';
    }
    return $o . '</span>';
}
function countdown(string $until, string $cls = ''): string {
    $t = (new DateTimeImmutable($until))->getTimestamp(); $s = max(0, $t - time());
    $d = intdiv($s, 86400);
    $txt = ($d ? days_txt($d) . ' ' : '') . sprintf('%02d:%02d:%02d', intdiv($s % 86400, 3600), intdiv($s % 3600, 60), $s % 60);
    return '<time class="count ' . $cls . '" data-until="' . $t . '" datetime="' . date('c', $t) . '">' . $txt . '</time>';
}
function level_txt(int $l, float $p, int $d = 2): string { return $l . "\u{00A0}poz. " . pc($p, $d); }
/** Wykres słupkowy jednej serii: [[etykieta, wartość, opis], ...] */
function bars(array $data, string $label): string {
    if (!$data) return '';
    $max = max(array_map(fn($r) => $r[1], $data)) ?: 1;
    $o = '<div class="bars" role="img" aria-label="' . h($label) . '"><span class="bars-max">' . h(num($max, $max < 10 && floor($max) != $max ? 1 : 0)) . '</span>';
    $n = count($data); $step = max(1, (int)ceil($n / 8));
    foreach ($data as $i => $r) $o .= '<span class="bar" tabindex="0" data-tip="' . h($r[2]) . '"><i style="height:' . round(max(0, $r[1]) / $max * 100, 1) . '%"></i>' . (($n - 1 - $i) % $step === 0 ? '<b>' . h($r[0]) . '</b>' : '') . '</span>';
    return $o . '</div>';
}
function now_panel(): void {
    $plan = week_plan(); $wd = (int)now()->format('N'); $cur = current_slot(); $list = $plan[$wd][$cur] ?? [];
    $short = array_filter(extra_events('active'), 'is_short');
    $later = array_filter(extra_events('upcoming'), fn($e) => is_short($e) && substr($e['starts_at'], 0, 10) === today());
    ?>
<section class="now" aria-labelledby="teraz">
  <div class="now-head"><h2 id="teraz">Teraz w grze</h2><p>do <?= slot_end()->format('H:i') ?>, zostało <?= countdown(slot_end()->format('Y-m-d H:i')) ?></p></div>
  <?php if (!$list && !$short): ?><p class="muted">W planie tygodnia nie ma teraz żadnego eventu.</p><?php endif ?>
  <div class="now-list">
  <?php foreach (array_merge($short, $list) as $e): ?>
    <article>
      <?= event_link($e, icon($e['image'], $e['name'], 'slot-l') . '<strong>' . h($e['name']) . '</strong>') ?>
      <div><p><?= h($e['summary']) ?></p><?php if ($e['kind'] === 'extra'): ?><p class="small">Do <?= (new DateTime($e['ends_at']))->format('H:i') ?>, zostało <?= countdown($e['ends_at']) ?></p><?php endif ?><?= focus_tag($e) ?>
      <?php $it = array_slice(array_filter(event_items($e), fn($i) => $i['name'] !== $e['name'] && ($i['image'] === '' || $i['image'] !== $e['image'])), 0, 6); if ($it): ?>
        <div class="loot" aria-label="Przykładowa zawartość"><?php foreach ($it as $i) echo '<span title="' . h($i['name']) . '">' . icon($i['image'], $i['name']) . '<span class="vh">' . h($i['name']) . '</span></span>' ?></div>
      <?php endif ?></div>
    </article>
  <?php endforeach ?>
  </div>
  <?php foreach ($later as $e): ?><p class="later">Dziś od <?= (new DateTime($e['starts_at']))->format('H:i') ?>: <?= event_link($e, '<strong>' . h($e['name']) . '</strong>') ?>, za <?= countdown($e['starts_at']) ?></p><?php endforeach ?>
  <ol class="strip" aria-label="Plan na dziś">
  <?php foreach (SLOTS as $k => [$a, $b]): $on = $k === $cur; $done = $on ? ((now()->getTimestamp() - now()->setTime($a, 0)->getTimestamp()) / (($b - $a) * 3600) * 100) : 0; ?>
    <li class="<?= $on ? 'on' : ($k < $cur ? 'past' : '') ?>"<?= $on ? ' style="--p:' . round($done, 1) . '%" aria-current="time"' : '' ?>>
      <span class="hour"><?= slot_label($k) ?></span>
      <?php foreach ($plan[$wd][$k] ?? [] as $e) echo event_link($e, icon($e['image'], $e['name'], 'slot-s') . '<span>' . h($e['name']) . '</span>') ?>
    </li>
  <?php endforeach ?>
  </ol>
</section>
<?php }
function event_body(array $e): void { ?>
<article class="event">
  <header><?= icon($e['image'], $e['name'], 'slot-l') ?><div><h1><?= h($e['name']) ?></h1><p class="muted"><?= h(event_when($e)) ?></p></div></header>
  <?php if ($e['min_level']): ?><p>Dla postaci od <?= (int)$e['min_level'] ?> poziomu.</p><?php endif ?>
  <p class="lead"><?= h($e['summary']) ?></p>
  <?php if ($e['focus_note']): ?><p class="hint"><?= focus_tag($e) ?> <?= h($e['focus_note']) ?></p><?php endif ?>
  <?= rich($e['details']) ?>
  <?php if ($it = event_items($e)): ?><h2><?= array_filter(array_column($it, 'price')) ? 'Co można kupić' : 'Co można zdobyć' ?></h2><ul class="items"><?php foreach ($it as $i) echo '<li>' . icon($i['image'], $i['name']) . '<span>' . h($i['name']) . ($i['price'] !== '' ? '<b class="price">' . h($i['price']) . '</b>' : '') . '</span></li>' ?></ul><?php endif ?>
  <?php if ($l = safe_url($e['link'])): ?><p><a href="<?= h($l) ?>" target="_blank" rel="noopener"><?= str_contains($l, '//board.') ? 'Ogłoszenie na forum' : (str_contains($l, '//play.') ? 'Strona Twitch Drops' : 'Pełny opis na wiki') ?></a></p><?php endif ?>
</article>
<?php }
function field(string $label, string $name, string $value = '', string $type = 'text', string $attr = '', string $hint = ''): string {
    return '<label class="f"><span>' . h($label) . '</span><input type="' . $type . '" name="' . $name . '" value="' . h($value) . '" ' . $attr . '>' . ($hint ? '<small>' . h($hint) . '</small>' : '') . '</label>';
}
function read_level_pct(): array|string {
    $l = filter_var(post('level'), FILTER_VALIDATE_INT); $p = str_replace([',', '%', ' '], ['.', '', ''], post('pct'));
    if ($l === false || $l < 1 || $l > GOAL_LEVEL) return 'Poziom musi być liczbą od 1 do ' . GOAL_LEVEL . '.';
    if (!is_numeric($p) || $p < 0 || $p > 100) return 'Procent doświadczenia musi być liczbą od 0 do 100, np. 43,5.';
    if ($l < GOAL_LEVEL && $p >= 100) return 'Przy 100% postać ma już następny poziom. Wpisz wyższy poziom i 0%.';
    return [$l, round((float)$p, 2)];
}
function char_entries(int $id): array { return rows('SELECT day, level, pct FROM entries WHERE character_id = ? ORDER BY day', [$id]); }
function num_input(float $p): string { return rtrim(rtrim(number_format($p, 2, ',', ''), '0'), ','); }

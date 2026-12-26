<?php
$plan = week_plan(); $wd = (int)now()->format('N'); $cur = current_slot(); $ev = weekly_events();
page_top('Eventy i daty', 'eventy'); ?>
<h1>Eventy i daty</h1>
<section aria-labelledby="skup"><h2 id="skup">Na czym się skupić</h2>
<div class="cols">
<?php foreach (['zarobek' => 'Na tym zarobisz', 'exp' => 'To przyspieszy expienie'] as $k => $t): ?>
<div class="card"><h3><?= $t ?></h3><ul class="focus">
<?php foreach (array_filter(array_merge($ev, extra_events('active')), fn($e) => $e['focus'] === $k) as $e): ?>
<li><?= event_link($e, icon($e['image'], $e['name']) . '<strong>' . h($e['name']) . '</strong>') ?><p><?= h($e['focus_note']) ?></p><p class="muted small"><?= h($e['kind'] === 'weekly' ? event_when($e) : 'Do ' . pl_date($e['ends_at'], is_short($e))) ?></p></li>
<?php endforeach ?></ul></div>
<?php endforeach ?></div>
<p class="muted small">Oznaczenie „Zarobek” mają eventy, z których przedmiotami można handlować lub które dają Yang. Strona nie zna cen z Twojego serwera, więc sprawdź je przed sprzedażą. Przedmioty z dopiskiem (n) nie nadają się do handlu.</p></section>

<section aria-labelledby="plan"><div class="row"><h2 id="plan">Plan tygodnia</h2>
<div class="filters" role="group" aria-label="Wyróżnij w planie" hidden><?php foreach (['' => 'Wszystko', 'zarobek' => 'Zarobek', 'exp' => 'Doświadczenie', 'rozwoj' => 'Rozwój postaci', 'walka' => 'Walka'] as $k => $t): ?><button type="button" data-focus="<?= $k ?>" aria-pressed="<?= $k === '' ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach ?></div></div>
<table class="week"><thead><tr><th>Dzień</th><?php foreach (SLOTS as $k => $_) echo '<th>' . slot_label($k) . '</th>' ?></tr></thead><tbody>
<?php foreach (DAYS as $d => $n): ?><tr<?= $d === $wd ? ' class="today"' : '' ?>><th scope="row"><?= $n ?><?= $d === $wd ? ' <small>dziś</small>' : '' ?></th>
<?php foreach (SLOTS as $k => $_): $on = $d === $wd && $k === $cur; ?><td data-l="<?= slot_label($k) ?>"<?= $on ? ' class="on"' : '' ?>><?= $on ? '<small class="live">trwa teraz</small>' : '' ?>
<?php foreach ($plan[$d][$k] ?? [] as $e) echo '<span data-f="' . h($e['focus']) . '">' . event_link($e, icon($e['image'], $e['name'], 'slot-s') . '<span>' . h($e['name']) . '</span>') . '</span>' ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table>
<p class="muted small">Przedmioty wypadają z bossów i kamieni Metin, a Szkatułka Blasku Księżyca z potworów. Puzzle zdobywasz podczas łowienia. Kliknij nazwę, żeby zobaczyć szczegóły.</p></section>

<section aria-labelledby="extra"><h2 id="extra">Eventy dodatkowe</h2>
<div class="scroll"><table class="stack"><thead><tr><th>Event</th><th>Od</th><th>Do</th><th>Od poziomu</th><th>W skrócie</th></tr></thead><tbody>
<?php foreach (['active' => 'trwa', 'upcoming' => 'wkrótce', 'past' => 'zakończony'] as $w => $st) foreach (extra_events($w) as $e): ?>
<tr<?= $w === 'past' ? ' class="past"' : '' ?>><th scope="row"><?= event_link($e, icon($e['image'], $e['name'], 'slot-s') . '<span>' . h($e['name']) . '</span>') ?> <small class="st st-<?= $w ?>"><?= $st ?></small></th><td data-l="Od"><?= pl_date($e['starts_at'], is_short($e)) ?></td><td data-l="Do"><?= pl_date($e['ends_at'], is_short($e)) ?></td><td data-l="Od poziomu"><?= $e['min_level'] ?: 'każdy' ?></td><td data-l="W skrócie"><?= h($e['summary']) ?></td></tr>
<?php endforeach ?></tbody></table></div></section>

<div class="cols" id="daty">
<section><h2>Najważniejsze daty</h2><ol class="dates">
<?php $n = now()->format('Y-m-d H:i'); foreach (rows('SELECT * FROM dates ORDER BY at') as $x): $past = $x['at'] < $n; $left = days_between(today(), substr($x['at'], 0, 10)); ?>
<li class="<?= $past ? 'past' : ($x['important'] ? 'imp' : '') ?>"><time datetime="<?= h($x['at']) ?>"><?= pl_date($x['at'], !in_array(substr($x['at'], 11), ['00:00', '23:59'], true)) ?></time><div><strong><?= h($x['title']) ?></strong><?php if (!$past): ?> <small><?= $left === 0 ? 'dziś' : 'za ' . days_txt($left) ?></small><?php endif ?><?= $x['note'] ? '<p>' . h($x['note']) . '</p>' : '' ?></div></li>
<?php endforeach ?></ol></section>
<section class="card"><h2>Czego pilnować co tydzień i co dzień</h2>
<?= rich(setting('routine')) ?>
<?php if ($bands = uriel_bands()): ?><h3>Bonus Uriela do doświadczenia</h3><table><thead><tr><th>Poziom</th><th>Bonus</th><th>Czas</th></tr></thead><tbody><?php foreach ($bands as $b) echo '<tr><td>' . (int)$b['from'] . '–' . (int)$b['to'] . '</td><td>+' . (int)$b['pct'] . '%</td><td>' . hours_txt((float)$b['hours']) . '</td></tr>' ?></tbody></table><?php endif ?></section>
</div>
<?php page_end();

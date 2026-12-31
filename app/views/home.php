<?php
if ($isPost && post('a') === 'add') {
    $v = read_level_pct(); $name = post('name', 24);
    if ($name === '') $v = 'Wpisz nick postaci.';
    elseif ((int)val('SELECT COUNT(*) FROM characters WHERE user_id = ?', [user()['id']]) >= 20) $v = 'Możesz śledzić najwyżej 20 postaci. Usuń jedną z nich.';
    if (is_string($v)) flash($v, 'err');
    else { q('INSERT INTO characters (user_id, name, start_level, start_pct, start_day, created) VALUES (?, ?, ?, ?, ?, ?)', [user()['id'], $name, $v[0], $v[1], today(), date('Y-m-d H:i')]); flash("Dodano postać $name. Od teraz liczymy jej postęp."); }
    redirect(url());
}
$mine = rows('SELECT * FROM characters WHERE user_id = ? ORDER BY id', [user()['id']]);
$calc = fn($c) => progress($c, char_entries((int)$c['id']), today(), setting('server_end'));
$active = extra_events('active'); $soon = extra_events('upcoming');
page_top('Start'); ?>
<h1 class="vh">Start</h1>
<div class="hero">
<?php now_panel() ?>
<aside class="end">
  <h2>Do końca serwera</h2><?= countdown(setting('server_end'), 'count-xl') ?>
  <p class="muted"><?= pl_date(setting('server_end'), true) ?></p>
  <?php if ($nd = rows('SELECT * FROM dates WHERE at >= ? AND at < ? ORDER BY at LIMIT 3', [now()->format('Y-m-d H:i'), setting('server_end')])): ?>
  <h3>Najbliższe terminy</h3><ul class="soon"><?php foreach ($nd as $x): ?><li><b><?= pl_date($x['at'], false, false) ?></b> <?= h($x['title']) ?></li><?php endforeach ?></ul>
  <a href="<?= url('eventy') ?>#daty">Wszystkie daty</a><?php endif ?>
</aside>
</div>
<?php party_box((int)user()['id'], true) ?>

<section aria-labelledby="moje"><div class="row"><h2 id="moje">Moje postacie</h2><?php if ($mine): ?><button type="button" class="link" data-bell>Posłuchaj dzwoneczków</button><?php endif ?></div>
<?php if (!$mine): ?><p class="muted">Dodaj postać, a policzymy, ile brakuje jej do czempiona i ile trzeba wbić każdego dnia.</p><?php endif ?>
<div class="chars">
<?php foreach ($mine as $c): $p = $calc($c); $id = (int)$c['id']; ?>
  <article class="char">
    <div class="char-top"><h3><a href="<?= url('postac', ['id' => $id]) ?>"><?= h($c['name']) ?></a></h3><?= char_timers($c, $p['level']) ?></div>
    <div class="char-top"><p class="lvl"><b><?= $p['level'] ?></b> poziom, <?= pc($p['pct']) ?></p><?= orbs($p['pct'], $p['level'] === GOAL_LEVEL) ?></div>
    <?php if ($p['done']): ?>
    <p class="msg msg-ok">Doświadczenie na czempiona zebrane. Zostało pokonać Hydrę (Obrona Statku) i porozmawiać z posągiem w porcie.</p>
    <?php else: ?>
    <dl>
      <div><dt>Brakuje do czempiona</dt><dd><?= pc($p['left_pp']) ?></dd></div>
      <div><dt>Zostało czasu</dt><dd><?= days_txt($p['days']) ?></dd></div>
      <div><dt>Cel na dziś</dt><dd><?= level_txt($p['goal_level'], $p['goal_pct'], 1) ?></dd></div>
    </dl>
    <div class="meter" role="img" aria-label="Dzisiejszy cel wykonany w <?= round($p['today_share']) ?>%"><i style="width:<?= round($p['today_share'], 1) ?>%"></i></div>
    <p class="muted small"><?= $p['gap'] > 1 ? 'Od ostatniego wpisu' : 'Dziś' ?> wbite <?= pc(max(0, $p['today_pp'])) ?> z <?= pc($p['goal_pp'], 1) ?><?= $p['today_share'] >= 100 ? '. Cel na dziś wykonany.' : '' ?></p>
    <?php endif ?>
    <form method="post" action="<?= url('postac', ['id' => $id]) ?>" class="quick"><?= csrf_field() ?><input type="hidden" name="a" value="entry"><input type="hidden" name="from" value="home">
      <label>Poziom<input name="level" inputmode="numeric" required value="<?= $p['level'] ?>"></label>
      <label>Procent<input name="pct" inputmode="decimal" required value="<?= num_input($p['pct']) ?>"></label>
      <button class="btn">Zapisz</button></form>
  </article>
<?php endforeach ?>
  <details class="char add"<?= $mine ? '' : ' open' ?>><summary>Dodaj postać</summary>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="add">
    <?= field('Nick', 'name', '', 'text', 'required maxlength="24" autocomplete="off"'),
        '<div class="two">' . field('Poziom', 'level', '', 'text', 'required inputmode="numeric" autocomplete="off"') . field('Procent doświadczenia', 'pct', '', 'text', 'required inputmode="decimal" autocomplete="off" placeholder="np. 43,5"') . '</div>' ?>
    <button class="btn">Dodaj postać</button></form></details>
</div></section>

<?php if ($active || $soon): ?>
<section aria-labelledby="dod"><div class="row"><h2 id="dod">Eventy dodatkowe</h2><?php if ($soon): ?><a href="<?= url('eventy') ?>#extra">Nadchodzące (<?= count($soon) ?>)</a><?php endif ?></div>
<?php if (!$active): ?><p class="muted">Teraz nie trwa żaden event dodatkowy.</p><?php endif ?>
<div class="extras">
<?php foreach ($active as $e): ?>
  <article><?= event_link($e, icon($e['image'], $e['name'], 'slot-l') . '<strong>' . h($e['name']) . '</strong>') ?>
    <p><?= h($e['summary']) ?></p><p class="muted small">Do <?= pl_date($e['ends_at'], true, false) ?><?= $e['min_level'] ? ', od ' . (int)$e['min_level'] . ' poziomu' : '' ?></p></article>
<?php endforeach ?></div></section>
<?php endif ?>

<?php $all = [];
foreach (rows('SELECT c.*, u.login FROM characters c JOIN users u ON u.id = c.user_id WHERE c.shared = 1 AND u.blocked = 0') as $c) $all[] = [$c, $calc($c)];
usort($all, fn($a, $b) => $b[1]['share'] <=> $a[1]['share'] ?: strcmp($a[1]['updated'], $b[1]['updated']));
if ($all): ?>
<section aria-labelledby="wszystkie"><h2 id="wszystkie">Postęp wszystkich postaci</h2>
<div class="scroll"><table class="stack"><thead><tr><th>Postać</th><th>Gracz</th><th>Poziom</th><th class="n">Brakuje</th><th class="n">Wbite dziś</th><th>Cel na dziś</th><th>Droga do czempiona</th></tr></thead><tbody>
<?php foreach (array_slice($all, 0, 100) as [$c, $p]): ?>
<tr<?= $c['user_id'] == user()['id'] ? ' class="me"' : '' ?>><th scope="row"><?= h($c['name']) ?></th><td data-l="Gracz"><?= h($c['login']) ?></td><td data-l="Poziom"><?= $p['level'] ?>, <?= pc($p['pct']) ?></td>
<td class="n" data-l="Brakuje"><?= $p['done'] ? 'gotowe' : pc($p['left_pp']) ?></td><td class="n" data-l="Wbite dziś"><?= signed_pc($p['today_pp']) ?></td>
<td data-l="Cel na dziś"><?= $p['done'] ? 'gotowe' : level_txt($p['goal_level'], $p['goal_pct'], 1) ?></td>
<td data-l="Droga"><span class="mini"><i style="width:<?= round($p['share'], 1) ?>%"></i></span> <?= num($p['share'], 1) ?>%</td></tr>
<?php endforeach ?></tbody></table></div>
<p class="muted small">„Brakuje” liczy każdy poziom jako 100%. „Droga do czempiona” to udział w całym potrzebnym EXP, a wyższe poziomy wymagają go znacznie więcej.</p></section>
<?php endif; page_end();

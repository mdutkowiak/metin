<?php
$c = row('SELECT * FROM characters WHERE id = ? AND user_id = ?', [(int)get('id'), user()['id']]);
if (!$c) { flash('Nie ma takiej postaci na Twoim koncie.', 'err'); redirect(url()); }
$id = (int)$c['id']; $self = url('postac', ['id' => $id]);
if ($isPost) {
    $a = post('a');
    if ($a === 'entry') {
        $v = read_level_pct(); $day = post('day') ?: today();
        if (is_array($v) && (!valid_day($day) || $day > today() || $day < $c['start_day'])) $v = 'Wybierz dzień od ' . pl_date($c['start_day']) . ' do dziś.';
        if (is_string($v)) flash($v, 'err');
        else {
            q('INSERT INTO entries VALUES (?, ?, ?, ?) ON CONFLICT(character_id, day) DO UPDATE SET level = excluded.level, pct = excluded.pct', [$id, $day, $v[0], $v[1]]);
            flash('Zapisano: ' . $c['name'] . ', ' . $v[0] . ' poziom, ' . pc($v[1]) . '.');
        }
        redirect(post('from') === 'home' ? url() : $self);
    }
    if ($a === 'del-entry') { q('DELETE FROM entries WHERE character_id = ? AND day = ?', [$id, post('day')]); flash('Wpis usunięty.'); redirect($self); }
    if ($a === 'edit') {
        $n = post('name', 24); $t = post('target');
        if ($n === '') flash('Wpisz nick postaci.', 'err');
        elseif ($t !== '' && (!valid_day($t) || $t <= today() || $t > substr(setting('server_end'), 0, 10))) flash('Termin musi wypadać między jutrem a końcem serwera.', 'err');
        else { q('UPDATE characters SET name = ?, target_day = ?, shared = ? WHERE id = ?', [$n, $t ?: null, post('shared') === '1' ? 1 : 0, $id]); flash('Ustawienia postaci zapisane.'); }
        redirect($self);
    }
    if ($a === 'delete') { q('DELETE FROM characters WHERE id = ?', [$id]); flash('Postać ' . $c['name'] . ' usunięta razem z historią.'); redirect(url()); }
}
$p = progress($c, char_entries($id), today(), setting('server_end'));
page_top($c['name']); ?>
<p><a href="<?= url() ?>">Wróć na start</a></p>
<header class="char-head"><div><div class="name"><h1><?= h($c['name']) ?></h1><?= char_timers($c, $p['level']) ?></div><p class="lvl"><b><?= $p['level'] ?></b> poziom, <?= pc($p['pct']) ?></p></div><?= orbs($p['pct'], $p['level'] === GOAL_LEVEL, 'orbs-l') ?></header>
<?php if ($p['done']): ?><p class="msg msg-ok">Doświadczenie na czempiona zebrane. Zostało pokonać Hydrę (Obrona Statku) i porozmawiać z posągiem w porcie.</p><?php endif ?>
<div class="cols">
<section class="card"><h2>Do poziomu czempiona</h2>
<dl class="facts">
 <div><dt>Brakuje</dt><dd><?= pc($p['left_pp']) ?></dd></div>
 <div><dt>W punktach doświadczenia</dt><dd><?= short_exp($p['left_exp']) ?></dd></div>
 <div><dt>Czas do terminu</dt><dd><?= days_txt($p['days']) ?></dd></div>
 <?php if (!$p['done']): ?>
 <div><dt>Cel na dziś</dt><dd><?= level_txt($p['goal_level'], $p['goal_pct']) ?></dd></div>
 <div><dt>Potrzebne dziennie</dt><dd><?= short_exp($p['goal_exp']) ?> EXP</dd></div>
 <div><dt>Twoje tempo z ostatnich 7 dni</dt><dd><?= $p['pace'] > 0 ? short_exp($p['pace']) . ' EXP dziennie' : 'jeszcze nieznane' ?></dd></div>
 <?php endif ?>
</dl>
<?php if (!$p['done'] && $p['eta_day']): $ok = $p['eta_days'] <= $p['days']; ?>
<p class="msg msg-<?= $ok ? 'ok' : 'warn' ?>">W tym tempie skończysz około <?= pl_date($p['eta_day']) ?>. <?= $ok ? 'Zdążysz przed terminem.' : 'To po terminie. Żeby zdążyć, wbijaj dziennie ' . short_exp($p['goal_exp']) . ' EXP.' ?></p>
<?php endif ?>
<p class="muted small">Czempion wymaga 120 poziomu i jednej pełnej kulki (25%), a potem pokonania Hydry w Obronie Statku. Zostaw na to kilka dni zapasu.</p>
</section>
<section class="card"><h2>Zapisz postęp</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="entry">
<div class="two"><?= field('Poziom', 'level', (string)$p['level'], 'text', 'required inputmode="numeric" autocomplete="off"'), field('Procent doświadczenia', 'pct', num_input($p['pct']), 'text', 'required inputmode="decimal" autocomplete="off"') ?></div>
<?= field('Dzień', 'day', today(), 'date', 'required min="' . $c['start_day'] . '" max="' . today() . '"', 'Każdy dzień ma jeden wpis: stan na jego koniec. Ponowny zapis go podmienia.') ?>
<button class="btn">Zapisz postęp</button></form></section>
</div>

<section><h2>Historia</h2>
<?php if (!$p['history']): ?><p class="muted">Śledzimy tę postać od <?= pl_date($c['start_day']) ?> (<?= level_txt((int)$c['start_level'], (float)$c['start_pct']) ?>). Zapisz postęp, a pojawi się tu pierwszy dzień.</p>
<?php else:
$by = array_column($p['history'], null, 'day'); $from = max($c['start_day'], shift_day(today(), -29)); $data = [];
for ($d = $from; $d <= today(); $d = shift_day($d, 1)) { $g = $by[$d]['gain_pp'] ?? 0; $data[] = [(new DateTime($d))->format('d.m'), $g, short_date($d) . ': ' . (isset($by[$d]) ? signed_pc($g) : 'brak wpisu')]; }
if (count($data) > 1) echo '<p class="muted small">Procent wbity każdego dnia (ostatnie 30 dni)</p>', bars($data, 'Procent wbity każdego dnia. Dokładne liczby są w tabeli niżej.'); ?>
<div class="scroll"><table class="stack"><thead><tr><th>Dzień</th><th>Stan</th><th class="n">Wbite</th><th class="n">Wbity EXP</th><th class="n">Zostało do czempiona</th><th></th></tr></thead><tbody>
<?php foreach (array_reverse($p['history']) as $e): ?>
<tr><th scope="row"><?= short_date($e['day']) ?></th><td data-l="Stan"><?= level_txt($e['level'], $e['pct']) ?></td>
<td class="n" data-l="Wbite"><?= signed_pc($e['gain_pp']) ?><?= $e['span'] > 1 ? ' <small>w ' . days_txt($e['span']) . '</small>' : '' ?></td><td class="n" data-l="Wbity EXP"><?= $e['gain_exp'] < 0 ? '−' : '' ?><?= short_exp(abs($e['gain_exp'])) ?></td><td class="n" data-l="Zostało"><?= pc($e['left_pp']) ?></td>
<td><form method="post" data-confirm="Usunąć wpis z dnia <?= short_date($e['day']) ?>?"><?= csrf_field() ?><input type="hidden" name="a" value="del-entry"><input type="hidden" name="day" value="<?= h($e['day']) ?>"><button class="link">Usuń</button></form></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?></section>

<?php if (!$p['done']): $plan = day_plan($p, today()); ?>
<section><h2>Plan na każdy dzień</h2><p>Codziennie tyle samo EXP, żeby zdążyć do <?= pl_date($p['deadline']) ?>. Plan przelicza się po każdym wpisie.</p>
<div class="scroll tall"><table class="stack"><thead><tr><th>Dzień</th><th>Stan na koniec dnia</th><th class="n">Do wbicia</th><th class="n">Zostanie</th></tr></thead><tbody>
<?php foreach ($plan as $i => $r): ?><tr<?= $i === 0 ? ' class="me"' : '' ?>><th scope="row"><?= $i === 0 ? 'dziś' : short_date($r['day']) ?></th><td data-l="Stan"><?= level_txt($r['level'], $r['pct'], 1) ?></td><td class="n" data-l="Do wbicia"><?= pc($r['pp'], 1) ?></td><td class="n" data-l="Zostanie"><?= pc($r['left'], 1) ?></td></tr>
<?php endforeach ?></tbody></table></div></section>
<?php endif ?>

<section class="card"><h2>Ustawienia postaci</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="edit">
<div class="two"><?= field('Nick', 'name', $c['name'], 'text', 'required maxlength="24"'), field('Chcę skończyć do', 'target', (string)$c['target_day'], 'date', 'min="' . shift_day(today(), 1) . '" max="' . substr(setting('server_end'), 0, 10) . '"', 'Puste pole oznacza koniec serwera.') ?></div>
<label class="check"><input type="checkbox" name="shared" value="1"<?= $c['shared'] ? ' checked' : '' ?>> Pokazuj innym graczom w tabeli na stronie głównej</label>
<button class="btn">Zapisz ustawienia</button></form>
<form method="post" data-confirm="Usunąć postać <?= h($c['name']) ?> razem z całą historią? Tego nie da się cofnąć."><?= csrf_field() ?><input type="hidden" name="a" value="delete"><button class="link danger">Usuń postać</button></form></section>
<?php page_end();

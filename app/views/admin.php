<?php
$tabs = ['' => 'Statystyki', 'eventy' => 'Eventy', 'daty' => 'Daty', 'metiny' => 'Metiny', 'gracze' => 'Gracze', 'serwer' => 'Serwer'];
$tab = get('z'); if (!isset($tabs[$tab])) $tab = '';
$me = (int)user()['id']; $here = url('admin', $tab ? ['z' => $tab] : []);
$edit = null;

/** Zapisuje wgrany obrazek i zwraca jego adres; '' = brak pliku, null = błąd. */
function upload_image(): ?string {
    $f = $_FILES['file'] ?? null;
    if (!$f || !is_string($f['name']) || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
    $i = $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 1048576 ? @getimagesize($f['tmp_name']) : false;
    $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$i[2] ?? 0] ?? null;
    if (!$ext) return null;
    $n = 'uploads/' . bin2hex(random_bytes(10)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], __DIR__ . '/../../' . $n) ? $n : null;
}

if ($isPost) {
    $a = post('a'); $id = (int)post('id');
    if ($tab === 'eventy' && $a === 'save') {
        $kind = post('kind') === 'weekly' ? 'weekly' : 'extra';
        $from = $kind === 'extra' ? input_dt(post('starts')) : null; $to = $kind === 'extra' ? input_dt(post('ends')) : null;
        $img = post('image', 500); $up = upload_image(); $err = null;
        $items = post('items', 6000);
        if (post('name', 80) === '') $err = 'Wpisz nazwę eventu.';
        elseif ($kind === 'extra' && (!$from || !$to || $to <= $from)) $err = 'Podaj początek i koniec eventu. Koniec musi być później niż początek.';
        elseif ($up === null) $err = 'Obrazek musi być plikiem PNG, JPG, GIF lub WebP do 1 MB.';
        elseif ($img !== '' && !safe_url($img)) $err = 'Adres obrazka musi zaczynać się od https:// i nie może zawierać spacji.';
        elseif (post('link', 500) !== '' && !safe_url(post('link', 500))) $err = 'Link do opisu musi zaczynać się od https:// i nie może zawierać spacji.';
        else foreach (lines($items) as $n => $l) { $u = trim(explode('|', $l, 3)[1] ?? ''); if ($u !== '' && !safe_url($u)) { $err = 'Przedmioty, wiersz ' . ($n + 1) . ': adres obrazka musi zaczynać się od https:// i nie może zawierać spacji.'; break; } }
        $data = [$kind, post('name', 80), $up ?: $img, post('link', 500), post('summary', 300), post('details', 8000), $items, isset(FOCUS[post('focus')]) ? post('focus') : '', post('focus_note', 300), max(0, min(120, (int)post('min_level'))), $from, $to, post('visible') === '1' ? 1 : 0];
        if ($err) {
            flash($err, 'err'); // pokaż formularz z wpisanymi danymi
            $edit = array_combine(['kind','name','image','link','summary','details','items','focus','focus_note','min_level','starts_at','ends_at','visible'], $data) + ['id' => $id, 'slots' => $_POST['slot'] ?? []];
        } else {
            db()->beginTransaction();
            if ($id) q('UPDATE events SET kind=?, name=?, image=?, link=?, summary=?, details=?, items=?, focus=?, focus_note=?, min_level=?, starts_at=?, ends_at=?, visible=? WHERE id=?', [...$data, $id]);
            else { q('INSERT INTO events (kind, name, image, link, summary, details, items, focus, focus_note, min_level, starts_at, ends_at, visible) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', $data); $id = (int)db()->lastInsertId(); }
            q('DELETE FROM slots WHERE event_id = ?', [$id]);
            if ($kind === 'weekly' && is_array($_POST['slot'] ?? null)) foreach (DAYS as $d => $_) foreach (SLOTS as $s => $_2) if (!empty($_POST['slot'][$d][$s])) q('INSERT INTO slots VALUES (?, ?, ?)', [$id, $d, $s]);
            db()->commit();
            flash('Event zapisany.'); redirect($here);
        }
    } elseif ($tab === 'eventy' && $a === 'delete') { q('DELETE FROM events WHERE id = ?', [$id]); flash('Event usunięty.'); redirect($here); }
    elseif ($tab === 'daty') {
        if ($a === 'delete') { q('DELETE FROM dates WHERE id = ?', [$id]); flash('Data usunięta.'); }
        else {
            $at = input_dt(post('at'));
            if (!$at || post('title', 120) === '') flash('Podaj datę i nazwę.', 'err');
            else {
                $v = [$at, post('title', 120), post('note', 400), post('important') === '1' ? 1 : 0];
                $id ? q('UPDATE dates SET at=?, title=?, note=?, important=? WHERE id=?', [...$v, $id]) : q('INSERT INTO dates (at, title, note, important) VALUES (?,?,?,?)', $v);
                flash('Data zapisana.');
            }
        }
        redirect($here);
    } elseif ($tab === 'metiny') {
        if ($a === 'clear' && isset(METIN_MAPS[post('map')])) { q('DELETE FROM metin_marks WHERE map = ?', [post('map')]); flash('Znaczniki usunięte: ' . METIN_MAPS[post('map')]['name'] . '.'); }
        elseif ($a === 'save') {
            $c = []; $bad = false;
            foreach (METIN_MAPS as $k => $m) { $v = filter_var($_POST['min'][$k] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 600]]); if ($v === false) $bad = true; $c[$k] = ['minutes' => $v, 'hidden' => empty($_POST['show'][$k])]; }
            if ($bad) flash('Czas musi być liczbą od 1 do 600 minut.', 'err'); else { set_setting('metiny', json_encode($c)); flash('Ustawienia metinów zapisane. Nowe czasy działają od następnego odliczania.'); }
        }
        redirect($here);
    } elseif ($tab === 'gracze') {
        if ($a === 'create') {
            $e = create_user(post('login'), post('email'), bin2hex(random_bytes(24)));
            if ($e) flash($e, 'err');
            else { $x = row('SELECT * FROM users WHERE login = ?', [post('login')]); $_SESSION['link'] = [$x['login'], reset_link((int)$x['id'], 1440)]; flash('Konto założone. Przekaż graczowi link poniżej, żeby ustawił hasło.'); }
        } elseif ($x = row('SELECT * FROM users WHERE id = ?', [$id])) {
            if ($a === 'link') { $_SESSION['link'] = [$x['login'], reset_link($id, 1440)]; flash('Link do ustawienia hasła jest gotowy.'); }
            elseif ($id === $me) flash('Nie możesz zablokować, usunąć ani zmienić uprawnień własnego konta.', 'err');
            elseif ($a === 'block') { q('UPDATE users SET blocked = 1 - blocked WHERE id = ?', [$id]); flash($x['login'] . ($x['blocked'] ? ': konto odblokowane.' : ': konto zablokowane.')); }
            elseif ($a === 'admin') { q('UPDATE users SET is_admin = 1 - is_admin WHERE id = ?', [$id]); flash($x['login'] . ($x['is_admin'] ? ' nie jest już administratorem.' : ' jest teraz administratorem.')); }
            elseif ($a === 'nocode') { totp_off($id); flash($x['login'] . ': kod z aplikacji wyłączony.'); }
            elseif ($a === 'delete') { q('DELETE FROM users WHERE id = ?', [$id]); flash('Konto ' . $x['login'] . ' usunięte razem z postaciami.'); }
        }
        redirect($here);
    } elseif ($tab === 'serwer') {
        $s = input_dt(post('start')); $e = input_dt(post('end')); $l = post('link', 500);
        $bands = []; $bandErr = null;
        foreach ((array)($_POST['u'] ?? []) as $r) {
            $r = array_map(fn($v) => is_string($v) ? trim(str_replace(',', '.', $v)) : '', (array)$r) + ['from' => '', 'to' => '', 'pct' => '', 'hours' => ''];
            if (implode('', $r) === '') continue;
            foreach (['from', 'to', 'pct', 'hours'] as $k) if (!is_numeric($r[$k])) $bandErr = 'Bonus Uriela: wypełnij cztery pola w wierszu albo zostaw cały pusty.';
            if ($bandErr) break;
            $r = ['from' => (int)$r['from'], 'to' => (int)$r['to'], 'pct' => (int)$r['pct'], 'hours' => round((float)$r['hours'], 2)];
            if ($r['from'] < 1 || $r['to'] > 120 || $r['from'] > $r['to'] || $r['pct'] < 1 || $r['pct'] > 1000 || $r['hours'] <= 0 || $r['hours'] > 72) $bandErr = 'Bonus Uriela: poziomy muszą być od 1 do 120, bonus od 1 do 1000%, a czas od 0,1 do 72 godzin.';
            $bands[] = $r;
        }
        usort($bands, fn($a, $b) => $a['from'] <=> $b['from']);
        for ($i = 1; $i < count($bands); $i++) if ($bands[$i]['from'] <= $bands[$i - 1]['to']) $bandErr = $bandErr ?? 'Bonus Uriela: przedziały poziomów nie mogą na siebie nachodzić.';
        $bio = str_replace(',', '.', post('bio')); if (!is_numeric($bio) || $bio <= 0 || $bio > 72) $bandErr = $bandErr ?? 'Biolog: czas musi być liczbą od 0,5 do 72 godzin.';
        $lead = str_replace(',', '.', post('leader')); if (!is_numeric($lead) || $lead <= 0 || $lead > 24) $bandErr = $bandErr ?? 'Księga Lidera+: czas musi być liczbą od 0,5 do 24 godzin.';
        if ($bandErr) flash($bandErr, 'err');
        elseif (post('name', 60) === '' || !$s || !$e || $e <= $s) flash('Podaj nazwę oraz daty. Koniec serwera musi być później niż start.', 'err');
        elseif ($l !== '' && !safe_url($l)) flash('Link musi zaczynać się od https://.', 'err');
        else { foreach (['server_name' => post('name', 60), 'server_start' => $s, 'server_end' => $e, 'server_link' => $l, 'registration' => post('reg') === '1' ? '1' : '0', 'routine' => post('routine', 6000), 'uriel' => json_encode($bands), 'bio_hours' => (string)max(0.5, round((float)$bio, 1)), 'leader_hours' => (string)max(0.5, round((float)$lead, 1))] as $k => $v) set_setting($k, $v); flash('Ustawienia serwera zapisane.'); }
        redirect($here);
    } else redirect($here);
}
$dt = fn(?string $v) => $v ? str_replace(' ', 'T', $v) : '';
page_top('Panel administratora', 'admin'); ?>
<h1>Panel administratora</h1>
<nav class="tabs" aria-label="Działy panelu"><?php foreach ($tabs as $k => $t): ?><a href="<?= url('admin', $k ? ['z' => $k] : []) ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach ?></nav>

<?php if ($tab === ''):
$from = shift_day(today(), -29);
// Te strony widać bez logowania, wszystkie pozostałe tylko po zalogowaniu.
$guestPages = "('login', 'rejestracja', 'haslo', 'nowe-haslo')";
$h = array_column(rows("SELECT day, SUM(n) v, COUNT(DISTINCT visitor) u FROM hits WHERE day >= ? AND page NOT IN $guestPages GROUP BY day", [$from]), null, 'day');
$g = row("SELECT COALESCE(SUM(CASE WHEN day = ? THEN n END), 0) d, COALESCE(SUM(n), 0) m FROM hits WHERE day >= ? AND page IN $guestPages", [today(), $from]);
$views = $uniq = []; for ($d = $from; $d <= today(); $d = shift_day($d, 1)) { $x = (new DateTime($d))->format('d.m'); $views[] = [$x, (int)($h[$d]['v'] ?? 0), short_date($d) . ': ' . (int)($h[$d]['v'] ?? 0) . ' odsłon']; $uniq[] = [$x, (int)($h[$d]['u'] ?? 0), short_date($d) . ': ' . (int)($h[$d]['u'] ?? 0) . ' ' . plural((int)($h[$d]['u'] ?? 0), 'gracz', 'graczy', 'graczy')]; }
$chars = []; foreach (rows('SELECT c.*, u.login FROM characters c JOIN users u ON u.id = c.user_id') as $c) $chars[] = [$c, progress($c, char_entries((int)$c['id']), today(), setting('server_end'))];
usort($chars, fn($a, $b) => $b[1]['share'] <=> $a[1]['share']);
$cn = count($chars); $done = count(array_filter($chars, fn($x) => $x[1]['done'])); $ok = count(array_filter($chars, fn($x) => !$x[1]['done'] && $x[1]['eta_days'] && $x[1]['eta_days'] <= $x[1]['days']));
$week = shift_day(today(), -6); $pp = []; foreach ($chars as [$c, $p]) foreach ($p['history'] as $e) $pp[$e['day']] = ($pp[$e['day']] ?? 0) + $e['gain_exp'];
?>
<dl class="facts wide">
<div><dt>Odsłony graczy dzisiaj</dt><dd><?= num((float)($h[today()]['v'] ?? 0)) ?></dd></div>
<div><dt>Gracze dzisiaj</dt><dd><?= num((float)($h[today()]['u'] ?? 0)) ?></dd></div>
<div><dt>Konta</dt><dd><?= val('SELECT COUNT(*) FROM users') ?></dd></div>
<div><dt>Aktywne konta w tym tygodniu</dt><dd><?= val('SELECT COUNT(*) FROM users WHERE last_seen >= ?', [$week]) ?></dd></div>
<div><dt>Śledzone postacie</dt><dd><?= $cn ?></dd></div>
<div><dt>Średni poziom</dt><dd><?= $cn ? num(array_sum(array_map(fn($x) => $x[1]['level'], $chars)) / $cn, 1) : 'brak' ?></dd></div>
<div><dt>Z kompletem EXP na czempiona</dt><dd><?= $done ?></dd></div>
<div><dt>W tempie, żeby zdążyć</dt><dd><?= $ok ?></dd></div>
</dl>
<div class="cols"><section class="card"><h2>Odsłony graczy, ostatnie 30 dni</h2><?= bars($views, 'Odsłony zalogowanych graczy w ostatnich 30 dniach') ?></section>
<section class="card"><h2>Gracze, ostatnie 30 dni</h2><?= bars($uniq, 'Liczba zalogowanych graczy w ostatnich 30 dniach') ?></section></div>
<section><h2>Strony najczęściej otwierane przez graczy</h2><?php $names = ['start' => 'Start', 'login' => 'Logowanie', 'rejestracja' => 'Nowe konto', 'haslo' => 'Przypomnienie hasła', 'nowe-haslo' => 'Nowe hasło', 'postac' => 'Strona postaci', 'eventy' => 'Eventy i daty', 'event' => 'Szczegóły eventu', 'metiny' => 'Metiny', 'konto' => 'Konto']; ?>
<div class="scroll"><table><thead><tr><th>Strona</th><th class="n">Odsłony, 30 dni</th></tr></thead><tbody><?php foreach (rows("SELECT page, SUM(n) v FROM hits WHERE day >= ? AND page NOT IN $guestPages GROUP BY page ORDER BY v DESC", [$from]) as $x) echo '<tr><td>' . h($names[$x['page']] ?? $x['page']) . '</td><td class="n">' . num((float)$x['v']) . '</td></tr>' ?></tbody></table></div></section>
<section><h2>Wejścia niezalogowanych</h2><p>Dzisiaj: <b><?= num((float)$g['d']) ?></b>, w ostatnich 30 dniach: <b><?= num((float)$g['m']) ?></b>.</p>
<p class="muted small">To otwarcia stron logowania, zakładania konta i przypomnienia hasła. Są wśród nich boty, które odwiedzają każdą publiczną stronę.</p></section>
<section><h2>Postacie</h2><?php if (!$cn): ?><p class="muted">Nikt nie dodał jeszcze postaci.</p><?php else: ?>
<div class="scroll"><table class="stack"><thead><tr><th>Postać</th><th>Gracz</th><th>Poziom</th><th class="n">Brakuje</th><th class="n">EXP dziennie</th><th>Koniec w tym tempie</th><th>Ostatni wpis</th></tr></thead><tbody><?php foreach ($chars as [$c, $p]): ?><tr><th scope="row"><?= h($c['name']) ?></th><td data-l="Gracz"><?= h($c['login']) ?></td><td data-l="Poziom"><?= $p['level'] ?>, <?= pc($p['pct']) ?></td><td class="n" data-l="Brakuje"><?= pc($p['left_pp']) ?></td><td class="n" data-l="EXP dziennie"><?= short_exp($p['pace']) ?></td><td data-l="Koniec w tym tempie"><?= $p['done'] ? 'gotowe' : ($p['eta_day'] ? pl_date($p['eta_day']) : 'nieznany') ?></td><td data-l="Ostatni wpis"><?= short_date($p['updated']) ?></td></tr><?php endforeach ?></tbody></table></div>
<?php $exp = []; for ($d = $from; $d <= today(); $d = shift_day($d, 1)) $exp[] = [(new DateTime($d))->format('d.m'), max(0, $pp[$d] ?? 0) / 1e6, short_date($d) . ': ' . short_exp(max(0, $pp[$d] ?? 0)) . ' EXP']; ?>
<h3>EXP wbity przez wszystkich, w milionach</h3><?= bars($exp, 'EXP wbity przez wszystkie postacie w ostatnich 30 dniach') ?><?php endif ?></section>
<p class="muted small">Gracz liczy się raz dziennie, nawet jeśli wchodzi z kilku urządzeń. Statystyki nie zapisują adresów IP.</p>

<?php elseif ($tab === 'eventy'):
$new = get('nowy');
if (!$edit && get('id')) { $edit = row('SELECT * FROM events WHERE id = ?', [(int)get('id')]); if ($edit) { $edit['slots'] = []; foreach (rows('SELECT * FROM slots WHERE event_id = ?', [$edit['id']]) as $s) $edit['slots'][$s['weekday']][$s['hour']] = 1; } }
if (!$edit && $new) $edit = ['id' => 0, 'kind' => $new === 'tydzien' ? 'weekly' : 'extra', 'name' => '', 'image' => '', 'link' => '', 'summary' => '', 'details' => '', 'items' => '', 'focus' => '', 'focus_note' => '', 'min_level' => 0, 'starts_at' => today() . ' 00:00', 'ends_at' => shift_day(today(), 7) . ' 23:59', 'visible' => 1, 'slots' => []];
if ($edit): $wk = $edit['kind'] === 'weekly'; foreach (flash() as [$t, $m]) echo '<p class="msg msg-' . h($t) . '" role="alert">' . h($m) . '</p>'; ?>
<p><a href="<?= $here ?>">Wróć do listy eventów</a></p>
<section class="card wide-form"><h2><?= $edit['id'] ? 'Edytuj event' : ($wk ? 'Nowy event tygodniowy' : 'Nowy event dodatkowy') ?></h2>
<form method="post" enctype="multipart/form-data" action="<?= $here ?>"><?= csrf_field() ?><input type="hidden" name="a" value="save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><input type="hidden" name="kind" value="<?= $wk ? 'weekly' : 'extra' ?>">
<?= field('Nazwa', 'name', $edit['name'], 'text', 'required maxlength="80"') ?>
<?php if ($wk): ?><fieldset><legend>Kiedy trwa</legend><div class="scroll"><table class="pick"><thead><tr><th></th><?php foreach (SLOTS as $s => $_) echo '<th>' . slot_label($s) . '</th>' ?></tr></thead><tbody><?php foreach (DAYS as $d => $n): ?><tr><th scope="row"><?= $n ?></th><?php foreach (SLOTS as $s => $_): ?><td><input type="checkbox" name="slot[<?= $d ?>][<?= $s ?>]" value="1" aria-label="<?= $n ?>, <?= slot_label($s) ?>"<?= !empty($edit['slots'][$d][$s]) ? ' checked' : '' ?>></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div></fieldset>
<?php else: ?><div class="two"><?= field('Początek', 'starts', $dt($edit['starts_at']), 'datetime-local', 'required'), field('Koniec', 'ends', $dt($edit['ends_at']), 'datetime-local', 'required') ?></div><?= field('Od poziomu', 'min_level', (string)$edit['min_level'], 'number', 'min="0" max="120"', '0 oznacza każdy poziom.') ?><?php endif ?>
<?= field('W skrócie', 'summary', $edit['summary'], 'text', 'maxlength="300"', 'Jedno zdanie widoczne na stronie głównej.') ?>
<label class="f"><span>Najważniejsze informacje</span><textarea name="details" rows="9" maxlength="8000"><?= h($edit['details']) ?></textarea><small>Pokażą się po kliknięciu nazwy. Wiersz zaczynający się od „- ” stanie się punktem listy. Zrzut ekranu wstawisz wierszem: obraz: adres | podpis.</small></label>
<label class="f"><span>Przedmioty do zdobycia</span><textarea name="items" rows="5" maxlength="6000" placeholder="Skarpetka | https://pl-wiki.metin2.gameforge.com/images/9/94/Skarpetka.png"><?= h($edit['items']) ?></textarea><small>Każdy przedmiot w osobnym wierszu: nazwa | adres obrazka. Adres skopiujesz na wiki: prawy przycisk na obrazku, „Kopiuj adres obrazu”. Obrazek można pominąć. Na końcu możesz dopisać cenę: nazwa | adres obrazka | 40 monet.</small></label>
<div class="two"><?= field('Adres obrazka eventu', 'image', $edit['image'], 'text', 'maxlength="500"'), field('Albo wgraj plik', 'file', '', 'file', 'accept="image/png,image/jpeg,image/gif,image/webp"', 'PNG, JPG, GIF lub WebP do 1 MB.') ?></div>
<?= field('Link do pełnego opisu', 'link', $edit['link'], 'url', 'maxlength="500"') ?>
<div class="two"><label class="f"><span>Na czym zyskuje gracz</span><select name="focus"><?php foreach (FOCUS as $k => $t) echo '<option value="' . $k . '"' . ($k === $edit['focus'] ? ' selected' : '') . '>' . $t . '</option>' ?></select><small>„Zarobek” i „Doświadczenie” trafiają do sekcji „Na czym się skupić”.</small></label><?= field('Dlaczego warto', 'focus_note', $edit['focus_note'], 'text', 'maxlength="300"') ?></div>
<label class="check"><input type="checkbox" name="visible" value="1"<?= $edit['visible'] ? ' checked' : '' ?>> Widoczny na stronie</label>
<button class="btn">Zapisz event</button></form>
<?php if ($edit['id']): ?><form method="post" action="<?= $here ?>" data-confirm="Usunąć event <?= h($edit['name']) ?>? Tego nie da się cofnąć."><?= csrf_field() ?><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><button class="link danger">Usuń event</button></form><?php endif ?></section>
<?php else: ?>
<p class="actions"><a class="btn" href="<?= url('admin', ['z' => 'eventy', 'nowy' => 'dodatkowy']) ?>">Dodaj event dodatkowy</a><a class="btn btn-2" href="<?= url('admin', ['z' => 'eventy', 'nowy' => 'tydzien']) ?>">Dodaj event do planu tygodnia</a></p>
<?php foreach (['extra' => 'Eventy dodatkowe', 'weekly' => 'Plan tygodnia'] as $k => $t): ?><section><h2><?= $t ?></h2><div class="scroll"><table class="stack"><thead><tr><th>Event</th><th>Kiedy</th><th>Oznaczenie</th><th></th></tr></thead><tbody>
<?php foreach (rows('SELECT * FROM events WHERE kind = ? ORDER BY ends_at DESC, id', [$k]) as $e): ?><tr<?= $e['visible'] ? '' : ' class="past"' ?>><th scope="row"><?= icon($e['image'], $e['name'], 'slot-s') ?> <?= h($e['name']) ?><?= $e['visible'] ? '' : ' <small>ukryty</small>' ?></th><td data-l="Kiedy"><?= h(event_when($e)) ?></td><td data-l="Oznaczenie"><?= focus_tag($e) ?: 'brak' ?></td><td><a href="<?= url('admin', ['z' => 'eventy', 'id' => $e['id']]) ?>">Edytuj</a></td></tr><?php endforeach ?></tbody></table></div></section><?php endforeach; endif ?>

<?php elseif ($tab === 'daty'):
$form = function (array $x) use ($dt, $here) { ?>
<form method="post" action="<?= $here ?>"><?= csrf_field() ?><input type="hidden" name="a" value="save"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
<div class="two"><?= field('Data i godzina', 'at', $dt($x['at']), 'datetime-local', 'required'), field('Nazwa', 'title', $x['title'], 'text', 'required maxlength="120"') ?></div>
<?= field('Uwaga', 'note', $x['note'], 'text', 'maxlength="400"') ?><label class="check"><input type="checkbox" name="important" value="1"<?= $x['important'] ? ' checked' : '' ?>> Wyróżnij jako ważną</label><button class="btn">Zapisz datę</button></form>
<?php }; ?>
<section class="card wide-form"><h2>Dodaj datę</h2><?php $form(['id' => 0, 'at' => '', 'title' => '', 'note' => '', 'important' => 0]) ?></section>
<section class="wide-form"><h2>Zapisane daty</h2><?php foreach (rows('SELECT * FROM dates ORDER BY at') as $x): ?><details class="line"><summary><?= pl_date($x['at'], true) ?>: <?= h($x['title']) ?></summary><?php $form($x) ?>
<form method="post" action="<?= $here ?>" data-confirm="Usunąć datę „<?= h($x['title']) ?>”?"><?= csrf_field() ?><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="link danger">Usuń datę</button></form></details><?php endforeach ?></section>

<?php elseif ($tab === 'metiny'): $mc = metin_config(); $cnt = array_column(rows('SELECT map, COUNT(*) n FROM metin_marks GROUP BY map'), 'n', 'map'); ?>
<section class="card wide-form"><h2>Mapy i czas odradzania</h2><p>Czas to długość odliczania po kliknięciu kanału. Domyślne wartości pochodzą z angielskiej wiki.</p>
<form method="post" action="<?= $here ?>" id="mczas"><?= csrf_field() ?><input type="hidden" name="a" value="save"></form>
<table class="pick"><thead><tr><th>Mapa</th><th>Minuty</th><th>Widoczna</th><th>Znaczniki</th></tr></thead><tbody><?php foreach (METIN_MAPS as $k => $m): ?><tr><th scope="row"><?= h($m['name']) ?></th><td><input form="mczas" name="min[<?= $k ?>]" inputmode="numeric" value="<?= metin_minutes($k) ?>" aria-label="Minuty, <?= h($m['name']) ?>"></td><td><input form="mczas" type="checkbox" name="show[<?= $k ?>]" value="1" aria-label="Widoczna, <?= h($m['name']) ?>"<?= empty($mc[$k]['hidden']) ? ' checked' : '' ?>></td>
<td><?= (int)($cnt[$k] ?? 0) ?><?php if (!empty($cnt[$k])): ?> <form method="post" action="<?= $here ?>" class="inl" data-confirm="Usunąć wszystkie znaczniki graczy z mapy <?= h($m['name']) ?>? Tego nie da się cofnąć."><?= csrf_field() ?><input type="hidden" name="a" value="clear"><input type="hidden" name="map" value="<?= $k ?>"><button class="link">Usuń</button></form><?php endif ?></td></tr><?php endforeach ?></tbody></table>
<button class="btn" form="mczas">Zapisz ustawienia</button></section>

<?php elseif ($tab === 'gracze'): ?>
<?php if (isset($_SESSION['link'])): [$ln, $lu] = $_SESSION['link']; unset($_SESSION['link']); ?><section class="card wide-form"><h2>Link dla gracza <?= h($ln) ?></h2><p>Wyślij go tylko tej osobie. Działa 24 godziny i można go użyć raz.</p><input class="copy" readonly value="<?= h($lu) ?>" aria-label="Link do ustawienia hasła"></section><?php endif ?>
<section class="card wide-form"><h2>Dodaj gracza</h2><form method="post" action="<?= $here ?>"><?= csrf_field() ?><input type="hidden" name="a" value="create"><div class="two"><?= field('Login', 'login', '', 'text', 'required minlength="3" maxlength="24" autocomplete="off"'), field('E-mail', 'email', '', 'email', 'required autocomplete="off"') ?></div><button class="btn">Dodaj gracza</button></form></section>
<section><h2>Konta</h2><div class="scroll"><table class="stack"><thead><tr><th>Login</th><th>E-mail</th><th class="n">Postacie</th><th>Założone</th><th>Ostatnio</th><th>Działania</th></tr></thead><tbody>
<?php foreach (rows('SELECT u.*, (SELECT COUNT(*) FROM characters c WHERE c.user_id = u.id) n FROM users u ORDER BY u.id') as $x): ?><tr<?= $x['blocked'] ? ' class="past"' : '' ?>><th scope="row"><?= h($x['login']) ?><?= $x['is_admin'] ? ' <small>administrator</small>' : '' ?><?= $x['blocked'] ? ' <small>zablokowany</small>' : '' ?><?= $x['totp'] ? ' <small>kod z aplikacji</small>' : '' ?></th><td data-l="E-mail"><?= h($x['email']) ?></td><td class="n" data-l="Postacie"><?= $x['n'] ?></td><td data-l="Założone"><?= pl_date($x['created']) ?></td><td data-l="Ostatnio"><?= $x['last_seen'] ? pl_date($x['last_seen']) : 'nigdy' ?></td>
<td class="acts"><?php foreach (['link' => ['Link do hasła', ''], 'block' => [$x['blocked'] ? 'Odblokuj' : 'Zablokuj', ''], 'admin' => [$x['is_admin'] ? 'Odbierz panel' : 'Daj dostęp do panelu', $x['is_admin'] ? '' : 'Dać graczowi ' . $x['login'] . ' pełny dostęp do panelu administratora?'], 'nocode' => ['Wyłącz kod', 'Wyłączyć graczowi ' . $x['login'] . ' kod z aplikacji? Do logowania wystarczy mu wtedy samo hasło.'], 'delete' => ['Usuń', 'Usunąć konto ' . $x['login'] . ' razem z postaciami i historią? Tego nie da się cofnąć.']] as $act => [$t, $conf]): if (((int)$x['id'] === $me && $act !== 'link') || ($act === 'nocode' && !$x['totp'])) continue; ?><form method="post" action="<?= $here ?>"<?= $conf ? ' data-confirm="' . h($conf) . '"' : '' ?>><?= csrf_field() ?><input type="hidden" name="a" value="<?= $act ?>"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="link"><?= $t ?></button></form><?php endforeach ?></td></tr><?php endforeach ?></tbody></table></div></section>

<?php else: ?>
<section class="card wide-form"><h2>Serwer</h2><form method="post" action="<?= $here ?>"><?= csrf_field() ?>
<?= field('Nazwa serwera', 'name', setting('server_name'), 'text', 'required maxlength="60"', 'Widoczna w nagłówku strony i w e-mailach.') ?>
<div class="two"><?= field('Start serwera', 'start', $dt(setting('server_start')), 'datetime-local', 'required'), field('Koniec serwera', 'end', $dt(setting('server_end')), 'datetime-local', 'required', 'Od tej daty zależy licznik i cele dzienne.') ?></div>
<?= field('Link do informacji o serwerze', 'link', setting('server_link'), 'url', 'maxlength="500"') ?>
<label class="f"><span>Czego pilnować co tydzień i co dzień</span><textarea name="routine" rows="14" maxlength="6000"><?= h(setting('routine')) ?></textarea></label>
<fieldset><legend>Bonus Uriela</legend><div class="scroll"><table class="pick"><thead><tr><th>Od poziomu</th><th>Do poziomu</th><th>Bonus w %</th><th>Czas w godzinach</th></tr></thead><tbody><?php $bs = uriel_bands(); for ($i = 0, $n = max(6, count($bs) + 1); $i < $n; $i++): ?><tr><?php foreach (['from' => 'Od poziomu', 'to' => 'Do poziomu', 'pct' => 'Bonus w %', 'hours' => 'Czas w godzinach'] as $k => $t): ?><td><input name="u[<?= $i ?>][<?= $k ?>]" inputmode="decimal" aria-label="<?= $t ?>, wiersz <?= $i + 1 ?>" value="<?= h(str_replace('.', ',', (string)($bs[$i][$k] ?? ''))) ?>"></td><?php endforeach ?></tr><?php endfor ?></tbody></table></div><small>Puste wiersze są pomijane. Zmiana działa od następnego włączenia bonusu.</small></fieldset>
<?= field('Biolog: co ile godzin można oddać przedmiot', 'bio', str_replace('.', ',', (string)bio_hours()), 'text', 'required inputmode="decimal"', 'Wiki podaje 22 godziny. Zmiana działa od następnego włączenia.') ?>
<?= field('Księga Lidera+: czas działania w godzinach', 'leader', str_replace('.', ',', (string)leader_hours()), 'text', 'required inputmode="decimal"', 'Wiki podaje 3 godziny. Zmiana działa od następnego włączenia.') ?>
<label class="check"><input type="checkbox" name="reg" value="1"<?= setting('registration') === '1' ? ' checked' : '' ?>> Gracze mogą sami zakładać konta</label><button class="btn">Zapisz ustawienia</button></form></section>
<?php endif; page_end();

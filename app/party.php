<?php
// Party i wspólny licznik Księgi Lidera+. Gracz może być naraz w jednym party; sam licznik bez party to party jednoosobowe.
const PARTY_MAX = 8;            // tyle osób mieści grupa w grze
const PARTY_IDLE = 12 * 3600;   // zapomniane party znika po tylu sekundach bez ruchu
const LEADER_ICON = 'https://pl-wiki.metin2.gameforge.com/images/e/e0/Ksi%C4%99ga_Lidera.png';
function leader_hours(): float { return (float)(setting('leader_hours') ?: 3); }

function party_clean(): void { q('DELETE FROM parties WHERE active < ? AND COALESCE(until, 0) < ?', [time() - PARTY_IDLE, time() - PARTY_IDLE]); }
/** Party gracza razem z osobami albo null. */
function party_of(int $uid): ?array {
    $p = row('SELECT p.*, m.seen FROM parties p JOIN party_members m ON m.party_id = p.id WHERE m.user_id = ? AND m.joined = 1', [$uid]);
    if (!$p) return null;
    $p['with'] = []; $p['waiting'] = [];
    foreach (rows('SELECT m.user_id, m.joined, u.login FROM party_members m JOIN users u ON u.id = m.user_id WHERE m.party_id = ? ORDER BY m.at, u.login', [$p['id']]) as $r)
        if ((int)$r['user_id'] !== $uid) $p[$r['joined'] ? 'with' : 'waiting'][(int)$r['user_id']] = $r['login'];
    return $p;
}
function party_invites(int $uid): array {
    return rows('SELECT m.party_id, u.login, p.until FROM party_members m JOIN parties p ON p.id = m.party_id JOIN users u ON u.id = m.invited_by WHERE m.user_id = ? AND m.joined = 0 AND u.blocked = 0 ORDER BY m.at', [$uid]);
}
function names_txt(array $n): string { $n = array_values($n); $last = array_pop($n); return $n ? implode(', ', $n) . ' i ' . $last : (string)$last; }
/** To, na co skrypt strony ma zadzwonić: koniec księgi, dopóki gracz go nie potwierdzi (najdłużej pół godziny). */
function party_alarm(?array $p): ?array {
    $u = (int)($p['until'] ?? 0);
    if (!$u || $u <= (int)$p['seen'] || $u < time() - 1800) return null;
    return ['id' => 'p' . $p['id'], 'until' => $u, 'name' => $p['with'] ? 'Party z ' . names_txt($p['with']) : 'Księga Lidera+', 'party' => true];
}
function party_alarm_for(int $uid): ?array { party_clean(); return party_alarm(party_of($uid)); }

/** Loginy pasujące do wpisanego tekstu. Najpierw te, które się od niego zaczynają. */
function party_suggest(int $uid, string $txt): array {
    $p = party_of($uid); $skip = [$uid => 1] + ($p ? $p['with'] + $p['waiting'] : []); $a = $b = [];
    foreach (rows('SELECT id, login FROM users WHERE blocked = 0 ORDER BY login COLLATE NOCASE') as $r) {
        if (isset($skip[$r['id']])) continue;
        $at = $txt === '' ? 0 : mb_stripos($r['login'], $txt);
        if ($at === 0) $a[] = $r['login']; elseif ($at !== false) $b[] = $r['login'];
    }
    return array_slice(array_merge($a, $b), 0, 8);
}

/** Wykonuje kliknięcie. Zwraca treść błędu albo null. */
function party_do(int $uid, string $a): ?string {
    $now = time(); $p = party_of($uid); $id = (int)($p['id'] ?? 0);
    $create = function () use ($uid, $now) {
        q('INSERT INTO parties (owner_id, active) VALUES (?, ?)', [$uid, $now]); $id = (int)db()->lastInsertId();
        q('INSERT INTO party_members (party_id, user_id, invited_by, joined, at) VALUES (?, ?, ?, 1, ?)', [$id, $uid, $uid, $now]); return $id;
    };
    if ($a === 'start') {
        $id = $id ?: $create();
        q('UPDATE parties SET until = ?, active = ? WHERE id = ?', [$now + (int)round(leader_hours() * 3600), $now, $id]);
    } elseif ($a === 'invite') {
        $login = post('login', 60);
        if ($login === '') return 'Wpisz nazwę konta gracza.';
        $to = row('SELECT id, login FROM users WHERE login = ? AND blocked = 0', [$login]);
        if (!$to) return 'Nie ma na stronie gracza o nazwie „' . $login . '”. Wybierz go z podpowiedzi.';
        if ((int)$to['id'] === $uid) return 'To Twoje konto. Wpisz nazwę innego gracza.';
        if (isset($p['with'][$to['id']])) return $to['login'] . ' jest już w Twoim party.';
        if (isset($p['waiting'][$to['id']])) return $to['login'] . ' ma już zaproszenie. Poczekaj na odpowiedź.';
        if ($p && 1 + count($p['with']) + count($p['waiting']) >= PARTY_MAX) return 'W party może być najwyżej ' . PARTY_MAX . ' osób.';
        if (throttled('party:' . $uid, 20, 10)) return 'Za dużo zaproszeń naraz. Spróbuj za kilka minut.';
        hit_attempt('party:' . $uid); $id = $id ?: $create();
        q('INSERT INTO party_members (party_id, user_id, invited_by, joined, at) VALUES (?, ?, ?, 0, ?)', [$id, $to['id'], $uid, $now]);
        q('UPDATE parties SET active = ? WHERE id = ?', [$now, $id]);
    } elseif ($a === 'accept') {
        $new = (int)post('party');
        if (!val('SELECT 1 FROM party_members WHERE party_id = ? AND user_id = ? AND joined = 0', [$new, $uid])) return 'To zaproszenie jest już nieaktualne.';
        if ($p && $p['with']) return 'Jesteś już w party z ' . names_txt($p['with']) . '. Najpierw je zakończ.';
        if ($p) q('DELETE FROM parties WHERE id = ?', [$id]);
        q('UPDATE party_members SET joined = 1, at = ? WHERE party_id = ? AND user_id = ?', [$now, $new, $uid]);
        q('UPDATE parties SET active = ? WHERE id = ?', [$now, $new]);
    } elseif ($a === 'decline') q('DELETE FROM party_members WHERE party_id = ? AND user_id = ? AND joined = 0', [(int)post('party'), $uid]);
    elseif (!$p) return $a === 'end' || $a === 'ok' ? null : 'To party już się skończyło.';
    elseif ($a === 'cancel') q('DELETE FROM party_members WHERE party_id = ? AND user_id = ? AND joined = 0', [$id, (int)post('user')]);
    elseif ($a === 'end') (int)$p['owner_id'] === $uid ? q('DELETE FROM parties WHERE id = ?', [$id]) : q('DELETE FROM party_members WHERE party_id = ? AND user_id = ?', [$id, $uid]);
    elseif ($a === 'stop') q('UPDATE parties SET until = NULL, active = ? WHERE id = ?', [$now, $id]);
    elseif ($a === 'set') {
        if (!preg_match('/^(\d{1,2})(?:[:.,](\d{1,2}))?$/', post('left'), $t) || (int)($t[2] ?? 0) > 59 || ($sec = $t[1] * 3600 + (int)($t[2] ?? 0) * 60) > leader_hours() * 3600 || $sec < 60) return 'Wpisz czas jako godziny:minuty, np. 1:45, najwyżej ' . hours_txt(leader_hours()) . '.';
        q('UPDATE parties SET until = ?, active = ? WHERE id = ?', [$now + $sec, $now, $id]);
    } elseif ($a === 'ok') { $u = (int)post('until'); if ($u <= $now) q('UPDATE party_members SET seen = MAX(seen, ?) WHERE party_id = ? AND user_id = ?', [$u, $id, $uid]); }
    // Party jednoosobowe bez licznika i bez zaproszeń nie jest już do niczego potrzebne.
    q('DELETE FROM parties WHERE until IS NULL AND id = ? AND (SELECT COUNT(*) FROM party_members WHERE party_id = parties.id) = 1', [$id]);
    return null;
}

function party_form(string $a, string $inside, string $attr = ''): string {
    return '<form method="post" action="' . url('party') . '" data-party ' . $attr . '>' . csrf_field() . '<input type="hidden" name="a" value="' . $a . '">' . $inside . '</form>';
}
/** Pasek party. Na stronie Start jest zawsze, na pozostałych tylko wtedy, gdy coś się dzieje. */
function party_html(int $uid, bool $full): string {
    $p = party_of($uid); $o = '';
    foreach (party_invites($uid) as $i) {
        $hid = '<input type="hidden" name="party" value="' . (int)$i['party_id'] . '">';
        $o .= '<div class="party invite"><p><strong>' . h($i['login']) . '</strong> zaprasza Cię do party.' . ((int)$i['until'] > time() ? ' Zostało liderki: ' . countdown('@' . $i['until']) : '') . '</p><div class="party-act">'
            . party_form('accept', $hid . '<button class="btn">Dołącz</button>') . party_form('decline', $hid . '<button class="link">Odrzuć</button>') . '</div></div>';
    }
    if (!$p && !$full) return $o;
    $u = (int)($p['until'] ?? 0); $on = $u > time(); $two = $p && count($p['with']) === 1;
    $o .= '<div class="party">' . icon(LEADER_ICON, 'Księga Lidera+', 'slot-l') . '<div class="party-main"><h2>' . ($p && $p['with'] ? 'Jesteś w party z ' . h(names_txt($p['with'])) : 'Księga Lidera+') . '</h2><div class="party-time">';
    if ($on) $o .= '<span>Pozostało liderki:</span> ' . countdown('@' . $u) . party_form('start', '<button class="btn btn-2" data-ask="Liderka jeszcze działa. Zacząć odliczanie od nowa' . ($p['with'] ? ' dla całego party' : '') . '?">Włącz od nowa</button>')
        . '<button type="button" class="link" data-partyset>Popraw</button>' . party_form('stop', '<button class="link" data-ask="Zatrzymać odliczanie' . ($p['with'] ? ' dla całego party' : '') . '?">Zatrzymaj</button>');
    else $o .= party_form('start', '<button class="btn">' . ($u ? 'Włącz następną' : 'Włącz liderkę+') . '</button>') . '<small>' . ($u ? 'Liderka się skończyła.' : '+100% PD dla całej grupy przez ' . hours_txt(leader_hours())) . '</small>';
    $o .= '</div>';
    foreach ($p['waiting'] ?? [] as $id => $login) $o .= '<div class="party-wait"><span>Zaproszenie dla <strong>' . h($login) . '</strong> czeka na odpowiedź.</span>' . party_form('cancel', '<input type="hidden" name="user" value="' . $id . '"><button class="link">Cofnij</button>') . '</div>';
    $o .= '</div><div class="party-side">';
    if (!$p || 1 + count($p['with']) + count($p['waiting']) < PARTY_MAX) $o .= party_form('invite', '<label for="party-login">Zaproś do party</label><div class="party-pick"><input id="party-login" name="login" maxlength="60" placeholder="Nazwa konta" autocomplete="off" autocapitalize="none" spellcheck="false" required role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="party-list"><ul id="party-list" role="listbox" aria-label="Gracze" hidden></ul><button class="btn btn-2">Zaproś</button></div>');
    if ($p && ($p['with'] || $p['waiting'])) {
        $own = (int)$p['owner_id'] === $uid;
        $o .= party_form('end', '<button class="link danger" data-ask="' . ($own && !$two && $p['with'] ? 'Zakończyć party dla wszystkich?' : ($own || $two ? 'Zakończyć party?' : 'Wyjść z party?')) . '">' . ($own || $two ? 'Koniec party' : 'Wyjdź z party') . '</button>');
    }
    return $o . '</div></div>';
}
function party_box(int $uid, bool $full): void { echo '<div id="party"' . ($full ? ' data-full' : '') . '>' . party_html($uid, $full) . '</div>'; }

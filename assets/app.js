(() => {
  // Liczniki: czas serwera, żeby źle ustawiony zegar komputera nie psuł odliczania.
  const skew = Number(document.body.dataset.now) * 1000 - Date.now();
  const pad = n => String(n).padStart(2, '0');
  const start = Date.now() + skew;
  const tick = () => document.querySelectorAll('[data-until]').forEach(el => {
    const end = Number(el.dataset.until) * 1000, now = Date.now() + skew;
    const s = Math.max(0, Math.floor((end - now) / 1000)), d = Math.floor(s / 86400);
    el.textContent = (d ? d + '\u00a0' + (d === 1 ? 'dzień' : 'dni') + ' ' : '') + pad(Math.floor(s % 86400 / 3600)) + ':' + pad(Math.floor(s % 3600 / 60)) + ':' + pad(s % 60);
    // Po zmianie eventu podmień tylko tę część strony, żeby nie skasować wpisywanych danych ani dźwięku.
    if (s === 0 && end > start && !el.dataset.done && el.closest('.now')) { el.dataset.done = 1; setTimeout(swapNow, 1500); }
  });
  const swapNow = async () => {
    try {
      const d = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
      const a = document.querySelector('.now'), b = d.querySelector('.now');
      if (a && b) a.replaceWith(b);
    } catch { setTimeout(swapNow, 30000); }
  };
  tick();

  // --- Bonus Uriela ---
  let bonus = JSON.parse(document.body.dataset.bonus || '[]');
  let lead = JSON.parse(document.body.dataset.lead || 'null'); // Księga Lidera+, własna albo wspólna z party
  const alarms = () => lead && !done.has(key(lead)) ? [...bonus, lead] : bonus;
  const alarm = document.getElementById('alarm'), unlock = document.getElementById('dzwiek');
  const done = new Set(); // potwierdzone w tej karcie, nawet gdy zapis na serwerze się nie uda
  const key = b => b.id + ':' + b.until;
  let ctx, lastRing = 0, lastCheck = 0, checking = false;
  const title = document.title;
  let bio = JSON.parse(document.body.dataset.bio || '[]'); const bioSeen = new Set(), born = Date.now() + skew;

  const audio = () => { ctx ||= new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state !== 'running') ctx.resume().then(showUnlock, () => {}); return ctx; };
  const showUnlock = () => { unlock.hidden = !alarms().length || !!(ctx && ctx.state === 'running'); };
  // Dzwoneczki: kilka krótkich, wybrzmiewających tonów. Druga liczba w nawiasach to głośność.
  const ring = () => {
    if (!ctx || ctx.state !== 'running') return;
    [784, 1047, 1319, 1047, 1568].forEach((f, n) => {
      const t = ctx.currentTime + .02 + n * .16;
      [[1, .045, 1.1], [2.76, .007, .4]].forEach(([m, v, len]) => {
        const o = ctx.createOscillator(), g = ctx.createGain();
        o.frequency.value = f * m; g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(v, t + .015); g.gain.exponentialRampToValueAtTime(.0001, t + len);
        o.connect(g).connect(ctx.destination); o.start(t); o.stop(t + len);
      });
    });
  };
  const api = async (id, a, extra = {}) => {
    const head = { 'X-Metin': '1' };
    const get = await fetch('index.php?s=uriel' + (id ? '&id=' + id : ''), { headers: head, cache: 'no-store' });
    if (!get.ok) throw get.status;
    let r = await get.json();
    if (a) {
      const f = new FormData(); f.set('_t', r.token); f.set('id', id); f.set('a', a); for (const k in extra) f.set(k, extra[k]);
      const p = await fetch('index.php?s=uriel', { method: 'POST', headers: head, body: f });
      if (!p.ok) throw p.status;
      r = await p.json(); if (r.error) throw r.error;
    }
    bonus = r.list.filter(b => !done.has(key(b))); bio = r.bio;
    return r;
  };
  const place = (id, html) => { if (html !== null) document.querySelectorAll(`[data-timers="${id}"]`).forEach(f => { f.outerHTML = html; }); tick(); showUnlock(); };

  // Biolog: po upływie czasu przycisk zmienia się na „możesz oddać”, a dzwoneczki grają raz.
  const watchBio = () => bio.forEach(b => {
    const n = Date.now() + skew, k = key(b); if (b.until * 1000 > n || bioSeen.has(k)) return; bioSeen.add(k);
    if (b.until * 1000 <= born) return;
    api(b.id).then(r => {
      place(b.id, r.html);
      if (n - b.until * 1000 > 60000 || !r.bio.some(x => key(x) === k)) return;
      const c = audio(); if (navigator.locks) navigator.locks.request('metin-biolog', { ifAvailable: true }, l => l && c.state === 'running' && (ring(), new Promise(z => setTimeout(z, 3000)))); else ring();
    }).catch(() => {});
  });
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-bioset]'); if (!b) return;
    const left = prompt('Ile czasu zostało do oddania? Wpisz godziny:minuty, np. 5:30.'); if (left === null || !left.trim()) return;
    try { place(b.dataset.bioset, (await api(b.dataset.bioset, 'bio-set', { left: left.trim() })).html); }
    catch (x) { if (x === 401) location.reload(); else alert(typeof x === 'string' ? x : 'Nie udało się połączyć ze stroną. Spróbuj jeszcze raz.'); }
  });

  const watch = () => {
    const now = Date.now(), ended = alarms().filter(b => b.until * 1000 <= now + skew);
    if (!ended.length) { if (alarm.open) { alarm.close(); document.title = title; } return; }
    // Bonus mógł zostać potwierdzony albo przedłużony na innym urządzeniu.
    if (!checking && now - lastCheck > 10000) { checking = true; lastCheck = now; Promise.all([api(), pollParty()]).catch(() => {}).finally(() => { checking = false; watch(); }); if (!alarm.open) return; }
    if (checking && !alarm.open) return;
    const names = ended.map(b => b.name).join(', ');
    if (alarm.dataset.names !== names || !alarm.open) {
      alarm.dataset.names = names;
      alarm.querySelector('ul').replaceChildren(...ended.map(b => Object.assign(document.createElement('li'), { textContent: b.name })));
    }
    const only = ended.every(b => b.party) ? 'l' : ended.some(b => b.party) ? '' : 'u';
    alarm.querySelector('h2').textContent = { u: 'Bonus Uriela się skończył', l: 'Liderka+ się skończyła' }[only] || 'Skończyły się bonusy';
    if (!alarm.open) alarm.showModal();
    document.title = Math.floor(now / 1000) % 2 ? { u: 'Uriel: koniec bonusu!', l: 'Koniec liderki!' }[only] || 'Koniec bonusów!' : title;
    if (now - lastRing >= 4000) {
      lastRing = now; audio();
      // Przy kilku otwartych kartach dzwoni tylko jedna.
      if (navigator.locks) navigator.locks.request('metin-dzwonek', { ifAvailable: true }, l => l && ctx.state === 'running' && (ring(), new Promise(r => setTimeout(r, 3900)))); else ring();
    }
  };
  alarm.addEventListener('cancel', e => e.preventDefault()); // Esc nie wycisza, dopiero OK
  alarm.addEventListener('keydown', e => { if (e.key === 'Escape') e.preventDefault(); });
  alarm.querySelector('button').addEventListener('click', () => {
    const now = Date.now() + skew, ended = alarms().filter(b => b.until * 1000 <= now);
    ended.forEach(b => done.add(key(b))); bonus = bonus.filter(b => !done.has(key(b)));
    alarm.close(); document.title = title; lastRing = 0;
    ended.forEach(b => b.party ? partyApi('ok', { until: b.until }).then(showParty).catch(() => {}) : api(b.id, 'ok').then(r => place(b.id, r.html)).catch(() => {}));
  });
  document.addEventListener('submit', async e => {
    const f = e.target.closest('[data-uriel]'); if (!f) return;
    e.preventDefault();
    const ask = f.querySelector('[data-ask]'); if (ask && !confirm(ask.dataset.ask)) return;
    audio(); // kliknięcie pozwala stronie grać później
    const b = f.querySelector('button'); b.disabled = true;
    try { place(f.dataset.uriel, (await api(f.dataset.uriel, f.elements.a.value)).html); }
    catch (x) { if (x === 401) location.reload(); else { b.disabled = false; alert(typeof x === 'string' ? x : 'Nie udało się połączyć ze stroną. Spróbuj jeszcze raz.'); } }
  });
  document.addEventListener('click', e => { if (e.target.closest('[data-bell]')) { audio().resume().then(ring); } else if (alarms().length || bio.length) audio(); });
  document.addEventListener('dzwonek', () => { const c = audio(); c.state === 'running' ? ring() : c.resume().then(ring); });
  document.addEventListener('visibilitychange', () => { if (!document.hidden && document.body.dataset.bonus) Promise.all([api(), pollParty()]).then(watch).catch(() => {}); });
  if (alarms().length) audio(); showUnlock();

  // --- Party i Księga Lidera+ ---
  const party = document.getElementById('party'), full = party && 'full' in party.dataset ? '&pelne=1' : '';
  const partyUrl = 'index.php?s=party' + full, sorry = x => { if (x === 401) location.reload(); else alert(typeof x === 'string' ? x : 'Nie udało się połączyć ze stroną. Spróbuj jeszcze raz.'); };
  let quiet = false, find = 0, partySig = '', polled = Date.now(), partyN = 0;
  const partyApi = async (a, extra = {}) => {
    const n = ++partyN, head = { 'X-Metin': '1' };
    let r = await fetch(partyUrl, { headers: head, cache: 'no-store' }); if (!r.ok) throw r.status; r = await r.json();
    if (a) {
      const f = new FormData(); f.set('_t', r.token); f.set('a', a); for (const k in extra) f.set(k, extra[k]);
      const p = await fetch(partyUrl, { method: 'POST', headers: head, body: f }); if (!p.ok) throw p.status;
      r = await p.json();
    }
    r.old = n !== partyN && !a; // odpowiedź wyprzedzona przez nowsze kliknięcie
    if (r.error) { showParty(r); throw r.error; }
    return r;
  };
  const sig = h => h.replace(/(<time[^>]*>)[^<]*/g, '$1');
  // Podmienia pasek tylko wtedy, gdy coś się zmieniło, i nie gubi wpisywanej nazwy.
  const showParty = (r, keep = true) => {
    if (r.old) return; lead = r.alarm; polled = Date.now();
    if (!party || sig(r.html) === partySig) return showUnlock();
    const i = party.querySelector('#party-login'), was = i && { v: keep ? i.value : '', f: document.activeElement === i, o: !list().hidden };
    party.innerHTML = r.html; partySig = sig(r.html);
    const j = party.querySelector('#party-login'); if (j && was) { j.value = was.v; if (was.f) { quiet = !(was.o && keep); j.focus(); quiet = false; } }
    party.querySelectorAll('.slot img').forEach(x => { if (x.complete && !x.naturalWidth && x.currentSrc) lost(x); });
    tick(); showUnlock();
  };
  const pollParty = () => party ? partyApi().then(showParty) : Promise.resolve();
  const watchParty = () => {
    if (!party) return;
    const now = Date.now(), end = [...party.querySelectorAll('[data-until]')].some(t => t.dataset.until * 1000 <= now + skew);
    if (now - polled < (end ? 1500 : document.hidden ? 20000 : party.querySelector('.party-side .danger, .invite') ? 5000 : 10000)) return;
    polled = now; pollParty().catch(x => { if (x === 401) location.reload(); });
  };
  const act = async (a, extra, keep) => { try { showParty(await partyApi(a, extra), keep); return true; } catch (x) { sorry(x); return false; } };
  document.addEventListener('submit', async e => {
    const f = e.target.closest('[data-party]'); if (!f) return;
    e.preventDefault(); const ask = f.querySelector('[data-ask]'); if (ask && !confirm(ask.dataset.ask)) return;
    audio(); const { _t, a, ...rest } = Object.fromEntries(new FormData(f)), b = f.querySelector('button'); b.disabled = true;
    closeList(); await act(a, rest, a !== 'invite'); b.disabled = false;
  });
  // Podpowiedzi nazw kont
  let findT;
  const list = () => document.getElementById('party-list');
  const closeList = () => { find++; clearTimeout(findT); const l = list(); if (l) { l.hidden = true; l.replaceChildren(); const i = document.getElementById('party-login'); i.setAttribute('aria-expanded', 'false'); i.removeAttribute('aria-activedescendant'); } };
  const suggest = i => {
    clearTimeout(findT); const n = ++find;
    findT = setTimeout(async () => {
      let names; try { names = await (await fetch('index.php?s=party&szukaj=' + encodeURIComponent(i.value.trim()), { headers: { 'X-Metin': '1' } })).json(); } catch { return; }
      const l = list(); if (n !== find || !l || document.activeElement !== document.getElementById('party-login')) return;
      const typed = i.value.trim();
      l.replaceChildren(...(names.length ? names.map((t, k) => { const o = Object.assign(document.createElement('li'), { id: 'pl' + k, textContent: t }); o.setAttribute('role', 'option'); o.dataset.name = t; return o; })
        : [Object.assign(document.createElement('li'), { className: 'none', textContent: typed ? 'Nie ma gracza z taką nazwą.' : 'Nie ma jeszcze innych graczy.' })]));
      l.hidden = false; document.getElementById('party-login').setAttribute('aria-expanded', 'true');
    }, 120);
  };
  const choose = o => { const i = document.getElementById('party-login'); i.value = o.dataset.name; closeList(); i.form.requestSubmit(); };
  document.addEventListener('focusin', e => { if (e.target.id === 'party-login' && !quiet) suggest(e.target); });
  document.addEventListener('input', e => { if (e.target.id === 'party-login') suggest(e.target); });
  document.addEventListener('focusout', e => { if (e.target.id === 'party-login') closeList(); });
  document.addEventListener('mousedown', e => { if (e.target.closest('#party-list')) e.preventDefault(); });
  document.addEventListener('keydown', e => {
    if (e.target.id !== 'party-login') return; const l = list(), all = [...l.querySelectorAll('[data-name]')], k = all.findIndex(o => o.getAttribute('aria-selected') === 'true');
    if (e.key === 'Escape') closeList();
    else if (e.key === 'Enter' && k >= 0) { e.preventDefault(); choose(all[k]); }
    else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && all.length) {
      e.preventDefault(); const m = (k + (e.key === 'ArrowDown' ? 1 : k < 0 ? 0 : -1) + all.length) % all.length;
      all.forEach((o, n) => o.setAttribute('aria-selected', n === m)); e.target.setAttribute('aria-activedescendant', all[m].id); all[m].scrollIntoView({ block: 'nearest' });
    }
  });
  document.addEventListener('click', e => {
    const o = e.target.closest('#party-list [data-name]'); if (o) return choose(o);
    if (!e.target.closest('[data-partyset]')) return;
    const left = prompt('Ile czasu liderki zostało? Wpisz godziny:minuty, np. 1:45.'); if (left !== null && left.trim()) act('set', { left: left.trim() });
  });

  // Zegar w osobnym wątku: karta w tle zwalnia zwykłe liczniki nawet do jednego na minutę.
  const beat = () => { tick(); watch(); watchBio(); watchParty(); };
  try { new Worker('assets/zegar.js').onmessage = beat; } catch { setInterval(beat, 1000); }

  // Brakujący obrazek zastępuje pierwsza litera nazwy.
  const lost = img => { const i = document.createElement('i'); i.textContent = img.dataset.letter || '?'; img.replaceWith(i); };
  document.addEventListener('error', e => { if (e.target.matches && e.target.matches('.slot img')) lost(e.target); }, true);
  document.querySelectorAll('.slot img').forEach(i => { if (i.complete && !i.naturalWidth && i.currentSrc) lost(i); });

  // Okienko eventu
  const box = document.getElementById('okno'), body = box.querySelector('div');
  document.addEventListener('click', async e => {
    const a = e.target.closest('[data-event]');
    if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey && box.showModal) {
      e.preventDefault();
      try {
        const r = await fetch(a.href + '&okno=1');
        if (!r.ok || r.redirected) throw 0;
        body.innerHTML = await r.text(); if (!box.open) box.showModal(); box.scrollTop = 0;
      } catch { location.href = a.href; }
    }
    if (e.target.closest('[data-close]') || e.target === box) box.close();
  });

  document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });
  document.querySelectorAll('.copy').forEach(i => i.addEventListener('focus', () => i.select()));

  // Wyróżnianie w planie tygodnia
  const f = document.querySelector('.filters'), week = document.querySelector('.week');
  if (f) {
    f.hidden = false;
    f.addEventListener('click', e => {
      const b = e.target.closest('button'); if (!b) return;
      f.querySelectorAll('button').forEach(x => x.setAttribute('aria-pressed', x === b));
      week.classList.toggle('dim', !!b.dataset.focus);
      week.querySelectorAll('[data-f]').forEach(x => x.classList.toggle('hit', x.dataset.f === b.dataset.focus));
    });
  }
})();

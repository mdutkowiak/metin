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
  const alarm = document.getElementById('alarm'), unlock = document.getElementById('dzwiek');
  const done = new Set(); // potwierdzone w tej karcie, nawet gdy zapis na serwerze się nie uda
  const key = b => b.id + ':' + b.until;
  let ctx, lastRing = 0, lastCheck = 0, checking = false;
  const title = document.title;
  let bio = JSON.parse(document.body.dataset.bio || '[]'); const bioSeen = new Set(), born = Date.now() + skew;

  const audio = () => { ctx ||= new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state !== 'running') ctx.resume().then(showUnlock, () => {}); return ctx; };
  const showUnlock = () => { unlock.hidden = !bonus.length || !!(ctx && ctx.state === 'running'); };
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
    const now = Date.now(), ended = bonus.filter(b => b.until * 1000 <= now + skew);
    if (!ended.length) { if (alarm.open) { alarm.close(); document.title = title; } return; }
    // Bonus mógł zostać potwierdzony albo przedłużony na innym urządzeniu.
    if (!checking && now - lastCheck > 10000) { checking = true; lastCheck = now; api().catch(() => {}).finally(() => { checking = false; watch(); }); if (!alarm.open) return; }
    if (checking && !alarm.open) return;
    const names = ended.map(b => b.name).join(', ');
    if (alarm.dataset.names !== names || !alarm.open) {
      alarm.dataset.names = names;
      alarm.querySelector('ul').replaceChildren(...ended.map(b => Object.assign(document.createElement('li'), { textContent: b.name })));
    }
    if (!alarm.open) alarm.showModal();
    document.title = Math.floor(now / 1000) % 2 ? 'Uriel: koniec bonusu!' : title;
    if (now - lastRing >= 4000) {
      lastRing = now; audio();
      // Przy kilku otwartych kartach dzwoni tylko jedna.
      if (navigator.locks) navigator.locks.request('metin-dzwonek', { ifAvailable: true }, l => l && ctx.state === 'running' && (ring(), new Promise(r => setTimeout(r, 3900)))); else ring();
    }
  };
  alarm.addEventListener('cancel', e => e.preventDefault()); // Esc nie wycisza, dopiero OK
  alarm.addEventListener('keydown', e => { if (e.key === 'Escape') e.preventDefault(); });
  alarm.querySelector('button').addEventListener('click', () => {
    const now = Date.now() + skew, ended = bonus.filter(b => b.until * 1000 <= now);
    ended.forEach(b => done.add(key(b))); bonus = bonus.filter(b => !done.has(key(b)));
    alarm.close(); document.title = title; lastRing = 0;
    ended.forEach(b => api(b.id, 'ok').then(r => place(b.id, r.html)).catch(() => {}));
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
  document.addEventListener('click', e => { if (e.target.closest('[data-bell]')) { audio().resume().then(ring); } else if (bonus.length || bio.length) audio(); });
  document.addEventListener('dzwonek', () => { const c = audio(); c.state === 'running' ? ring() : c.resume().then(ring); });
  document.addEventListener('visibilitychange', () => { if (!document.hidden && document.body.dataset.bonus) api().then(watch).catch(() => {}); });
  if (bonus.length) audio(); showUnlock();

  // Zegar w osobnym wątku: karta w tle zwalnia zwykłe liczniki nawet do jednego na minutę.
  const beat = () => { tick(); watch(); watchBio(); };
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

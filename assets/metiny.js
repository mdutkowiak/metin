(() => {
  const root = document.getElementById('metiny'); if (!root) return;
  let st = JSON.parse(root.dataset.state), skew = st.now * 1000 - Date.now(), pick = null, seq = 0, busy = 0;
  const $ = (q, r = root) => r.querySelector(q), $$ = (q, r = root) => [...r.querySelectorAll(q)];
  const map = st.map, svg = $('#mapa'), box = $('#mokno'), info = $('#minfo');
  const now = () => Date.now() + skew, pad = n => String(n).padStart(2, '0');
  const url = 'index.php?s=metiny' + (map ? '&m=' + map : '');
  const store = { get: k => { try { return localStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch {} } };
  let infoT; const say = t => { info.textContent = t; info.hidden = false; clearTimeout(infoT); infoT = setTimeout(() => { info.hidden = true; }, 6000); };

  // --- stan wspólny dla wszystkich graczy ---
  const take = (r, n) => { if (n !== undefined && n < seq) return; st = { ...r, map }; skew = r.now * 1000 - Date.now(); draw(); };
  const call = async data => {
    const n = ++seq, o = { headers: { 'X-Metin': '1' }, cache: 'no-store' };
    if (data) { const f = new FormData(); f.set('_t', st.token); for (const k in data) f.set(k, data[k]); o.method = 'POST'; o.body = f; }
    const r = await fetch(url, o);
    if (r.status === 401) { location.reload(); throw 0; }
    if (!r.ok || !(r.headers.get('content-type') || '').includes('json')) throw 0;
    const j = await r.json(); take(j, n); return j;
  };
  const send = async data => {
    busy++;
    try {
      let j; try { j = await call(data); } catch { await call(); j = await call(data); } // sesja mogła się odnowić: pobierz świeży kod i powtórz
      if (j.error) say(j.error); return !j.error;
    } catch { say('Nie udało się połączyć ze stroną. Spróbuj jeszcze raz.'); return false; } finally { busy--; }
  };
  const poll = () => { if (!document.hidden && !busy) call().catch(() => {}); };
  setInterval(poll, 5000); document.addEventListener('visibilitychange', poll);

  // --- liczniki kanałów ---
  const timer = (m, c) => st.timers.find(t => t.m === m && t.c === Number(c));
  const rung = new Set(); const t0 = now();
  const draw = () => { tick(); if (svg) marks(); };
  // Licznik działa w kółko: koniec trwającej rundy i moment ostatniego spadnięcia (null w pierwszej rundzie).
  const round = (t, n) => { const u = t.until * 1000, l = t.len * 1000; if (n < u) return { end: u, last: null }; const k = Math.floor((n - u) / l); return { end: u + (k + 1) * l, last: u + k * l }; };
  const tick = () => {
    const n = now();
    $$('.ch').forEach(b => {
      const t = timer(b.dataset.map, b.dataset.ch), r = t && round(t, n), left = t ? Math.ceil((r.end - n) / 1000) : 0;
      const fell = !!t && r.last !== null && n - r.last < 30000;
      b.classList.toggle('run', !!t); b.classList.toggle('soon', !!t && !fell && left <= 60); b.classList.toggle('fell', fell);
      const txt = t ? pad(Math.floor(left / 60)) + ':' + pad(left % 60) : 'Start', s = b.lastElementChild; if (s.textContent !== txt) s.textContent = txt;
      b.title = t ? 'Kliknij, gdy spadną metiny: licznik ruszy od początku' : 'Włącz odliczanie'; b.nextElementSibling.hidden = !t;
    });
    if (map) st.timers.forEach(t => {
      const { last } = round(t, n), k = t.m + t.c + last;
      if (t.m === map && last !== null && last > t0 && n - last < 10000 && !rung.has(k)) { rung.add(k); if ($('#mdzwon').checked) document.dispatchEvent(new Event('dzwonek')); }
    });
    if (box.open && box.dataset.ch) { const t = timer(box.dataset.map, box.dataset.ch); if (!t) box.close(); else $('p', box).textContent = about(t, n); }
  };
  const about = (t, n) => {
    const r = round(t, n), left = Math.ceil((r.end - n) / 1000), k = r.last === null ? 0 : Math.round((r.last - t.until * 1000) / (t.len * 1000)) + 1, d = new Date(t.started * 1000);
    return 'Do następnych: ' + pad(Math.floor(left / 60)) + ':' + pad(left % 60) + '. Ostatnie kliknięcie: ' + t.by + ', ' + pad(d.getDate()) + '.' + pad(d.getMonth() + 1) + ' o ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + '. Pełnych rund od tamtej pory: ' + k + '.';
  };
  try { new Worker('assets/zegar.js').onmessage = tick; } catch { setInterval(tick, 1000); }

  const open = (title, text, btns, ch) => {
    delete box.dataset.ch; if (ch) { box.dataset.ch = ch.ch; box.dataset.map = ch.map; }
    $('h2', box).textContent = title; $('p', box).textContent = text;
    $('.actions', box).replaceChildren(...btns.map(([t, fn, cls]) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'btn ' + (cls || 'btn-2'); b.textContent = t; b.onclick = fn; return b; }));
    if (!box.open) box.showModal();
  };
  box.addEventListener('click', e => { if (e.target === box || e.target.closest('[data-mclose]')) box.close(); });
  const undo = $('#mcofnij'); let undoT;
  root.addEventListener('click', async e => {
    const b = e.target.closest('.ch'), more = e.target.closest('.chm'); if (!b && !more) return;
    const { map: m, ch } = (b || more.previousElementSibling).dataset, name = (map ? '' : (b || more).closest('article').querySelector('h2').textContent + ', ') + 'CH' + ch;
    if (b) {
      const ran = !!timer(m, ch); undo.hidden = true;
      if (await send({ a: 'start', map: m, ch }) && ran) {
        undo.firstElementChild.textContent = name + ' liczy od początku.'; undo.hidden = false; clearTimeout(undoT); undoT = setTimeout(() => { undo.hidden = true; }, 10000);
        undo.querySelector('button').onclick = () => { undo.hidden = true; send({ a: 'undo', map: m, ch }); };
      }
      return;
    }
    const t = timer(m, ch); if (!t) return;
    open(name, about(t, now()), [['Minuta mniej', () => send({ a: 'minus', map: m, ch })], ['Minuta więcej', () => send({ a: 'plus', map: m, ch })], ['Zatrzymaj licznik', () => { box.close(); send({ a: 'stop', map: m, ch }); }]], { map: m, ch });
  });

  if (svg) {
    const H = Number(svg.dataset.h), NS = 'http://www.w3.org/2000/svg', wrap = $('.mwrap'), hint = $('#mhint'), hint0 = hint.textContent;
    const stone = s => $(`.mstone[data-stone="${s}"]`), shown = s => $(`[data-show="${s}"]`).checked;
    var marks = () => {
      const g = $('#znaczniki'), sig = JSON.stringify(st.marks.map(m => [m.id, m.del])) + $$('[data-show]').map(i => +i.checked);
      if (g.dataset.sig === sig) return; g.dataset.sig = sig;
      g.replaceChildren(...st.marks.filter(m => stone(m.s) && shown(m.s)).map(m => {
        const b = stone(m.s), e = document.createElementNS(NS, 'g');
        e.setAttribute('class', 'mark'); e.setAttribute('transform', `translate(${m.x} ${m.y * H / 1000})`); e.setAttribute('tabindex', '0'); e.setAttribute('role', 'button');
        e.setAttribute('aria-label', `${b.dataset.name}, ${b.dataset.level} poziom, dodał(a) ${m.by}`); e.style.setProperty('--k', getComputedStyle(b.parentElement).getPropertyValue('--k')); e.dataset.id = m.id;
        const c = document.createElementNS(NS, 'circle'), t = document.createElementNS(NS, 'text'); c.setAttribute('r', 1); t.textContent = b.dataset.level; e.append(c, t); return e;
      }));
    };
    const choose = s => {
      pick = s; svg.classList.toggle('picking', !!s);
      $$('.mstone').forEach(b => b.setAttribute('aria-pressed', b.dataset.stone === s));
      hint.textContent = s ? 'Klikaj miejsca, w których spada ' + stone(s).dataset.name + '. Kliknij kamień jeszcze raz, żeby skończyć.' : hint0;
    };
    const details = id => {
      const m = st.marks.find(x => x.id === Number(id)); if (!m) return; const b = stone(m.s);
      open(b.dataset.name, b.dataset.level + ' poziom. Zaznaczył(a): ' + m.by + '.', m.del ? [['Usuń znacznik', () => { box.close(); send({ a: 'unmark', id: m.id }); }]] : []);
    };
    root.addEventListener('click', e => {
      const b = e.target.closest('.mstone'); if (b) { choose(pick === b.dataset.stone ? null : b.dataset.stone); if (pick) { const i = $(`[data-show="${pick}"]`); if (!i.checked) { i.checked = true; show(); } } }
      const z = e.target.closest('[data-zoom]'); if (z) zoom(Number(z.dataset.zoom));
    });
    svg.addEventListener('click', e => {
      const k = e.target.closest('.mark'); if (k) { details(k.dataset.id); return; }
      if (!pick) return;
      const r = svg.getBoundingClientRect(), x = Math.round((e.clientX - r.left) / r.width * 1000), y = Math.round((e.clientY - r.top) / r.height * 1000);
      if (x >= 0 && x <= 1000 && y >= 0 && y <= 1000) send({ a: 'mark', map, stone: pick, x, y });
    });
    svg.addEventListener('keydown', e => { const k = e.target.closest('.mark'); if (k && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); details(k.dataset.id); } });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !box.open) choose(null); });
    const show = () => { $$('#obszary polygon').forEach(p => { p.style.display = $('#mobszary').checked && shown(p.dataset.s) ? '' : 'none'; }); marks(); };
    root.addEventListener('change', e => { if (e.target.matches('[data-show],#mobszary')) show(); });
    // Powiększenie zostawia środek widoku w tym samym miejscu; znaczniki mają stały rozmiar na ekranie.
    let level = 0; const steps = [1, 1.6, 2.4];
    const size = () => svg.style.setProperty('--px', 1000 / (svg.getBoundingClientRect().width || 600));
    const zoom = d => {
      const cx = (wrap.scrollLeft + wrap.clientWidth / 2) / wrap.scrollWidth, cy = (wrap.scrollTop + wrap.clientHeight / 2) / wrap.scrollHeight;
      level = Math.min(2, Math.max(0, level + d)); wrap.style.setProperty('--z', steps[level]); size();
      wrap.scrollLeft = cx * wrap.scrollWidth - wrap.clientWidth / 2; wrap.scrollTop = cy * wrap.scrollHeight - wrap.clientHeight / 2;
      $('[data-zoom="-1"]').disabled = level === 0; $('[data-zoom="1"]').disabled = level === 2;
    };
    zoom(0); addEventListener('resize', size);
    $('[data-go]').addEventListener('change', e => e.target.form.submit());
    const bell = $('#mdzwon'); bell.checked = store.get('metin-dzwonek') === '1';
    bell.addEventListener('change', () => { store.set('metin-dzwonek', bell.checked ? '1' : '0'); if (bell.checked) document.dispatchEvent(new Event('dzwonek')); });
  }
  draw();
})();

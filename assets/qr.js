// Rysuje kod QR w przeglądarce. Klucz nigdzie nie jest wysyłany.
(() => {
  const box = document.getElementById('qr'); if (!box || !window.qrcode) return;
  const q = qrcode(0, 'M'); q.addData(box.dataset.qr); q.make();
  const n = q.getModuleCount(), s = 5, c = document.createElement('canvas'); c.width = c.height = (n + 8) * s;
  const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.fillStyle = '#000';
  for (let r = 0; r < n; r++) for (let k = 0; k < n; k++) if (q.isDark(r, k)) x.fillRect((k + 4) * s, (r + 4) * s, s, s);
  c.setAttribute('role', 'img'); c.setAttribute('aria-label', 'Kod QR do aplikacji z kodami'); box.append(c);
})();

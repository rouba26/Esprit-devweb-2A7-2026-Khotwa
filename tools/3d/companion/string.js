// The thirty lights: each bulb hangs from its cap. The cursor pushes it, and it pulls a little on its neighbours.
export function swing() {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let B = [], home = null, raf = 0, last = 0, px = null, py = 0, pt = 0;
  const read = () => {   // the list is replaced after each save, so it is read again when it changes
    const box = document.querySelector('.lc-strings'); if (box === home && B.length) return; home = box; B = [];
    if (box) [...box.querySelectorAll('.lc-string')].forEach((s, r) => [...s.children].forEach((li, k) => B.push({ el: li.querySelector('i'), r, k, a: 0, v: 0, f: .92 + ((r * 10 + k) * 7 % 10) / 60 })));
  };
  const step = now => {
    const dt = Math.min((now - last) / 1000 || .016, .033); last = now; let busy = false; const A = B.map(b => b.a);
    B.forEach((b, i) => {
      const l = i && B[i - 1].r === b.r ? A[i - 1] : 0, n = B[i + 1] && B[i + 1].r === b.r ? A[i + 1] : 0;
      b.v += (-62 * b.f * Math.sin(b.a) + (l + n) * 5 - b.v * 1.55) * dt; b.a += b.v * dt; if (Math.abs(b.a) > 1.05) { b.a = Math.sign(b.a) * 1.05; b.v *= -.3; }
      if (Math.abs(b.a) > .004 || Math.abs(b.v) > .02) { busy = true; b.el.style.transform = `rotate(${b.a.toFixed(4)}rad)`; } else if (b.a) { b.a = b.v = 0; b.el.style.transform = ''; }
    });
    raf = busy ? requestAnimationFrame(step) : 0;
  };
  addEventListener('pointermove', e => {
    const box = document.querySelector('.lc-strings'); if (!box) return; const R = box.getBoundingClientRect();
    if (e.clientY < R.top - 30 || e.clientY > R.bottom + 10) { px = null; return; } read();
    const t = performance.now(), x0 = px === null ? e.clientX : px, y0 = px === null ? e.clientY : py, dt = Math.max(t - pt, 8) / 1000, speed = (e.clientX - x0) / dt; px = e.clientX; py = e.clientY; pt = t; if (Math.abs(e.clientX - x0) < .5 && Math.abs(e.clientY - y0) < .5) return;
    for (const b of B) {   // every bulb between the last point and this one is touched, even when the cursor goes fast
      const q = b.el.parentNode.getBoundingClientRect(), cx = q.left + 13, cy = q.top + 22, k = Math.min(1, Math.max(0, x0 === px ? 1 : (cx - x0) / (px - x0))), dx = x0 + (px - x0) * k - cx, dy = y0 + (py - y0) * k - cy;
      if (dx * dx + dy * dy > 26 * 26) continue; const dir = Math.abs(speed) > 20 ? Math.sign(speed) : -Math.sign(dx) || 1, push = Math.min(7.5, 1.6 + Math.abs(speed) / 170); if (b.v * -dir < push) b.v += -dir * push * .55;
    }
    if (!raf) { last = performance.now(); raf = requestAnimationFrame(step); }
  }, { passive: true });
}

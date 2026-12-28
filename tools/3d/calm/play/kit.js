// Small helpers shared by the five activities.
export const TAU = Math.PI * 2, clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v)), mix = (a, b, t) => a + (b - a) * t, ease = t => 1 - Math.pow(1 - t, 3), rand = (a, b) => a + Math.random() * (b - a), any = a => a[Math.floor(Math.random() * a.length)];
export const canvas = (w, h) => { const c = document.createElement('canvas'); c.width = Math.max(1, Math.round(w)); c.height = Math.max(1, Math.round(h)); return c; };
export const el = (tag, o = {}, ...kids) => { const e = document.createElement(tag); for (const [k, v] of Object.entries(o)) { if (v == null || v === false) continue; if (k === 'text') e.textContent = v; else if (k === 'html') e.innerHTML = v; else if (k === 'on') for (const [n, f] of Object.entries(v)) e.addEventListener(n, f); else e.setAttribute(k, v === true ? '' : v); } e.append(...kids.filter(Boolean)); return e; };
/** A row of tools where one is chosen. items: [key, label, picture] */
export function choice(name, items, now, f, cls = '') {
  const box = el('div', { class: 'ep-row ' + cls, role: 'group', 'aria-label': name });
  const set = k => box.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b.dataset.k === String(k)));
  for (const [k, label, pic, style] of items) box.append(el('button', { type: 'button', class: 'ep-tool', 'data-k': k, 'aria-label': pic ? label : null, title: pic ? label : null, style, html: pic || null, text: pic ? null : label, on: { click: () => { set(k); f(k); } } }));
  set(now); box.pick = k => { set(k); }; return box;
}
export const button = (label, f, cls = '') => el('button', { type: 'button', class: 'ep-btn ' + cls, text: label, on: { click: f } });
/** Pointer in canvas points, with every step the browser grouped together */
export function hand(cv, { down, move, up }) {
  const at = e => { const r = cv.getBoundingClientRect(); return [(e.clientX - r.left) * (cv.clientWidth / r.width), (e.clientY - r.top) * (cv.clientHeight / r.height)]; };
  cv.addEventListener('pointerdown', e => { if (e.button) return; try { cv.setPointerCapture(e.pointerId); } catch { /* already gone */ } const [x, y] = at(e); down?.(x, y, e.pointerId, e); });
  cv.addEventListener('pointermove', e => { const l = e.getCoalescedEvents?.() || []; for (const q of l.length ? l : [e]) { const [x, y] = at(q); move?.(x, y, e.pointerId, e); } });
  for (const n of ['pointerup', 'pointercancel']) cv.addEventListener(n, e => { const [x, y] = at(e); up?.(x, y, e.pointerId, e); });
}
/** A loop that stops with the activity and sleeps with the tab */
export function loop(f) { let id = 0, last = 0, on = true; const go = n => { if (!on) return; const dt = Math.min(.05, last ? (n - last) / 1000 : .016); last = n; f(dt, n / 1000); id = requestAnimationFrame(go); }; id = requestAnimationFrame(go); return () => { on = false; cancelAnimationFrame(id); }; }
export const fit = (cv, w, h, max = 2) => { const d = Math.min(window.devicePixelRatio || 1, max); cv.width = Math.round(w * d); cv.height = Math.round(h * d); cv.style.width = w + 'px'; cv.style.height = h + 'px'; return d; };

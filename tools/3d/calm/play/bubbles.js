// Bubble escape: pop them one by one, sweep through many, or hold the finger still to blow a new one. Each one that bursts lights a small lamp.
import { TAU, clamp, mix, rand, any, canvas, hand, loop, fit } from './kit.js';
// a soap bubble painted once, pixel by pixel: thin colours at the edge, a window of light, and its reflection
function film(shift, N = 256) {
  const c = canvas(N, N), g = c.getContext('2d'), im = g.createImageData(N, N), d = im.data, H = N / 2;
  for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
    const u = (x + .5 - H) / (H - 2), v = (y + .5 - H) / (H - 2), r = Math.hypot(u, v), i = (y * N + x) * 4; if (r > 1) continue;
    const z = Math.sqrt(1 - r * r), f = 1 - z, sw = Math.sin(u * 3.1 + shift * 5) * .35 + Math.sin(v * 4.3 + u * 1.7 + shift * 3) * .3, p = f * 1.9 + v * .42 + sw * .35 + shift, col = k => .56 + .44 * Math.cos(TAU * (p + k));
    let R = col(0), G = col(.32), B = col(.62), a = Math.pow(f, 1.75) * .95 + .045 + .07 * (sw + .5) * f; const edge = clamp((1 - r) * (H - 2) / 1.6);
    const wx = (u + .4) / .19, wy = (v + .46) / .25, win = Math.exp(-Math.pow(wx * wx + wy * wy, 2.2)), low = Math.exp(-Math.pow(((u - .36) / .2) ** 2 + ((v - .56) / .1) ** 2, 1.4)) * .5, sh = clamp(win + low); R = mix(R, 1, sh); G = mix(G, .98, sh); B = mix(B, .93, sh); a = Math.max(a, sh * .9);
    d[i] = 255 * clamp(R * 1.12); d[i + 1] = 255 * clamp(G * 1.05); d[i + 2] = 255 * clamp(B * 1.1); d[i + 3] = 255 * a * edge;
  }
  g.putImageData(im, 0, 0); return c;
}
const spot = (r, stops) => { const c = canvas(r * 2, r * 2), g = c.getContext('2d'), q = g.createRadialGradient(r, r, 0, r, r, r); stops.forEach(([a, b]) => q.addColorStop(a, b)); g.fillStyle = q; g.fillRect(0, 0, r * 2, r * 2); return c; };
export function bubbles({ stage, cv, noise, reduce, low, words, tell }) {
  const g = cv.getContext('2d'), films = [0, .21, .43, .64, .83].map(s => film(s, low ? 192 : 256)), warm = spot(64, [[0, 'rgba(255,236,190,1)'], [.18, 'rgba(255,190,96,.75)'], [1, 'rgba(255,150,50,0)']]);
  let W = 0, H = 0, D = 1, bg = null, B = [], drops = [], rings = [], sparks = [], lamps = [], next = 0, blow = null, down = false, last = null, air = [0, 0], first = 0, party = 0;
  const wire = u => { const n = 3, k = u * n % 1, y0 = 58 + Math.sin(u * 5) * 6; return [u * (W + 40) - 20, y0 + Math.sin(k * Math.PI) * clamp(W * .045, 20, 46)]; };
  function size() {
    W = stage.clientWidth; H = stage.clientHeight; D = fit(cv, W, H, low ? 1.25 : 1.75); bg = canvas(W, H); const b = bg.getContext('2d'), k = b.createLinearGradient(0, 0, 0, H); [[0, '#0B1838'], [.42, '#173A66'], [.72, '#5A4E77'], [.9, '#C06F4F'], [1, '#EE9A4C']].forEach(([a, c]) => k.addColorStop(a, c)); b.fillStyle = k; b.fillRect(0, 0, W, H);
    // the roofs of a white town in the evening, far below
    const roofs = (y, c, win, sd) => { let x = -20, s = sd; const rn = () => (s = s * 16807 % 2147483647) / 2147483647; while (x < W + 20) { const w = 44 + rn() * 74, h = 18 + rn() * 62, t = rn(); b.fillStyle = c; b.fillRect(x, y - h, w + 1, H); if (t < .24) { b.beginPath(); b.arc(x + w / 2, y - h, w * .3, Math.PI, 0); b.fill(); b.fillRect(x + w / 2 - 1, y - h - w * .3 - 9, 2, 10); } else if (t < .34) { b.fillRect(x + w * .3, y - h - 62, w * .3, 64); b.fillRect(x + w * .3 - 3, y - h - 48, w * .3 + 6, 4); b.beginPath(); b.moveTo(x + w * .34, y - h - 62); b.lineTo(x + w * .45, y - h - 80); b.lineTo(x + w * .56, y - h - 62); b.fill(); } b.fillStyle = win; for (let i = 0; i < 2; i++) if (rn() < .5) b.fillRect(x + 8 + rn() * (w - 20), y - h + 12 + rn() * 12, 5, 8); x += w; } };
    roofs(H - 46, 'rgba(58,50,92,.85)', 'rgba(255,200,120,.7)', 77); roofs(H - 8, '#1D2348', 'rgba(255,190,96,.95)', 1234);
    lamps = [...Array(clamp(Math.round(W / 46), 9, 30))].map((_, i, a) => ({ u: (i + .5) / a.length, on: lamps[i]?.on || 0, goal: lamps[i]?.goal || 0, hue: i % 4 }));
  }
  const make = (r, x = rand(r, W - r), y = H + r + rand(0, H * .5)) => ({ r, x, y, vx: rand(-8, 8), vy: -rand(20, 46) * (1.25 - r / 160), f: any(films), a: rand(0, TAU), w: rand(.6, 1.5), s: 1, wob: 0, spin: rand(-.3, .3), age: 0 });
  const big = () => { const q = Math.random(), m = Math.min(W, 900) / 900; return q < .16 ? rand(82, 104) * mix(.74, 1, m) : q < .6 ? rand(44, 66) * mix(.8, 1, m) : rand(22, 36); };
  function pop(b, soft) {
    const i = B.indexOf(b); if (i < 0) return; B.splice(i, 1); first++; noise?.pop(b.r * b.s, soft); const n = reduce ? 0 : Math.round(clamp(b.r * .42, 9, 34));
    for (let k = 0; k < n; k++) { const a = k / n * TAU + rand(-.1, .1), v = rand(60, 210) * (b.r / 60 + .4); drops.push({ x: b.x + Math.cos(a) * b.r, y: b.y + Math.sin(a) * b.r, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 30, r: rand(1, 3.1), l: 1, h: rand(0, 360) }); }
    rings.push({ x: b.x, y: b.y, r: b.r, l: 1, f: b.f }); const L = lamps.findIndex(l => !l.goal); if (L >= 0) { lamps[L].goal = 1; const [x, y] = wire(lamps[L].u); sparks.push({ x0: b.x, y0: b.y, x1: x, y1: y + 14, t: 0, lamp: lamps[L], c: rand(-120, 120) }); if (L === lamps.length - 1) { party = 6; } }
    if (b.r > 70 && !soft) for (let k = 0; k < 4; k++) { const a = rand(0, TAU), s = make(rand(18, 34), b.x + Math.cos(a) * b.r * .5, b.y + Math.sin(a) * b.r * .5); s.vx = Math.cos(a) * 90; s.vy = Math.sin(a) * 90 - 20; s.s = .2; B.push(s); }
    if (first === 4) tell(words.blow);
  }
  const hit = (x, y, pad = 6) => { for (let i = B.length - 1; i >= 0; i--) if (Math.hypot(B[i].x - x, B[i].y - y) < B[i].r + pad) return B[i]; };
  hand(cv, {
    down(x, y) { down = true; last = [x, y]; const b = hit(x, y, 10); if (b) pop(b); else { blow = make(8, x, y); blow.held = true; blow.s = 1; B.push(blow); } },
    move(x, y) { if (last) { const dx = x - last[0], dy = y - last[1]; air = [clamp(air[0] + dx * .9, -160, 160), clamp(air[1] + dy * .9, -160, 160)]; for (const b of B) { const d = Math.hypot(b.x - x, b.y - y); if (!b.held && d < b.r + 90) { const k = (1 - d / (b.r + 90)) * 1.6; b.vx += dx * k; b.vy += dy * k; b.wob = Math.min(1, b.wob + k * .1); } } }
      if (down) { if (blow && Math.hypot(blow.x - x, blow.y - y) > 16 && blow.r < 20) { B.splice(B.indexOf(blow), 1); blow = null; } if (!blow) { let b; while ((b = hit(x, y, 2))) pop(b, true); } else { blow.x = mix(blow.x, x, .4); blow.y = mix(blow.y, y, .4); } } last = [x, y]; },
    up() { down = false; if (blow) { if (blow.r < 15) B.splice(B.indexOf(blow), 1); else { blow.held = false; blow.vy = -26; blow.wob = 1; } blow = null; } },
  });
  cv.tabIndex = 0; cv.addEventListener('keydown', e => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); const b = B.filter(b => b.y < H && b.y > 0).sort((a, c) => c.r - a.r)[0]; if (b) pop(b); } });
  function draw(dt, t) {
    g.setTransform(D, 0, 0, D, 0, 0); g.drawImage(bg, 0, 0, W, H); air = air.map(v => v * Math.pow(.2, dt)); party = Math.max(0, party - dt);
    if (!party && lamps.length && lamps.every(l => l.goal && l.on > .9)) { lamps.forEach(l => { l.goal = 0; }); }
    // the string of lamps
    g.strokeStyle = 'rgba(10,16,38,.9)'; g.lineWidth = 2; g.beginPath(); for (let i = 0; i <= 90; i++) { const [x, y] = wire(i / 90); g[i ? 'lineTo' : 'moveTo'](x, y); } g.stroke();
    for (const [i, l] of lamps.entries()) { const [x, y] = wire(l.u), wait = sparks.some(s => s.lamp === l); l.on = mix(l.on, l.goal && !wait ? 1 : 0, 1 - Math.exp(-dt * (l.goal ? 6 : 1.4))); const tw = party && !reduce ? .75 + .35 * Math.sin(t * 7 + i * 1.3) : 1; g.fillStyle = '#141C3D'; g.fillRect(x - 3, y, 6, 6); if (l.on > .02) { g.globalAlpha = l.on * tw * .85; const r = 34; g.globalCompositeOperation = 'lighter'; g.drawImage(warm, x - r, y + 14 - r, r * 2, r * 2); g.globalCompositeOperation = 'source-over'; g.globalAlpha = 1; } g.beginPath(); g.ellipse(x, y + 14, 7, 9, 0, 0, TAU); const on = l.on * tw; g.fillStyle = `rgb(${mix(52, 255, on)},${mix(62, [226, 214, 236, 206][l.hue], on)},${mix(104, [170, 130, 200, 140][l.hue], on)})`; g.fill(); }
    // the air brings new ones, never too many
    next -= dt; const free = B.filter(b => !b.held).length, room = clamp(Math.round(W * H / 42000), 9, low ? 17 : 24); if (next < 0 && free < room) { B.push(make(big())); next = free < room * .5 ? .16 : rand(.4, 1.1); }
    if (blow) { blow.r = Math.min(120, blow.r + dt * (blow.r < 20 ? 34 : 46)); blow.wob = .5; }
    for (let i = B.length - 1; i >= 0; i--) { const b = B[i]; b.age += dt; b.s = mix(b.s, 1, 1 - Math.exp(-dt * 7)); b.wob *= Math.pow(.25, dt); if (!b.held) { const up = -(24 + 1500 / (b.r + 18)); b.vx = mix(b.vx, Math.sin(t * b.w * .6 + b.a) * 14 + air[0] * .5, 1 - Math.exp(-dt * 1.3)); b.vy = mix(b.vy, up + air[1] * .5, 1 - Math.exp(-dt * 1.3)); b.x += b.vx * dt * (reduce ? .5 : 1); b.y += b.vy * dt * (reduce ? .5 : 1); if (b.x < b.r) b.vx += 60 * dt * 4; if (b.x > W - b.r) b.vx -= 60 * dt * 4; if (b.y < -b.r * 1.3) { B.splice(i, 1); continue; } }
      const q = Math.sin(t * 7 + b.a) * .05 * (b.wob + .22), r = b.r * b.s; g.save(); g.translate(b.x, b.y); g.rotate(Math.sin(t * .3 + b.a) * .22); g.scale(1 + q, 1 - q); g.drawImage(b.f, -r, -r, r * 2, r * 2); g.restore(); }
    for (let i = rings.length - 1; i >= 0; i--) { const o = rings[i]; o.l -= dt * 4.2; if (o.l <= 0) { rings.splice(i, 1); continue; } const r = o.r * (1 + (1 - o.l) * .32); g.globalAlpha = o.l * .8; g.drawImage(o.f, o.x - r, o.y - r, r * 2, r * 2); g.globalAlpha = 1; }
    for (let i = drops.length - 1; i >= 0; i--) { const o = drops[i]; o.l -= dt * 1.7; if (o.l <= 0) { drops.splice(i, 1); continue; } o.vx *= Math.pow(.08, dt); o.vy = o.vy * Math.pow(.12, dt) + 320 * dt; o.x += o.vx * dt; o.y += o.vy * dt; g.fillStyle = `hsla(${o.h},85%,82%,${o.l})`; g.beginPath(); g.arc(o.x, o.y, o.r * (.5 + o.l * .5), 0, TAU); g.fill(); }
    for (let i = sparks.length - 1; i >= 0; i--) { const o = sparks[i]; o.t += dt * (reduce ? 9 : .95); const k = clamp(o.t), e = k * k * (3 - 2 * k), x = mix(o.x0, o.x1, e) + Math.sin(e * Math.PI) * o.c, y = mix(o.y0, o.y1, e); g.globalCompositeOperation = 'lighter'; const r = 15 + 9 * Math.sin(k * Math.PI); g.drawImage(warm, x - r, y - r, r * 2, r * 2); g.globalCompositeOperation = 'source-over'; if (k >= 1) sparks.splice(i, 1); }
  }
  size(); for (let i = 0; i < 9; i++) { const r = big(); B.push(make(r, rand(r, W - r), rand(H * .25, H))); } const off = loop(draw); return { size, stop: off, tools: [], get n() { return first; }, list: B, get all() { return B; } };
}

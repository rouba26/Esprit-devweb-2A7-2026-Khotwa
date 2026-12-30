// The "alcohol" circle: somebody listens. A big bubble waits, makes room, and a small one speaks. The page moves the pieces (place-support.css).
// Run: node test/still.mjs bu- bubbles, then python test/bubbles.py
import * as T from 'three';
import { M, add, shoot, flat, on, plaster } from './room.js';
import { smin, cap, mesh, noise } from './clay.js';

const clay = c => M(c, { roughness: .62, bumpMap: plaster, bumpScale: 1.3 }), uv = p => [p[0] * .8, p[1] * .8];
// a soft slab with a pointed tail: half width, half height, corner, tail from, tail to, tail width
const bubble = (w, h, r, a, b, k) => p => {
  const x = Math.max(Math.abs(p[0]) - w + r, 0) / r, y = Math.max(Math.abs(p[1]) - h + r, 0) / r, d = Math.max(Math.pow(x ** 2.3 + y ** 2.3, 1 / 2.3) * r - r, Math.abs(p[0]) - w, Math.abs(p[1]) - h), puff = Math.max(0, 1 - (p[0] / w) ** 2) * Math.max(0, 1 - (p[1] / h) ** 2);
  const e = .2 * h / .75, z = Math.abs(p[2]) - (.25 + .2 * puff) * h / .75 + e, u = d + e;
  const body = Math.hypot(Math.max(u, 0), Math.max(z, 0)) + Math.min(Math.max(u, z), 0) - e;
  return smin(body, cap([p[0], p[1], p[2] * 1.2], a, b, k, .06), .2) * .8 + (noise(p[0] * 3.1 + 5, p[1] * 3.1, p[2] * 3) - .5) * .022;
};
const one = (...m) => { const s = new T.Scene(); for (const [g, c] of m) add(s, g, c); return s; };
const L = { sun: { color: '#FFE9C8', from: [-.6, 1.1, 1.0], power: 2.1, size: .6 }, sky: { color: '#E6ECEE', power: 1.5, front: 1 }, fill: ['#F4F3EE', '#F0CDB0', 1.15], mid: new T.Vector3(0, 0, 0), span: 2, n: 120, expo: 1.04 };
const EYE = [-1.1, 1.0, 8], PX = 420, pic = (n, s, x, y0, y1) => shoot(n, s, flat(-x, x, y0, y1, EYE), Math.round(2 * x * PX), Math.round((y1 - y0) * PX), L);

window.stage = async () => {
  if (on('bu-big')) await pic('bu-big', one([mesh(bubble(1.3, .76, .72, [-.66, -.42, 0], [-.98, -1.02, 0], .3), [-1.5, -1.25, -.6], [1.5, .9, .6], .018, uv), clay('#0B7F80')]), 1.5, -1.25, .9);
  if (on('bu-dot')) await pic('bu-dot', one([new T.SphereGeometry(.108, 48, 32).scale(1, 1, .62), clay('#FBEFD9')]), .16, -.16, .16);
  if (on('bu-small')) { const f = bubble(.62, .43, .41, [.26, -.22, 0], [.46, -.64, 0], .18), line = (y, x) => { const g = new T.CapsuleGeometry(.05, x, 8, 24).rotateZ(Math.PI / 2).scale(1, 1, .7); g.translate(-.32 + x / 2, y, .262); return [g, clay('#FFF4DF')]; }; await pic('bu-small', one([mesh(f, [-.75, -.82, -.4], [.75, .52, .4], .011, uv), clay('#F2871B')], line(.09, .62), line(-.09, .36)), .75, -.82, .52); }
};

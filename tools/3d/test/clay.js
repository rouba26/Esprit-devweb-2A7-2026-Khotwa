// Soft bodies for comfort.js (family circle) and stairs.js (alcohol circle): distance fields turned into meshes, and their cloth
import * as T from 'three';
import { M, tex } from './room.js';

// ---- small vector and distance helpers ----
const V = (a, b, k) => [a[0] + (b[0] - a[0]) * k, a[1] + (b[1] - a[1]) * k, a[2] + (b[2] - a[2]) * k], sum = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]], len = a => Math.hypot(...a), sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]], mul = (a, k) => a.map(v => v * k);
const smin = (a, b, k) => { const h = Math.max(k - Math.abs(a - b), 0) / k; return Math.min(a, b) - h * h * k * .25; }, smax = (a, b, k) => -smin(-a, -b, k), clamp = (v, a = 0, b = 1) => v < a ? a : v > b ? b : v, ss = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };
const cap = (p, a, b, r0, r1, o) => { const x = b[0] - a[0], y = b[1] - a[1], z = b[2] - a[2], X = p[0] - a[0], Y = p[1] - a[1], Z = p[2] - a[2], t = clamp((X * x + Y * y + Z * z) / (x * x + y * y + z * z)); if (o) o.t = t; return Math.hypot(X - x * t, Y - y * t, Z - z * t) - (r0 + (r1 - r0) * t); };
const ell = (p, c, r) => { const x = (p[0] - c[0]) / r[0], y = (p[1] - c[1]) / r[1], z = (p[2] - c[2]) / r[2], k = Math.hypot(x, y, z); return (k - 1) * Math.min(r[0], r[1], r[2]); };
const hash = (x, y, z) => { let n = (x * 374761393 + y * 668265263 + z * 1274126177) | 0; n = Math.imul(n ^ (n >>> 13), 1274126177); return ((n ^ (n >>> 16)) >>> 0) / 4294967296; };
const noise = (x, y, z) => { const i = Math.floor(x), j = Math.floor(y), k = Math.floor(z), s = t => t * t * (3 - 2 * t), u = s(x - i), v = s(y - j), w = s(z - k), L = (a, b, t) => a + (b - a) * t; return L(L(L(hash(i, j, k), hash(i + 1, j, k), u), L(hash(i, j + 1, k), hash(i + 1, j + 1, k), u), v), L(L(hash(i, j, k + 1), hash(i + 1, j, k + 1), u), L(hash(i, j + 1, k + 1), hash(i + 1, j + 1, k + 1), u), v), w); };
// a point turned by a roll (side) then a nod (front), around c
const turn = (p, c, roll, nod) => { const x = p[0] - c[0], y = p[1] - c[1], z = p[2] - c[2], a = Math.cos(roll), b = Math.sin(roll), X = x * a - y * b, Y = x * b + y * a, d = Math.cos(nod), e = Math.sin(nod); return [X, Y * d - z * e, Y * e + z * d]; };
const unturn = (q, c, roll, nod) => { const d = Math.cos(nod), e = Math.sin(nod), Y = q[1] * d + q[2] * e, z = -q[1] * e + q[2] * d, a = Math.cos(roll), b = Math.sin(roll); return [c[0] + q[0] * a + Y * b, c[1] - q[0] * b + Y * a, c[2] + z]; };

// ---- a distance field turned into a smooth mesh (surface nets) ----
function mesh(f, lo, hi, s, uv) {
  const n = lo.map((v, i) => Math.ceil((hi[i] - v) / s) + 1), [nx, ny, nz] = n, D = new Float32Array(nx * ny * nz), id = new Int32Array(nx * ny * nz).fill(-1), at = (i, j, k) => i + nx * (j + ny * k), q = 4, p = [0, 0, 0];
  // a coarse pass first: the fine grid is only read near the surface
  D.fill(1); for (let k = 0; k < nz; k += q) for (let j = 0; j < ny; j += q) for (let i = 0; i < nx; i += q) { const c = q / 2; p[0] = lo[0] + (i + c) * s; p[1] = lo[1] + (j + c) * s; p[2] = lo[2] + (k + c) * s; const d = f(p), near = Math.abs(d) < s * q * 1.9; for (let c2 = k; c2 < Math.min(k + q, nz); c2++) for (let b = j; b < Math.min(j + q, ny); b++) for (let a = i; a < Math.min(i + q, nx); a++) { if (near) { p[0] = lo[0] + a * s; p[1] = lo[1] + b * s; p[2] = lo[2] + c2 * s; D[at(a, b, c2)] = f(p); } else D[at(a, b, c2)] = d; } }
  const P = [], I = [], E = [[0, 1], [0, 2], [0, 4], [1, 3], [1, 5], [2, 3], [2, 6], [3, 7], [4, 5], [4, 6], [5, 7], [6, 7]], g = new Float32Array(8);
  for (let k = 0; k < nz - 1; k++) for (let j = 0; j < ny - 1; j++) for (let i = 0; i < nx - 1; i++) { let m = 0; for (let c = 0; c < 8; c++) { g[c] = D[at(i + (c & 1), j + (c >> 1 & 1), k + (c >> 2))]; if (g[c] < 0) m |= 1 << c; } if (!m || m === 255) continue; let x = 0, y = 0, z = 0, w = 0; for (const [a, b] of E) if ((m >> a & 1) !== (m >> b & 1)) { const t = g[a] / (g[a] - g[b]); x += (a & 1) + ((b & 1) - (a & 1)) * t; y += (a >> 1 & 1) + ((b >> 1 & 1) - (a >> 1 & 1)) * t; z += (a >> 2) + ((b >> 2) - (a >> 2)) * t; w++; } id[at(i, j, k)] = P.length / 3; P.push(lo[0] + (i + x / w) * s, lo[1] + (j + y / w) * s, lo[2] + (k + z / w) * s); }
  const quadr = (a, b, c, d, o) => o ? I.push(a, b, c, a, c, d) : I.push(a, c, b, a, d, c);
  for (let k = 1; k < nz - 1; k++) for (let j = 1; j < ny - 1; j++) for (let i = 1; i < nx - 1; i++) { const a = D[at(i, j, k)] < 0; if (a !== D[at(i + 1, j, k)] < 0) quadr(id[at(i, j - 1, k - 1)], id[at(i, j, k - 1)], id[at(i, j, k)], id[at(i, j - 1, k)], a); if (a !== D[at(i, j + 1, k)] < 0) quadr(id[at(i - 1, j, k - 1)], id[at(i - 1, j, k)], id[at(i, j, k)], id[at(i, j, k - 1)], a); if (a !== D[at(i, j, k + 1)] < 0) quadr(id[at(i - 1, j - 1, k)], id[at(i, j - 1, k)], id[at(i, j, k)], id[at(i - 1, j, k)], a); }
  const N = [], U = [], e = s * .8; for (let i = 0; i < P.length; i += 3) { const a = [P[i], P[i + 1], P[i + 2]], G = c => { const b = [...a], d = [...a]; b[c] += e; d[c] -= e; return f(b) - f(d); }, x = G(0), y = G(1), z = G(2), l = Math.hypot(x, y, z) || 1; N.push(x / l, y / l, z / l); if (uv) U.push(...uv(a)); }
  const o = new T.BufferGeometry(); o.setAttribute('position', new T.Float32BufferAttribute(P, 3)); o.setAttribute('normal', new T.Float32BufferAttribute(N, 3)); if (uv) o.setAttribute('uv', new T.Float32BufferAttribute(U, 2)); o.setIndex(I); return o;
}

// ---- cloth and hair ----
const stitch = tex(256, 256, (g, w) => { g.fillStyle = '#555'; g.fillRect(0, 0, w, w); const n = 8, a = w / n; for (let y = -1; y <= n; y++) for (let x = 0; x < n; x++) for (const d of [-1, 1]) { g.save(); g.translate((x + .5 + d * .22) * a, (y + .5) * a); g.rotate(d * -.5); const q = g.createRadialGradient(0, 0, 0, 0, 0, a * .55); q.addColorStop(0, '#fff'); q.addColorStop(1, '#555'); g.fillStyle = q; g.beginPath(); g.ellipse(0, 0, a * .22, a * .56, 0, 0, 7); g.fill(); g.restore(); } });
const twill = tex(256, 256, (g, w) => { g.fillStyle = '#777'; g.fillRect(0, 0, w, w); g.lineWidth = 3; for (let i = -w; i < w; i += 8) { g.strokeStyle = '#bbb'; g.beginPath(); g.moveTo(i, w); g.lineTo(i + w, 0); g.stroke(); } });
const knitM = (c, k = 1.2) => M(c, { roughness: .95, bumpMap: stitch, bumpScale: k }), denim = c => M(c, { roughness: .9, bumpMap: twill, bumpScale: .5 });
export { V, sum, len, sub, mul, smin, smax, clamp, ss, cap, ell, noise, turn, unturn, mesh, knitM, denim };

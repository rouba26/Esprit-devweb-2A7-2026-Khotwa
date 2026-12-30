// "The light you carry": builds the valley. Everything is generated here, there are no model or image files.
import { Mesh, Points, Group, BufferGeometry, BufferAttribute, InstancedBufferGeometry, InstancedBufferAttribute, SphereGeometry, PlaneGeometry, ShaderMaterial, DoubleSide, AdditiveBlending, CustomBlending, OneFactor, OneMinusSrcAlphaFactor, Vector3, CatmullRomCurve3 } from 'three';
import * as G from './glsl.js';

let seed = 7;
const R = () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };
export const cx = z => 5 * Math.sin(z * .045) + 2.2 * Math.sin(z * .11 + 1);
export const hop = z => .62 + .85 * Math.abs(Math.sin(Math.PI * z / 3));
export const ss = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
const hs = (x, y) => { const s = Math.sin(x * 127.1 + y * 311.7) * 43758.5453; return s - Math.floor(s); };
const vn = (x, y) => { const i = Math.floor(x), j = Math.floor(y); let f = x - i, g = y - j; f = f * f * (3 - 2 * f); g = g * g * (3 - 2 * g); return (hs(i, j) * (1 - f) + hs(i + 1, j) * f) * (1 - g) + (hs(i, j + 1) * (1 - f) + hs(i + 1, j + 1) * f) * g; };
const fbm = (x, y) => { let a = .5, s = 0; for (let i = 0; i < 4; i++) { s += a * vn(x, y); x = x * 2.03 + 17; y = y * 2.03 + 9; a *= .5; } return s; };
const half = z => 2.3 + 1.3 * vn(z * .13, 3) + ss(108, 150, -z) * 46; // the river opens into a lake
export function ground(x, z) {
  const d = Math.abs(x - cx(z)) + (fbm(x * .35, z * .35) - .5) * 2.2, k = d - half(z);
  return -.95 + ss(-1.6, 1.5, k) * 1.5 + ss(1, 7, k) * 1.8 * fbm(x * .22 + 5, z * .22) + Math.pow(Math.max(0, k - 4) / 26, 1.5) * 13 * (.45 + fbm(x * .07, z * .07));
}

const STEPS = ['M752 335H844Q856 335 856 347V360L825 391H752Q740 391 740 379V347Q740 335 752 335Z', 'M842 273H934Q946 273 946 285V298L915 329H842Q830 329 830 317V285Q830 273 842 273Z', 'M928 209H1008Q1018 209 1018 219V228L995 251H928Q918 251 918 241V219Q918 209 928 209Z'];
export const LAST_STEP = [(968 - 480) * .4 / 204 - 236 / 204 / 2, .5 - (230 - 100) * .4 / 204]; // where our light settles, in mark units

export function buildWorld(q, U) {
  const scene = new Group(), chunks = []; // chunks: [mesh, zNear, zFar], only what the camera can see is drawn
  const mat = ([v, f], o = {}, u = {}) => new ShaderMaterial(Object.assign({ name: Object.keys(G).find(k => G[k][0] === v), vertexShader: v, fragmentShader: f, uniforms: Object.assign({}, U, u), defines: q.direct ? { DIRECT: 1 } : {}, side: DoubleSide }, o));
  const glow = { transparent: true, depthWrite: false, blending: AdditiveBlending };
  const put = (o, order = 0) => { o.frustumCulled = false; o.renderOrder = order || 0; scene.add(o); return o; };
  const add = (g, m, order) => put(new Mesh(g, m), order);
  const F = (a, n) => new BufferAttribute(new Float32Array(a), n);
  const inst = (base, attrs, n) => { const g = new InstancedBufferGeometry(); g.index = base.index; for (const k in base.attributes) g.setAttribute(k, base.attributes[k]); for (const k in attrs) g.setAttribute(k, new InstancedBufferAttribute(new Float32Array(attrs[k][0]), attrs[k][1])); g.instanceCount = n; return g; };

  add(new SphereGeometry(1, 48, 24), mat(G.dome, { depthWrite: false }), 3);

  // ---- ground, denser around the water ----
  {
    const nx = q.high ? 150 : 90, nz = q.high ? 330 : 190, p = [], ix = [];
    for (let j = 0; j <= nz; j++) { const z = 22 - 235 * j / nz; for (let i = 0; i <= nx; i++) { const u = i / nx * 2 - 1, x = cx(z) + Math.sign(u) * Math.pow(Math.abs(u), 1.9) * 75; p.push(x, ground(x, z), z); } }
    for (let j = 0; j < nz; j++) for (let i = 0; i < nx; i++) { const a = j * (nx + 1) + i, b = a + nx + 1; ix.push(a, a + 1, b, a + 1, b + 1, b); }
    const g = new BufferGeometry(); g.setAttribute('position', F(p, 3)); g.setIndex(ix); g.computeVertexNormals();
    const n = g.attributes.normal; if (n.getY(nx >> 1) < 0) for (let i = 0; i < n.array.length; i++) n.array[i] *= -1;
    add(g, mat(G.terrain), 0);
  }
  // ---- water ----
  {
    const nx = 56, nz = 190, p = [], d = [], ix = [];
    for (let j = 0; j <= nz; j++) { const z = j === nz ? -305 : 25 - 215 * j / (nz - 1); for (let i = 0; i <= nx; i++) { const u = i / nx * 2 - 1, x = cx(z) + Math.sign(u) * Math.pow(Math.abs(u), 2.4) * 130; p.push(x, 0, z); d.push(-ground(x, z)); } }
    for (let j = 0; j < nz; j++) for (let i = 0; i < nx; i++) { const a = j * (nx + 1) + i, b = a + nx + 1; ix.push(a, a + 1, b, a + 1, b + 1, b); }
    const g = new BufferGeometry(); g.setAttribute('position', F(p, 3)); g.setAttribute('aD', F(d, 1)); g.setIndex(ix); scene.userData.water = add(g, mat(G.water), 1);
  }

  // ---- grass and reeds, in strips along the river ----
  {
    const seg = q.high ? 4 : 3, p = [], ix = []; // three blades to a tuft
    for (let k = 0; k < 3; k++) { const o = p.length / 3; for (let i = 0; i <= seg; i++) p.push(-1, i / seg, k, 1, i / seg, k); for (let i = 0; i < seg; i++) { const a = o + i * 2; ix.push(a, a + 1, a + 2); if (i < seg - 1) ix.push(a + 1, a + 3, a + 2); } }
    const base = new BufferGeometry(); base.setAttribute('position', F(p, 3)); base.setIndex(ix);
    const m = mat(G.grass), strips = 16, per = Math.round(q.grass / strips);
    for (let s = 0; s < strips; s++) {
      const z0 = 12 - s * 11, P = [], Q = []; let n = 0, guard = 0;
      while (n < per && guard++ < per * 6) {
        const z = z0 - R() * 11, side = R() < .5 ? -1 : 1, x = cx(z) + side * (half(z) + Math.pow(R(), 1.7) * 13 - .6), y = ground(x, z);
        if (y < -.12 || Math.abs(x) > 60) continue;
        const clump = vn(x * .55, z * .55); if (clump < .28 && R() < .8) continue;
        const reed = y < .3 && R() < .5;
        P.push(x, y - .05, z, (reed ? 1.1 + R() * 1.3 : .35 + R() * .6 + clump * .55) * (.8 + .3 * R()));
        Q.push(R() * 6.28, R(), (reed ? .012 : .012 + R() * .009) * (q.high ? 1 : 1.5), R()); n++;
      }
      if (n) chunks.push([add(inst(base, { aP: [P, 4], aR: [Q, 4] }, n), m, -1), z0, z0 - 11]);
    }
  }

  // ---- flowers: they open once the light has gone by ----
  {
    const p = [], k = [], ix = [], v = (x, y, z, ...t) => { p.push(x, y, z); k.push(...t); return p.length / 3 - 1; };
    { const a = v(-1, 0, 0, 0, 0, 0), b = v(1, 0, 0, 0, 0, 0), c = v(-1, 1, 0, 0, 0, 0), d = v(1, 1, 0, 0, 0, 0); ix.push(a, b, c, b, d, c); }
    for (const [y, e] of [[.18, 1], [.36, -1]]) { const a = v(0, y, 0, 0, 0, 0), b = v(e * 9, y + .16, .3, 0, 0, 0), c = v(e * 13, y + .10, -.2, 0, 0, 0), d = v(e * 24, y + .20, 0, 0, 0, 0); ix.push(a, b, c, b, d, c); }
    const rows = [[.07, .045], [.34, .20], [.70, .27], [.93, .16]]; // petals: narrow at the heart, round at the end
    for (let i = 0; i < 7; i++) {
      const t = i / 7 * 6.283 + (i % 3) * .06, cs = Math.cos(t), sn = Math.sin(t), n = p.length / 3, L = 1 - (i % 3) * .06;
      for (const [r, w] of rows) for (const u of [-1, 0, 1]) { const e = (r + (u ? 0 : .07 * r)) * L; v(cs * e - sn * w * u, (i % 2) * .035, sn * e + cs * w * u, 1, u, r); }
      for (let j = 0; j < 3; j++) for (let c = 0; c < 2; c++) { const a = n + j * 3 + c; ix.push(a, a + 1, a + 3, a + 1, a + 4, a + 3); }
    }
    { const o = v(0, 0, 0, 2, 0, 0); for (let i = 0; i < 8; i++) v(Math.cos(i * .785) * .16, 0, Math.sin(i * .785) * .16, 2, 0, 0); for (let i = 0; i < 8; i++) ix.push(o, o + 1 + i, o + 1 + (i + 1) % 8); }
    const base = new BufferGeometry(); base.setAttribute('position', F(p, 3)); base.setAttribute('aK', F(k, 3)); base.setIndex(ix);
    const m = mat(G.flower), cols = [[.86, .36, .06], [.78, .17, .05], [.86, .80, .68], [.10, .42, .46], [.88, .62, .16]], per = Math.round(q.flowers / 8);
    for (let s = 0; s < 8; s++) {
      const z0 = 6 - s * 20, P = [], Q = [], C = []; let n = 0, guard = 0;
      while (n < per && guard++ < per * 8) {
        const z = z0 - R() * 20, side = R() < .5 ? -1 : 1, x = cx(z) + side * (half(z) + .3 + Math.pow(R(), 1.9) * 9), y = ground(x, z);
        if (y < .12 || vn(x * .4 + 9, z * .4) < .36) continue;
        P.push(x, y - .03, z, .13 + R() * .17); Q.push(R(), R(), .35 + R() * .8, R() - .5);
        C.push(...cols[Math.floor(vn(x * .16, z * .16 + 30) * 4.99 + R() * .9) % 5]); n++;
      }
      if (n) chunks.push([add(inst(base, { aP: [P, 4], aR: [Q, 4], aC: [C, 3] }, n), m, -1), z0, z0 - 20]);
    }
  }

  // ---- trees, grown branch by branch ----
  {
    const V = (x, y, z) => new Vector3(x, y, z), pos = [], nor = [], ix = [], cut = [], LP = [], LR = [];
    const uvs = [];
    const skin = (l, ra, rb, n, foot) => { // l: the line of the branch, foot: spread where the trunk meets the ground
      let s = null, run = R() * 3; const o = pos.length / 3, m = l.length, turns = ra > .2 ? 2 : 1, tile = 6.283 * ra / turns * 1.25, ph = R() * 6;
      l.forEach((c, i) => { const d = l[Math.min(m - 1, i + 1)].clone().sub(l[Math.max(0, i - 1)]).normalize(); s = s || V(0, 0, 1).cross(d); if (s.lengthSq() < .01) s.set(1, 0, 0); s.addScaledVector(d, -s.dot(d)).normalize(); const t = d.clone().cross(s), r = ra + (rb - ra) * i / (m - 1); if (i) run += c.distanceTo(l[i - 1]) / Math.max(tile, .12);
        for (let j = 0; j <= n; j++) { const g = j % n / n * 6.283, k = s.clone().multiplyScalar(Math.cos(g)).addScaledVector(t, Math.sin(g)), b = n > 7 ? 1 + .09 * Math.sin(g * 3 + i * .35 + ph) + .05 * Math.sin(g * 5 - i * .6) : 1, f = r * b * (foot ? 1 + 1.15 * Math.exp(-i * .75) * (.55 + .45 * Math.sin(g * 5 + ph)) : 1); pos.push(c.x + k.x * f, c.y + k.y * f, c.z + k.z * f); nor.push(k.x, k.y, k.z); uvs.push(j / n * turns, run); } });
      for (let i = 0; i < m - 1; i++) for (let j = 0; j < n; j++) { const a = o + i * (n + 1) + j, b = a + 1; ix.push(a, b, a + n + 1, b, b + n + 1, a + n + 1); }
    };
    const smooth = (l, k) => new CatmullRomCurve3(l).getPoints((l.length - 1) * k);
    const grow = (p, dir, len, rad, depth, lean, first) => {
      let a = p.clone(); const d = dir.clone(), n = depth > 3 ? 8 : depth > 2 ? 5 : 3, line = [p.clone()];
      for (let i = 0; i < n; i++) {
        d.add(V(((R() - .5) * 1.5 + lean * .16) / n, (R() - .35) * .5 / n, (R() - .5) * 1.5 / n)).normalize();
        const b = a.clone().addScaledVector(d, len / n); line.push(b); a = b;
        if (depth <= 2) { const c = depth === 0 ? q.leaves : Math.ceil(q.leaves * .4); for (let l = 0; l < c; l++) { LP.push(a.x + (R() - .5) * 1.7, a.y + (R() - .35) * 1.15, a.z + (R() - .5) * 1.7, (.42 + R() * .26) * (q.high ? 1 : 1.35)); LR.push(R(), R(), R(), Math.min(.99, Math.max(0, .42 + (R() - .5) * .75))); } }
      }
      skin(depth > 1 ? smooth(line, depth > 2 ? 3 : 2) : line, rad, rad * (depth ? .64 : .25), depth > 2 ? (q.high ? 16 : 11) : depth > 1 ? 8 : 4, first);
      if (depth > 0) { const kids = depth > 3 ? 4 : 3; for (let i = 0; i < kids; i++) { const g = i / kids * 6.28 + R() * 1.4, out = .62 + R() * .42; grow(a, d.clone().multiplyScalar(.75).add(V(Math.cos(g) * out, .25 + R() * .25, Math.sin(g) * out)).normalize(), len * (.62 + R() * .16), rad * .6, depth - 1, lean); } }
    };
    // placed by hand: a first one on the right, arches along the way, a gate before the lake
    for (const [z, side, off, s] of [[-14, 1, 3.4, 1], [-33, -1, 2.0, 1.1], [-47, 1, 1.9, 1.25], [-70, -1, 2.1, 1.15], [-82, 1, 2.2, 1.2], [-103, -1, 2.6, 1.1], [-113, 1, 5, 1.3], [-134, 1, -13, 1.3]]) {
      const x = cx(z) + side * (half(z) + off), y = Math.max(ground(x, z), .1) - .25;
      cut.push([LR.length, z]); (scene.userData.trees = scene.userData.trees || []).push([x, y, z]);
      for (let r = 0; r < 6; r++) { const g = r / 6 * 6.28 + R() * .8, e = (1.1 + R() * .8) * s, at = (u, h) => { const X = x + Math.cos(g + u * .5) * e * u, Z = z + Math.sin(g + u * .5) * e * u; return V(X, h === null ? ground(X, Z) - .10 : h, Z); }; skin(smooth([at(.05, y + .8 * s), at(.28, y + .42 * s), at(.6, Math.max(y + .1, ground(x, z) + .06)), at(1.15, null)], 3), .17 * s, .035, 8); }
      grow(V(x, y, z), V(-side * .16, 1, 0).normalize(), 3.5 * s, .36 * s, q.high ? 4 : 3, -side, true);
    }
    const g = new BufferGeometry(); g.setAttribute('position', F(pos, 3)); g.setAttribute('normal', F(nor, 3)); g.setAttribute('uv', F(uvs, 2)); g.setIndex(ix); add(g, mat(G.bark), -1);
    const lf = new BufferGeometry(); lf.setAttribute('position', F([-1, 0, 0, 0, 0, 0, 1, 0, 0, -1, 1, 0, 0, 1, 0, 1, 1, 0, -1, 2, 0, 0, 2, 0, 1, 2, 0], 3)); lf.setIndex([0, 1, 3, 1, 4, 3, 1, 2, 4, 2, 5, 4, 3, 4, 6, 4, 7, 6, 4, 5, 7, 5, 8, 7]);
    const lm = mat(G.leaf, { alphaToCoverage: true }); cut.forEach(([a, z], i) => { const b = i + 1 < cut.length ? cut[i + 1][0] : LR.length; chunks.push([add(inst(lf, { aP: [LP.slice(a, b), 4], aR: [LR.slice(a, b), 4] }, (b - a) / 4), lm, -1), z + 9, z - 9]); });
    scene.userData.leaves = LR.length / 4;
  }

  // ---- stepping stones in the water, boulders on the banks ----
  {
    const rock = v => { // a weathered boulder: worn planes, flat on top
      const nx = q.stone, ny = Math.round(nx * .62), g = new SphereGeometry(1, nx, ny), p = g.attributes.position, d = new Vector3(), pl = [];
      for (let i = 0; i < 11; i++) { const a = i * 2.4 + v * 5.3; pl.push([new Vector3(Math.cos(a), .75 * Math.sin(i * 1.7 + v), Math.sin(a)).normalize(), .74 + .17 * Math.sin(i * 3.1 + v * 2)]); }
      for (let i = 0; i < p.count; i++) {
        d.fromBufferAttribute(p, i).normalize(); let e = Math.exp(-13); for (const [n, w] of pl) { const c = d.dot(n); if (c > .05) e += Math.exp(-13 * w / c); }
        let k = -Math.log(e) / 13; k += .10 * (vn(d.x * 2.6 + 9 + v, d.z * 2.6 + d.y * 2.1 + 9) - .5) + .05 * (vn(d.x * 7 + 20, d.z * 7 + d.y * 6 + v + 20) - .5);
        const y = d.y * k, top = (v > 2 ? .82 : .56) + .05 * Math.sin(d.x * 3 + v) + .035 * (vn(d.x * 5 + 9, d.z * 5 + 9) - .5); p.setXYZ(i, d.x * k, -Math.log(Math.exp(-16 * y) + Math.exp(-16 * top)) / 16, d.z * k);
      }
      g.computeVertexNormals(); const n = g.attributes.normal, w = nx + 1;
      for (let j = 0; j <= ny; j++) { const a = j * w, b = a + nx; d.set(n.getX(a) + n.getX(b), n.getY(a) + n.getY(b), n.getZ(a) + n.getZ(b)).normalize(); n.setXYZ(a, d.x, d.y, d.z); n.setXYZ(b, d.x, d.y, d.z); }
      for (let i = 0; i <= nx; i++) n.setXYZ(i, 0, 1, 0);
      return g;
    };
    const bin = Array.from({ length: 9 }, () => [[], []]), P = { push(x, y, z) { bin[Math.max(0, Math.min(8, Math.floor((12 - z) / 20)))][0].push(x, y, z); this.z = z; } }, Q = { push(...v) { bin[Math.max(0, Math.min(8, Math.floor((12 - P.z) / 20)))][1].push(...v); } };
    for (let i = 0; i <= 43; i++) { const z = -i * 3; P.push(cx(z), -.10, z); Q.push(R(), .74 + R() * .3, .46 + R() * .08, 1); }
    for (let i = 0; i < 110; i++) { const z = 10 - R() * 165, side = R() < .5 ? -1 : 1, s = .2 + Math.pow(R(), 3) * 1.5, x = cx(z) + side * (half(z) + (R() - .35) * 5); P.push(x, ground(x, z) + s * .1, z); Q.push(R(), s, s * (.6 + R() * .5), 0); }
    const shapes = [0, 1, 2, 3, 4, 5].map(rock), m = mat(G.stone);
    bin.forEach(([a, b], i) => { for (let k = 0; k < 6; k++) { const A = [], B = []; for (let n = k % 3; n < a.length / 3; n += 3) { if ((b[n * 4 + 3] > .5) === (k > 2)) continue; A.push(a[n * 3], a[n * 3 + 1], a[n * 3 + 2]); B.push(...b.slice(n * 4, n * 4 + 4)); } if (A.length) chunks.push([add(inst(shapes[k], { aP: [A, 3], aR: [B, 4] }, A.length / 3), m, -1), 12 - i * 20, -8 - i * 20]); } });
  }

  // ---- mist over the water ----
  if (q.mist) { const P = []; for (let i = 0; i < q.mist; i++) { const z = -4 - i / q.mist * 150; P.push(cx(z) + (R() - .5) * 9, 0, z, R()); } scene.userData.mist = add(inst(new PlaneGeometry(2, 2), { aP: [P, 4] }, q.mist), mat(G.mist, { transparent: true, depthWrite: false }), 4); }

  // ---- lights ----
  const paint = { transparent: true, depthWrite: false, blending: CustomBlending, blendSrc: OneFactor, blendDst: OneMinusSrcAlphaFactor };
  const pts = (n, fn, sh, order, how) => { const a = {}; for (let i = 0; i < n; i++) { const o = fn(i, n); for (const k in o) { a[k] = a[k] || [[], o[k].length]; a[k][0].push(...o[k]); } } const g = new BufferGeometry(); for (const k in a) g.setAttribute(k, F(a[k][0], a[k][1])); return put(new Points(g, mat(sh, how || glow)), order); };
  const r4 = () => [R(), R(), R(), R()], tint = r => r < .55 ? [1, .55, .17] : r < .74 ? [1, .30, .08] : r < .9 ? [.12, .85, .80] : [1, .88, .7];
  pts(q.wisps, () => { const z = -44 - R() * 74, x = cx(z) + (R() - .5) * 2 * (half(z) + 5), y = Math.max(ground(x, z), 0) + .25 + R() * R() * 3.2; return { position: [x, y, z], aR: r4(), aC: tint(R()) }; }, G.wisps, 6);
  pts(q.sparks, (i, n) => ({ position: [0, 0, 4 - 140 * i / n], aR: r4() }), G.sparks, 6);
  pts(q.dust, () => ({ position: [R(), R(), R()], aR: r4() }), G.dust, 6);
  {
    const g = new BufferGeometry(), n = 150, p = [], ix = [];
    for (let i = 0; i <= n; i++) p.push(i / n, -1, 0, i / n, 1, 0);
    for (let i = 0; i < n; i++) { const a = i * 2; ix.push(a, a + 1, a + 2, a + 1, a + 3, a + 2); }
    g.setAttribute('position', F(p, 3)); g.setIndex(ix); scene.userData.ribbons = [0, 1].map(o => add(g, mat(G.ribbon, glow, { uO: { value: o } }), 7));
  }
  add(new PlaneGeometry(2, 2), mat(G.orb, glow), 8);

  // ---- the mark, sampled from the real logo paths ----
  {
    const W = 236, H = 204, c = document.createElement('canvas'); c.width = W; c.height = H;
    const x = c.getContext('2d', { willReadFrequently: true }); x.setTransform(.4, 0, 0, .4, -480 * .4, -100 * .4);
    const fl = (d, col) => { x.fillStyle = col; x.fill(new Path2D(d)); };
    x.strokeStyle = '#00f'; x.lineWidth = 58; x.lineCap = 'round'; x.stroke(new Path2D('M602.9 564.2A245 245 0 0 1 910.6 184.3')); x.stroke(new Path2D('M988.3 273.8A245 245 0 0 1 954.9 545.7'));
    fl('M640 291Q640 265 666 265H689Q715 265 715 291V574Q715 600 689 600H666Q640 600 640 574Z', '#0f0'); fl('M712 405H822V445H712Z', '#0f0'); fl('M728 430H812L988 600H890Z', '#0f0'); fl('M790 442L930 340Q942 334 944 346L846 442Z', '#0f0');
    x.globalCompositeOperation = 'destination-out'; x.lineWidth = 26; for (const d of STEPS) x.stroke(new Path2D(d)); x.globalCompositeOperation = 'source-over'; for (const d of STEPS) fl(d, '#f00');
    const im = x.getImageData(0, 0, W, H).data, on = [];
    for (let j = 0; j < H; j++) for (let i = 0; i < W; i++) { const k = (j * W + i) * 4; if (im[k + 3] > 128) { const t = im[k] > 128 ? 2 : im[k + 1] > 128 ? 1 : 0; for (let r = 0; r < (t === 2 ? 3 : 1); r++) on.push([i, j, t]); } }
    const col = [[0, .40, .42], [.80, .88, .92], [1.1, .30, .025]];
    scene.userData.mark = pts(q.mark, () => { const [i, j, t] = on[Math.floor(R() * on.length)]; return { position: [q.side * (i + R() - W / 2) / H, -(j + R() - H / 2) / H, 0], aR: [t === 2 ? .55 + R() * .45 : R() * .85, R(), R(), R()], aC: col[t] }; }, G.mark, 9, paint);
  }
  return { scene, chunks };
}

// The ground, the sea, the sky, trees and flowers.
import { T, U, grain, noise, mix, smooth, clamp, TAU, reseed, rnd, R, pick, part, put, merge, box, cyl, cone, ball, torus, lathe, turned, tube, blob, rock, clay, model } from './kit.js';

export const LANDS = {
  meadow: { grass: ['#6FA84E', '#A9CB5C'], sand: '#EEDCAE', dirt: '#D8B98A', rock: '#A39A8C', trees: ['round', 'round', 'birch', 'blossom'], leaf: ['#5C9A48', '#8DBB4E'], hill: 1.5 },
  forest: { grass: ['#4F8F52', '#86B25A'], sand: '#D9CFA8', dirt: '#B79368', rock: '#8C8F88', trees: ['pine', 'pine', 'birch', 'pine', 'round'], leaf: ['#2F6B4F', '#5E9A55'], hill: 1.9 },
  coast: { grass: ['#B9CC79', '#8DB968'], sand: '#F6E3B6', dirt: '#E6C792', rock: '#C9B79A', trees: ['palm', 'palm', 'round', 'palm'], leaf: ['#5FA05A', '#93C05E'], hill: .9, beach: .42 },
  mountain: { grass: ['#7FA566', '#A7B071'], sand: '#CFC9B8', dirt: '#B8A184', rock: '#8E95A0', trees: ['pine', 'pine', 'pine', 'birch'], leaf: ['#33705A', '#6E9C62'], hill: 1.4, peak: 1 },
  oasis: { grass: ['#E0B06C', '#EBC588'], sand: '#F3D6A0', dirt: '#CF9A5E', rock: '#C98A55', trees: ['palm', 'olive', 'palm', 'olive'], leaf: ['#6E9148', '#A3B062'], hill: 1.7, green: 1 } };

// where the other islands wait: [x, z, radius]
export const PLACES = { wood: [-19.5, -9.5, 6.4], cove: [19, 3.5, 5.8], heights: [13.5, -20, 6.6], gate: [-9.5, -27, 6] };
export const HOME = [0, 0, 10];
const LOOK = { wood: { ...LANDS.forest, grass: ['#3F7F5B', '#6FA562'], hill: 1.1 }, cove: { ...LANDS.coast, hill: .7 }, heights: { ...LANDS.mountain, grass: ['#8DB56A', '#C1C877'], hill: 2.4 }, gate: { ...LANDS.meadow, grass: ['#7E8FA8', '#A8B5BF'], sand: '#D9D3D6', dirt: '#BDB2BB', rock: '#8B8AA3', hill: .8 } };

const edge = (c, a, q) => c[2] * (1 + .085 * noise(Math.cos(a) * 1.7 + q, Math.sin(a) * 1.7 + q) + .035 * noise(Math.cos(a) * 5 + q, Math.sin(a) * 5));
/** Height of one island at a point */
export function rise(k, land, x, z) {
  const home = k === 'home', c = home ? HOME : PLACES[k], L = home ? LANDS[land] : LOOK[k], q = home ? 3 : c[0], dx = x - c[0], dz = z - c[1], d = Math.hypot(dx, dz), e = 1 - d / edge(c, Math.atan2(dz, dx), q);
  if (e < 0) return Math.max(-3, e * 7);
  const b = L.beach || .24; let h = .16 * smooth(0, .07, e) + .84 * smooth(.05, b, e);
  const g = (gx, gz, s, a) => a * Math.exp(-((dx - gx) ** 2 + (dz - gz) ** 2) / (s * s));
  h += smooth(.1, .4, e) * (.1 * noise(x * .5 + q, z * .5) + (home ? g(-5.4, -4.2, 2.7, L.hill) + g(5.6, -4.8, 2.2, L.hill * .6) : g(-1.2, -1.6, 2.5, L.hill)));
  if (home) { const f = 1 - smooth(1.9, 3.4, Math.hypot(dx, dz + 2.3)); h = mix(h, 1.02, f); if (L.green) h -= g(4.4, 1.3, 1.2, 1.35); }
  return h;
}
export const homeH = land => (x, z) => rise('home', land, x, z);
/** Height anywhere: the highest island there */
export const height = (land, x, z) => { let h = rise('home', land, x, z); for (const k in PLACES) if (Math.hypot(x - PLACES[k][0], z - PLACES[k][1]) < 9) h = Math.max(h, rise(k, land, x, z)); return h; };

// the paths: from the door to the garden, and to each shore
const shore = (a, b, land, ka) => { const dx = b[0] - a[0], dz = b[1] - a[1], l = Math.hypot(dx, dz); let s = 0; for (let i = 0; i < 400; i++) { const t = i / 400 * l, x = a[0] + dx / l * t, z = a[1] + dz / l * t; if (rise(ka, land, x, z) < .02 && t > a[2] * .6) { s = t; break; } } return [a[0] + dx / l * s, a[1] + dz / l * s]; };
export function crossing(k, land) { const p = PLACES[k], from = shore(HOME, p, land, 'home'), to = shore(p, HOME, land, k); return { from, to }; }
export function paths(land) {
  const L = [[[0, -.3], [.15, 1.2], [-.2, 2.8], [.25, 4.6], [-.1, 6.6], [.1, 8.6]]], hub = { wood: [[-.1, 2], [-3.4, 1.2], [-6.2, -1.2]], cove: [[-.2, 2.8], [2.6, 2.5], [6, 1.8]], heights: [[.1, 1], [3.2, .3], [4.3, -4.2]], gate: [[-3.4, 1.2], [-4.2, -1.6], [-3.6, -6]] };
  for (const k in hub) L.push([...hub[k], crossing(k, land).from]);
  return L.map(p => new T.CatmullRomCurve3(p.map(q => new T.Vector3(q[0], 0, q[1])), false, 'centripetal').getPoints(26));
}
export const nearPath = (P, x, z) => { let m = 99; for (const l of P) for (const p of l) { const d = (p.x - x) ** 2 + (p.z - z) ** 2; if (d < m) m = d; } return Math.sqrt(m); };

/** The ground mesh of an island */
export function ground(k, land, P = []) {
  const home = k === 'home', c = home ? HOME : PLACES[k], L = home ? LANDS[land] : LOOK[k], rings = home ? 92 : 54, seg = home ? 210 : 120, out = 1.28, pos = [], col = [], aux = [], idx = [], q = home ? 3 : c[0];
  const g0 = new T.Color(L.grass[0]), g1 = new T.Color(L.grass[1]), sand = new T.Color(L.sand), dirt = new T.Color(L.dirt), rk = new T.Color(L.rock), wet = sand.clone().multiplyScalar(.72), grn = new T.Color('#7FAE55'), t = new T.Color();
  for (let i = 0; i <= rings; i++) for (let j = 0; j <= seg; j++) {
    const a = j / seg * TAU, d = Math.pow(i / rings, .86) * out * edge(c, a, q), x = c[0] + Math.cos(a) * d, z = c[1] + Math.sin(a) * d, h = rise(k, land, x, z), e = 1 - d / edge(c, a, q);
    pos.push(x, h, z);
    t.copy(g0).lerp(g1, smooth(-.5, .6, noise(x * .42 + q, z * .42) + .4 * noise(x * 1.6, z * 1.6)));
    const s = (rise(k, land, x + .12, z) - h) ** 2 + (rise(k, land, x, z + .12) - h) ** 2;
    t.lerp(rk, smooth(.012, .05, s) * (e > .12 ? .55 : 0)); if (home && L.green) t.lerp(grn, 1 - smooth(1.5, 3.2, Math.hypot(x - 4.4, z - 1.3) + .4 * noise(x, z)));
    const beach = (L.beach || .24) * .62 + .05 * noise(x * .9, z * .9); t.lerp(sand, 1 - smooth(beach - .05, beach + .04, e)); t.lerp(wet, (1 - smooth(-.02, .035, e)) * .8);
    if (home && e > .04) { const w = nearPath(P, x, z) + .1 * noise(x * 3, z * 3); t.lerp(dirt, (1 - smooth(.24, .42, w)) * .92); }
    col.push(t.r, t.g, t.b); aux.push(0, 0, e > beach ? .34 : 0);
  }
  for (let i = 0; i < rings; i++) for (let j = 0; j < seg; j++) { const a = i * (seg + 1) + j, b = a + seg + 1; idx.push(a, a + 1, b, b, a + 1, b + 1); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(pos, 3)); g.setAttribute('color', new T.Float32BufferAttribute(col, 3)); g.setAttribute('aux', new T.Float32BufferAttribute(aux, 3)); g.setIndex(idx); g.computeVertexNormals();
  const m = new T.Mesh(g, clay); m.receiveShadow = true; m.name = 'ground:' + k; return m;
}

// ---- trees: each returns parts, about 2.4 high, foot at 0
const LF = l => LANDS[l]?.leaf || ['#5C9A48', '#8DBB4E'];
export const QD = { d: 3 };
export const TREES = {
  round: l => { const [a, b] = LF(l), p = [tube([[0, 0, 0], [.05, .5, .02], [-.02, 1.1, 0]], .13, '#7A5638', { to: .55, sway: .1 }), tube([[0, .7, 0], [.3, 1.05, .1], [.42, 1.3, .1]], .06, '#7A5638', { to: .5 })]; for (const [x, y, z, r] of [[0, 1.75, 0, .72], [.5, 1.45, .1, .5], [-.48, 1.42, .12, .52], [.1, 1.4, .5, .48], [-.1, 1.5, -.48, .5], [.22, 2.2, -.05, .44]]) p.push(blob(r, a, { at: [x, y, z], top: b, sway: .8, leaf: 1, rough: .2, f: 2.4, ao: .42, tint: 1, d: QD.d })); return p; },
  blossom: () => { const p = [tube([[0, 0, 0], [-.08, .5, 0], [.08, 1.05, 0]], .12, '#6B4A3C', { to: .5 }), tube([[.02, .75, 0], [-.4, 1.2, .05]], .06, '#6B4A3C', { to: .5 }), tube([[.04, .85, 0], [.45, 1.25, -.05]], .055, '#6B4A3C', { to: .5 })]; for (const [x, y, z, r] of [[.05, 1.75, 0, .62], [-.52, 1.5, .1, .46], [.56, 1.52, -.05, .48], [0, 1.5, .48, .4], [.05, 1.55, -.46, .42], [-.2, 2.12, 0, .38]]) p.push(blob(r, '#E58FA6', { at: [x, y, z], top: '#FBD5DA', sway: .8, leaf: .35, rough: .24, f: 2.8, ao: .3, tint: 1, d: QD.d })); return p; },
  birch: () => { const p = [tube([[0, 0, 0], [.03, .9, 0], [0, 2, 0]], .085, '#EFEBE0', { to: .45, sway: .2, ao: .12 })]; for (let i = 0; i < 7; i++) p.push(box(.07, .025, .02, '#4A433C', { at: [R(-.03, .03), .25 + i * .22, .075 - i * .004], r: .005, ao: 0 })); for (const [x, y, z, r] of [[0, 2.05, 0, .46], [.26, 1.7, .1, .36], [-.28, 1.62, 0, .36], [0, 1.4, .24, .28], [.02, 2.48, 0, .28]]) p.push(blob(r, '#8DB04A', { at: [x, y, z], s: [1, 1.2, 1], top: '#D3D86A', sway: 1, leaf: 1, rough: .22, f: 3, ao: .34, tint: 1, d: QD.d })); return p; },
  pine: l => { const [a, b] = LF(l === 'mountain' ? 'mountain' : 'forest'), p = [cyl(.08, .13, .6, '#6F4E35', { at: [0, .3, 0] })]; for (let i = 0; i < 5; i++) { const t = i / 4, r = mix(.78, .22, t), y = .72 + i * .42, g = new T.ConeGeometry(r, .72, 22, 3), q = g.attributes.position; for (let k = 0; k < q.count; k++) { const an = Math.atan2(q.getZ(k), q.getX(k)), d = Math.hypot(q.getX(k), q.getZ(k)), w = 1 + .12 * Math.sin(an * 7 + i * 2) * (d / r); q.setX(k, q.getX(k) * w); q.setZ(k, q.getZ(k) * w); q.setY(k, q.getY(k) - (d / r) ** 2 * .1 + .05 * Math.sin(an * 7 + i * 2) * (d / r)); } g.computeVertexNormals(); p.push(part(g, a, { at: [0, y, 0], top: b, sway: .35 + t * .5, leaf: .35, ao: .5, tint: .6 })); } return p; },
  palm: () => { const top = [.34, 2.15, 0], p = [tube([[0, 0, 0], [.06, .7, 0], [.18, 1.5, 0], top], .12, '#A67C52', { to: .6, sway: .25 })]; for (let i = 0; i < 9; i++) { const t = i / 9; p.push(torus(.118 - t * .035, .018, '#8A623F', { at: [mix(0, .3, t * t), .15 + i * .215, 0], rot: [Math.PI / 2, 0, 0], n: 12, m: 5, ao: 0 })); } for (let i = 0; i < 9; i++) { const a = i / 9 * TAU + R(-.15, .15), dr = R(-.08, .08), g = new T.PlaneGeometry(1.25, .34, 10, 2), q = g.attributes.position; for (let k = 0; k < q.count; k++) { const u = (q.getX(k) + .625) / 1.25, v = q.getY(k); q.setXYZ(k, u * 1.2, .28 * Math.sin(u * 2.2) - .62 * u * u + dr - Math.abs(v) * .5, v * Math.sin(Math.min(1, u * 1.25 + .08) * Math.PI) * 1.15); } g.computeVertexNormals(); const back = g.clone(); back.scale(1, 1, 1); const ix = back.index.array; for (let k = 0; k < ix.length; k += 3) { const s = ix[k]; ix[k] = ix[k + 1]; ix[k + 1] = s; } back.computeVertexNormals(); for (const f of [g, back]) p.push(part(f, i % 2 ? '#5F9A4E' : '#7CB257', { at: top, rot: [0, a, 0], sway: 1.3, leaf: .5, ao: .2 })); } for (const [x, z] of [[.09, .08], [-.08, .1], [0, -.11]]) p.push(ball(.075, '#8A5A34', { at: [top[0] + x, 2.05, z], n: 10 })); return p; },
  olive: () => { const p = [tube([[0, 0, 0], [.12, .35, .03], [-.05, .75, 0]], .17, '#8C7B66', { to: .6 }), tube([[-.02, .6, 0], [.35, .95, .1]], .08, '#8C7B66', { to: .5 }), tube([[-.03, .65, 0], [-.38, 1, -.05]], .08, '#8C7B66', { to: .5 })]; for (const [x, y, z, r] of [[0, 1.35, 0, .5], [.46, 1.2, .1, .42], [-.46, 1.22, -.05, .44], [.05, 1.18, .4, .36], [0, 1.22, -.4, .38]]) p.push(blob(r, '#7D8F5C', { at: [x, y, z], s: [1.1, .8, 1.1], top: '#B9C495', sway: .7, leaf: .5, rough: .3, f: 3.4, ao: .4, tint: 1, d: QD.d })); return p; },
  dream: () => { const p = [tube([[0, 0, 0], [.16, .7, .05], [-.1, 1.4, 0], [.05, 2, 0]], .15, '#5B4A78', { to: .4 })]; for (const [x, y, z, r] of [[0, 2.35, 0, .62], [.5, 1.95, .1, .42], [-.5, 2, .1, .44], [0, 1.95, .45, .36]]) p.push(blob(r, '#6C6FD0', { at: [x, y, z], s: [1.15, .72, 1.15], top: '#A58BEF', sway: .8, leaf: .5, glow: .06, rough: .12, ao: .4 })); for (let i = 0; i < 9; i++) { const a = R(0, TAU), d = R(.25, .75); p.push(ball(.04, '#FFE9A8', { at: [Math.cos(a) * d, R(1.35, 1.8), Math.sin(a) * d], glow: 1, n: 8, sway: 1.4, swayAll: 1 })); } return p; } };

const petal = (n, r, w, c, o = {}) => { const p = []; for (let i = 0; i < n; i++) { const a = i / n * TAU; p.push(ball(1, c, { s: [r * .55, .02, w], at: [Math.cos(a) * r * .55, 0, Math.sin(a) * r * .55], rot: [0, -a, o.up ?? .35], n: 7, ao: 0, ...o.p })); } return put(p, { at: [0, o.y ?? .34, 0] }); };
const stem = (h, c = '#5E8F45') => [cyl(.008, .012, h, c, { at: [0, h / 2, 0], n: 5, sway: .6, leaf: .4 }), ball(1, c, { s: [.07, .012, .03], at: [.05, h * .35, 0], rot: [0, 0, .5], n: 6, sway: .3, leaf: .4 })];
/** Flowers: one appears for each day noted. The last one is the moonflower of hard days. */
export const FLOWERS = [
  () => [...stem(.34), petal(8, .11, .032, '#FFFDF4', { p: { sway: 1, swayAll: 1 } }), ball(.04, '#F4B32E', { at: [0, .35, 0], n: 8, sway: 1, swayAll: 1 })],
  () => [...stem(.3), petal(5, .1, .05, '#EE6A4C', { y: .3, up: .6, p: { sway: 1, swayAll: 1 } }), ball(.028, '#3A2430', { at: [0, .315, 0], n: 7, sway: 1, swayAll: 1 })],
  () => { const p = [...stem(.4)]; for (let i = 0; i < 9; i++) p.push(ball(.03, i % 2 ? '#8E7CC9' : '#A995E0', { at: [Math.cos(i * 2.2) * .028, .22 + i * .024, Math.sin(i * 2.2) * .028], n: 6, sway: .7, ao: 0 })); return p; },
  () => [...stem(.36), petal(6, .1, .045, '#FFC23C', { y: .36, up: .8, p: { sway: 1, swayAll: 1 } }), ball(.035, '#E08A1E', { at: [0, .37, 0], n: 7, sway: 1, swayAll: 1 })],
  () => [...stem(.3), petal(6, .085, .04, '#F2A0B8', { y: .3, up: .25, p: { sway: 1, swayAll: 1 } }), ball(.03, '#FFF0B8', { at: [0, .31, 0], n: 7, sway: 1, swayAll: 1 })],
  () => [...stem(.42, '#4C7F78'), petal(7, .15, .05, '#8FC4F5', { y: .42, up: .75, p: { sway: 1, swayAll: 1, glow: .75 } }), petal(5, .08, .035, '#E6F4FF', { y: .44, up: 1, p: { sway: 1, swayAll: 1, glow: 1 } }), ball(.03, '#FFF4C4', { at: [0, .47, 0], n: 7, glow: 1, sway: 1, swayAll: 1 })]];
export const tuft = l => { const p = [], [a0, b0] = LANDS[l || 'meadow'].grass; for (let i = 0; i < 10; i++) { const a = R(0, TAU), h = R(.09, .2), d = R(.02, .13), g = new T.ConeGeometry(.02, h, 3, 1, true); p.push(part(g, a0, { at: [Math.cos(a) * d, h / 2, Math.sin(a) * d], rot: [Math.sin(a) * .35, 0, -Math.cos(a) * .35], top: b0, sway: 1, leaf: .9, ao: .18, tint: 1.5 })); } return p; };
export const clover = () => [...Array(5)].map((_, i) => ball(.032, ['#FFFFFF', '#FBE7F0', '#FFF2C2'][i % 3], { at: [R(-.16, .16), R(.07, .12), R(-.16, .16)], n: 5, sway: .8, swayAll: 1, ao: .1 })).concat([...Array(6)].map(() => ball(1, '#6FA052', { s: [.06, .012, .06], at: [R(-.18, .18), R(.03, .06), R(-.18, .18)], n: 4, leaf: .9 })));

export function many(geo, spots, o = {}) { const m = new T.InstancedMesh(geo, clay, spots.length), d = new T.Object3D(); spots.forEach((s, i) => { d.position.set(s.x, s.y, s.z); d.rotation.set(0, s.r || 0, 0); const k = s.s ?? 1; d.scale.set(k, k * (s.h || 1), k); d.updateMatrix(); m.setMatrixAt(i, d.matrix); }); m.castShadow = !!o.shadow; m.receiveShadow = true; m.computeBoundingSphere(); return m; }

// ---- the sea
export function sea(land) {
  const n = 420, S = 84, X0 = -44, Z0 = -52, a = new Uint8Array(n * n); for (let j = 0; j < n; j++) for (let i = 0; i < n; i++) a[j * n + i] = clamp((height(land, X0 + (i + .5) / n * S, Z0 + (j + .5) / n * S) + 3) / 4) * 255;
  const tex = new T.DataTexture(a, n, n, T.RedFormat, T.UnsignedByteType); tex.magFilter = tex.minFilter = T.LinearFilter; tex.needsUpdate = true;
  const m = new T.ShaderMaterial({ transparent: true, uniforms: { nt: { value: grain() }, t: { value: tex }, uT: U.time, uN: U.night, uD: U.dream, rp: U.rip, rn: U.ripN, deep: { value: new T.Color('#0B5F78') }, shal: { value: new T.Color('#49BDB6') }, sky: { value: new T.Color('#CFE8F0') }, sun: { value: new T.Vector3(0, 1, 0) }, sunC: { value: new T.Color('#fff') }, fogC: { value: new T.Color('#fff') }, fogN: { value: 60 }, fogF: { value: 130 } },
    vertexShader: 'varying vec3 p;void main(){vec4 w=modelMatrix*vec4(position,1.);p=w.xyz;gl_Position=projectionMatrix*viewMatrix*w;}',
    fragmentShader: `varying vec3 p;uniform sampler2D t;uniform float uT,uN,uD,fogN,fogF;uniform vec3 deep,shal,sky,sun,sunC,fogC;
float h(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
uniform sampler2D nt;float n(vec2 p){return texture2D(nt,p/64.).r;}
uniform vec4 rp[10];uniform int rn;
void main(){vec2 u=(p.xz-vec2(${X0}.,${Z0}.))/${S}.;float d=3.;if(u.x>0.&&u.x<1.&&u.y>0.&&u.y<1.)d=max(0.,3.-texture2D(t,u).r*4.);
vec2 q=p.xz;float a=n(q*.55+uT*.12),b=n(q*1.3-uT*.17+a),c=n(q*3.1+vec2(uT*.3,-uT*.22));
float ds=length(p-cameraPosition),nr=1.-smoothstep(18.,70.,ds);float e1=n(q*5.5+vec2(-uT*.5,uT*.4));vec3 N=normalize(vec3((b-.5)*.10+(c-.5)*.12+(e1-.5)*.10*nr,1.,(n(q*1.1+9.-uT*.14)-.5)*.10+(c-.5)*.10+(e1-.5)*.08*nr));vec3 V=normalize(cameraPosition-p);
float rw=0.;for(int i=0;i<10;i++){if(i>=rn)break;vec2 o=q-rp[i].xy;float g=uT-rp[i].z,l=length(o),x=l-g*1.5;if(abs(x)>1.9)continue;float k=rp[i].w*exp(-x*x*1.5-g*1.15)*smoothstep(0.,.12,g);rw+=k*sin(x*8.5+1.2);N.xz+=o/max(l,.05)*k*cos(x*8.5+1.2)*.42;}N=normalize(N);
vec3 col=mix(shal,deep,smoothstep(.05,2.6,d+(a-.5)*.5));col*=.95+.1*mix(.5,b,nr);col+=shal*.09*smoothstep(.62,.9,c*.6+e1*.4)*nr;
float f=pow(1.-max(dot(N,V),0.),4.);col=mix(col,sky,clamp(f*.95+.03,0.,.66));
float sp=pow(max(dot(reflect(-normalize(sun),N),V),0.),140.);col+=sunC*sp*1.1;
float w=d*3.4-uT*.55+n(q*1.4)*1.5;float line=smoothstep(.80,.97,sin(w*3.14159)*.5+.5)*(1.-smoothstep(.12,1.15,d));float hem=1.-smoothstep(.03,.13+.06*sin(uT*.8+q.x),d);
float fo=clamp(line*.55+hem*.85,0.,1.)*(.55+.6*c);col=mix(col,mix(vec3(1.),sky*1.1,.35+uN*.4),fo*(1.-uN*.35));
col+=mix(vec3(.62,.8,.8),vec3(.2,.34,.5),uN)*(max(rw,0.)*.62+min(rw,0.)*.22);
col+=uD*vec3(.05,.55,.75)*smoothstep(.72,.95,b)*(1.-smoothstep(.2,2.8,d));
float r=length(p-cameraPosition);col=mix(col,fogC,smoothstep(fogN,fogF,r));gl_FragColor=vec4(col,mix(.72,1.,smoothstep(.0,.55,d)));
#include <tonemapping_fragment>
#include <colorspace_fragment>
}` });
  const g = new T.CircleGeometry(170, 48); g.rotateX(-Math.PI / 2); const s = new T.Mesh(g, m); s.position.y = 0; s.name = 'sea'; s.renderOrder = 1; return s;
}

// ---- the sky, with a star for each finished step
export function sky() {
  const m = new T.ShaderMaterial({ side: T.BackSide, depthWrite: false, uniforms: { nt: { value: grain() }, a: { value: new T.Color() }, b: { value: new T.Color() }, c: { value: new T.Color() }, sun: { value: new T.Vector3(0, 1, 0) }, sunC: { value: new T.Color() }, uN: U.night, uT: U.time, uD: U.dream, cl: { value: .4 } },
    vertexShader: 'varying vec3 v;void main(){v=normalize(position);gl_Position=projectionMatrix*mat4(mat3(viewMatrix))*vec4(position,1.);gl_Position.z=gl_Position.w*.99999;}',
    fragmentShader: `varying vec3 v;uniform vec3 a,b,c,sun,sunC;uniform float uN,uT,cl,uD;
float h(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
uniform sampler2D nt;float n(vec2 p){return texture2D(nt,p/64.).r;}
void main(){vec3 d=normalize(v);float y=d.y;if(y<-.06){gl_FragColor=vec4(c,1.);return;}vec3 k=mix(c,b,smoothstep(-.04,.22,y));k=mix(k,a,smoothstep(.16,.75,y));float s=max(dot(d,normalize(sun)),0.);
k+=sunC*(pow(s,9.)*.22+pow(s,60.)*.35);float disc=smoothstep(.99925,.99955,s);float moon=smoothstep(.9988,.9991,s);k=mix(k,mix(sunC*1.7,vec3(1.,.97,.88),uN),mix(disc,moon,uN));
vec2 q=d.xz/(abs(y)+.22);float f=n(q*1.3+uT*.006)*.55+n(q*3.+uT*.01)*.3+n(q*7.)*.15;k=mix(k,mix(vec3(1.),b,.35+.4*uN),smoothstep(.62-cl*.35,.95-cl*.2,f)*smoothstep(.0,.25,y)*(.5-.32*uN));
vec2 st=d.xz/(y+.35)*34.;vec2 id=floor(st);float r=h(id);float tw=.6+.4*sin(uT*(1.+r*2.)+r*40.);k+=vec3(.9,.95,1.)*uN*step(.93,r)*smoothstep(.32,.0,length(fract(st)-.5))*tw*smoothstep(.02,.3,y);
k+=uD*vec3(.1,.5,.45)*smoothstep(.5,.9,n(vec2(q.x*1.5+uT*.03,q.y*.4)))*smoothstep(.05,.5,y)*.8;gl_FragColor=vec4(k,1.);
#include <tonemapping_fragment>
#include <colorspace_fragment>
}` });
  const s = new T.Mesh(new T.SphereGeometry(150, 32, 20), m); s.frustumCulled = false; s.renderOrder = 5; s.name = 'sky'; return s;
}
export function puff(k = 1) { const p = []; for (const [x, y, z, r] of [[0, 0, 0, .8], [.8, -.1, .1, .6], [-.8, -.12, 0, .58], [.3, .35, -.05, .55], [-.35, .28, .1, .5], [1.35, -.22, 0, .36], [-1.3, -.24, .1, .34]]) p.push(blob(r * k, '#FFFFFF', { at: [x * k, y * k, z * k], rough: .1, ao: .1, d: 2, s: [1, .8, .9] })); return p; }
export const cloudM = new T.MeshLambertMaterial({ color: '#fff', emissive: '#dfe9f5', emissiveIntensity: .32 });

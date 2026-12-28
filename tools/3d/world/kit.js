// Small modelling kit: every object is a list of painted parts, merged into one mesh with one shared material.
import * as T from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
export { T };

let seed = 7;
export const reseed = n => { seed = (n % 2147483646) + 1; };
export const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
export const R = (a, b) => a + (b - a) * rnd();
export const pick = a => a[Math.floor(rnd() * a.length)];
export const TAU = Math.PI * 2;
export const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
export const mix = (a, b, t) => a + (b - a) * t;
export const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };

// smooth value noise, for shores, hills and colour patches
const H = (x, y) => { const s = Math.sin(x * 127.1 + y * 311.7) * 43758.5453; return s - Math.floor(s); };
export function noise(x, y) { const i = Math.floor(x), j = Math.floor(y), u = x - i, v = y - j, a = u * u * (3 - 2 * u), b = v * v * (3 - 2 * v); return mix(mix(H(i, j), H(i + 1, j), a), mix(H(i, j + 1), H(i + 1, j + 1), a), b) * 2 - 1; }

const C = new T.Color(), C2 = new T.Color(), M = new T.Matrix4(), Q = new T.Quaternion(), E = new T.Euler(), V = new T.Vector3(), V2 = new T.Vector3();

/** One painted part. o: at, rot, s, ao (dark at the bottom), sway (wind), glow (lights at night), leaf (follows the season), tint (small colour change) */
export function part(geo, color, o = {}) {
  let g = geo.index ? geo.toNonIndexed() : geo.clone();
  for (const k of Object.keys(g.attributes)) if (k !== 'position' && k !== 'normal') g.deleteAttribute(k);
  g.computeBoundingBox(); const b = g.boundingBox, y0 = b.min.y, h = Math.max(.0001, b.max.y - y0), p = g.attributes.position, n = p.count, col = new Float32Array(n * 3), aux = new Float32Array(n * 3), ao = o.ao ?? .24;
  C.set(color); if (o.tint) C.offsetHSL(R(-.012, .012) * o.tint, 0, R(-.04, .04) * o.tint); if (o.top) C2.set(o.top);
  for (let i = 0; i < n; i++) {
    const t = (p.getY(i) - y0) / h, k = 1 - ao * (1 - t) * (1 - t);
    const r = o.top ? mix(C.r, C2.r, t) : C.r, gg = o.top ? mix(C.g, C2.g, t) : C.g, bb = o.top ? mix(C.b, C2.b, t) : C.b;
    col[i * 3] = r * k; col[i * 3 + 1] = gg * k; col[i * 3 + 2] = bb * k;
    aux[i * 3] = (o.sway || 0) * (o.swayAll ? 1 : t); aux[i * 3 + 1] = o.glow || 0; aux[i * 3 + 2] = o.leaf || 0;
  }
  g.setAttribute('color', new T.BufferAttribute(col, 3)); g.setAttribute('aux', new T.BufferAttribute(aux, 3));
  const s = o.s ?? 1; M.compose(V.set(...(o.at || [0, 0, 0])), Q.setFromEuler(E.set(...(o.rot || [0, 0, 0]))), typeof s === 'number' ? V2.set(s, s, s) : V2.set(...s)); g.applyMatrix4(M);
  return g;
}
/** Moves a whole list of parts */
export function put(list, o) { const s = o.s ?? 1; M.compose(new T.Vector3(...(o.at || [0, 0, 0])), new T.Quaternion().setFromEuler(new T.Euler(...(o.rot || [0, 0, 0]))), typeof s === 'number' ? new T.Vector3(s, s, s) : new T.Vector3(...s)); const m = M.clone(); return (Array.isArray(list) ? list.flat(9) : [list]).map(g => g.applyMatrix4(m)); }
export const merge = list => { const g = mergeGeometries(list.flat(9), false); list.flat(9).forEach(x => x.dispose()); return g; };

// ---- shapes
const cache = new Map(), once = (k, f) => { if (!cache.has(k)) cache.set(k, f()); return cache.get(k); };
export const box = (w, h, d, c, o = {}) => part(new RoundedBoxGeometry(w, h, d, o.seg ?? 2, Math.min(o.r ?? .04, w / 2.01, h / 2.01, d / 2.01)), c, o);
export const cyl = (a, b, h, c, o = {}) => part(new T.CylinderGeometry(a, b, h, o.n ?? 18, 1, !!o.open), c, o);
export const cone = (r, h, c, o = {}) => part(new T.ConeGeometry(r, h, o.n ?? 18), c, o);
export const ball = (r, c, o = {}) => part(once('b' + (o.n ?? 16), () => new T.SphereGeometry(1, o.n ?? 16, Math.ceil((o.n ?? 16) * .7))), c, { ...o, s: typeof o.s === 'object' ? o.s.map(v => v * r) : (o.s ?? 1) * r });
export const torus = (r, t, c, o = {}) => part(new T.TorusGeometry(r, t, o.m ?? 8, o.n ?? 28, o.arc ?? TAU), c, o);
export const lathe = (pts, c, o = {}) => part(new T.LatheGeometry(new T.SplineCurve(pts.map(p => new T.Vector2(...p))).getPoints(o.k ?? 22), o.n ?? 28), c, o);
export const turned = (pts, c, o = {}) => part(new T.LatheGeometry(pts.map(p => new T.Vector2(...p)), o.n ?? 24), c, o);
export const tube = (pts, r, c, o = {}) => { const v = pts.map(p => new T.Vector3(...p)), k = v.length === 2 ? new T.LineCurve3(...v) : new T.CatmullRomCurve3(v, !!o.closed), g = new T.TubeGeometry(k, o.k ?? Math.max(1, v.length * 5), r, o.n ?? 8, !!o.closed); if (o.to != null) { const p = g.attributes.position, m = (o.n ?? 8) + 1, q = p.count / m; for (let i = 0; i < q; i++) { const cc = k.getPointAt(i / (q - 1)), f = mix(1, o.to, i / (q - 1)); for (let j = 0; j < m; j++) { const a = i * m + j; p.setXYZ(a, cc.x + (p.getX(a) - cc.x) * f, cc.y + (p.getY(a) - cc.y) * f, cc.z + (p.getZ(a) - cc.z) * f); } } } return part(g, c, o); };
export const extrude = (pts, d, c, o = {}) => { const s = new T.Shape(); pts.forEach((p, i) => p.length === 4 ? s.quadraticCurveTo(...p) : s[i ? 'lineTo' : 'moveTo'](...p)); s.closePath(); return part(new T.ExtrudeGeometry(s, { depth: d, bevelEnabled: (o.b ?? .015) > 0, bevelSize: o.b ?? .015, bevelThickness: o.b ?? .015, bevelSegments: 2, curveSegments: o.k ?? 12 }), c, o); };
/** A soft uneven lump: leaves, clouds, rocks */
export function blob(r, c, o = {}) {
  const g = new T.IcosahedronGeometry(1, o.d ?? 2), p = g.attributes.position, a = o.rough ?? .16, f = o.f ?? 1.7, q = R(0, 90);
  for (let i = 0; i < p.count; i++) { V.fromBufferAttribute(p, i); const k = 1 + a * noise(V.x * f + q, V.y * f + V.z * f * 1.3 + q); p.setXYZ(i, V.x * k, V.y * k, V.z * k); }
  if (o.soft) { g.computeVertexNormals(); const q = g.attributes.normal; for (let i = 0; i < p.count; i++) { V.fromBufferAttribute(p, i).normalize(); V2.fromBufferAttribute(q, i); V.multiplyScalar(1.5).add(V2).normalize(); q.setXYZ(i, V.x, V.y, V.z); } } else if (o.flat) { g.computeVertexNormals(); } else { const nn = g.attributes.normal; for (let i = 0; i < p.count; i++) { V.fromBufferAttribute(p, i).normalize(); nn.setXYZ(i, V.x, V.y, V.z); } }
  return part(g, c, { ...o, s: typeof o.s === 'object' ? o.s.map(v => v * r) : (o.s ?? 1) * r });
}
export const rock = (r, c, o = {}) => blob(r, c, { d: 2, rough: .4, f: 1.25, ao: .35, soft: 1, ...o });

// ---- soft noise in a small picture: one read instead of four hashes per layer
let GR; export function grain() { if (GR) return GR; const N = 512, C = 64, g = new Float32Array(C * C).map((_, i) => { const x = Math.sin(i * 127.1 + 11.7) * 43758.5453; return x - Math.floor(x); }), a = new Uint8Array(N * N), at = (x, y) => g[(y % C) * C + x % C]; for (let j = 0; j < N; j++) for (let i = 0; i < N; i++) { const x = i / N * C, y = j / N * C, X = Math.floor(x), Y = Math.floor(y), u = x - X, v = y - Y, p = u * u * (3 - 2 * u), q = v * v * (3 - 2 * v); a[j * N + i] = 255 * mix(mix(at(X, Y), at(X + 1, Y), p), mix(at(X, Y + 1), at(X + 1, Y + 1), p), q); } GR = new T.DataTexture(a, N, N, T.RedFormat, T.UnsignedByteType); GR.wrapS = GR.wrapT = T.RepeatWrapping; GR.magFilter = T.LinearFilter; GR.minFilter = T.LinearMipmapLinearFilter; GR.generateMipmaps = true; GR.needsUpdate = true; return GR; }

// ---- the shared look: wind, night lights, season, snow, soft edge light
export const U = { time: { value: 0 }, night: { value: 0 }, wind: { value: 1 }, snow: { value: 0 }, wet: { value: 0 }, leafA: { value: new T.Color('#fff') }, leafB: { value: new T.Color('#fff') }, leafK: { value: 0 }, rim: { value: new T.Color('#bcd8ff') }, rimK: { value: .35 }, dream: { value: 0 }, rip: { value: [...Array(10)].map(() => new T.Vector4()) }, ripN: { value: 0 } };
export function skin(m) {
  m.onBeforeCompile = s => {
    Object.assign(s.uniforms, { uT: U.time, uN: U.night, uW: U.wind, uS: U.snow, uA: U.leafA, uB: U.leafB, uK: U.leafK, uR: U.rim, uRK: U.rimK, uD: U.dream, nt: { value: grain() } });
    s.vertexShader = s.vertexShader.replace('#include <common>', `#include <common>
attribute vec3 aux;varying vec3 vAux;varying vec3 vWn;varying vec3 vWp;uniform float uT,uW;`)
      .replace('#include <begin_vertex>', `#include <begin_vertex>
vAux=aux;vec4 w0=modelMatrix*
#ifdef USE_INSTANCING
instanceMatrix*
#endif
vec4(position,1.);
float sw=aux.x*uW;transformed.x+=sw*(sin(uT*1.3+w0.x*.55+w0.z*.4)+.4*sin(uT*3.1+w0.x*1.7+position.y*2.))*.05;transformed.z+=sw*cos(uT*1.1+w0.z*.6)*.035;
vWp=w0.xyz;`)
      .replace('#include <beginnormal_vertex>', `#include <beginnormal_vertex>
vec3 wn=objectNormal;
#ifdef USE_INSTANCING
wn=mat3(instanceMatrix)*wn;
#endif
vWn=normalize(mat3(modelMatrix)*wn);`);
    s.fragmentShader = s.fragmentShader.replace('#include <common>', `#include <common>
varying vec3 vAux;varying vec3 vWn;varying vec3 vWp;uniform float uN,uS,uK,uRK,uT,uD;uniform vec3 uA,uB,uR;
uniform sampler2D nt;float vn(vec2 p){return texture2D(nt,p/64.).r;}`)
      .replace('#include <color_fragment>', `#include <color_fragment>
float lum=dot(diffuseColor.rgb,vec3(.3,.6,.1));
if(vAux.z>.01){vec3 lf=mix(uA,uB,vn(vWp.xz*.7+floor(vWp.y)))*(.45+lum*1.6);diffuseColor.rgb=mix(diffuseColor.rgb,lf,uK*vAux.z);}
diffuseColor.rgb*=.965+.07*vn(vWp.xz*9.+vWp.y*7.);
if(uS>.001){float sn=smoothstep(.35,.75,vWn.y+.25*vn(vWp.xz*3.)-.12)*uS*(1.-vAux.y);diffuseColor.rgb=mix(diffuseColor.rgb,vec3(.70,.78,.90)*(.94+.1*vn(vWp.xz*1.3)),sn);}`)
      .replace('#include <emissivemap_fragment>', `#include <emissivemap_fragment>
totalEmissiveRadiance+=diffuseColor.rgb*vAux.y*(.12+uN*2.1);
vec3 vd=normalize(cameraPosition-vWp);float fr=pow(1.-max(dot(normalize(vWn),vd),0.),3.);totalEmissiveRadiance+=uR*fr*uRK*(.35+.65*max(vWn.y,0.))*(diffuseColor.rgb*.7+.3);
totalEmissiveRadiance+=uD*smoothstep(.45,.9,vAux.z)*.6*diffuseColor.rgb*vec3(.15,.75,.95)*(.6+.4*sin(uT*.8+vWp.x+vWp.z));`);
  };
  m.customProgramCacheKey = () => 'khotwa'; return m;
}
export const clay = skin(new T.MeshLambertMaterial({ vertexColors: true })); // matte: about half the cost per pixel of the standard material
export const shiny = skin(new T.MeshStandardMaterial({ vertexColors: true, roughness: .28, metalness: 0 }));
export const glassM = skin(new T.MeshStandardMaterial({ vertexColors: true, roughness: .12, transparent: true, opacity: .34, depthWrite: false }));

/** Turns { solid, shiny, glass } part lists (or one list) into a group */
export function model(p, name) {
  const g = new T.Group(), set = Array.isArray(p) ? { solid: p } : p;
  for (const [k, m] of [['solid', clay], ['shiny', shiny], ['glass', glassM]]) if (set[k] && set[k].flat(9).length) { const o = new T.Mesh(merge(set[k]), m); o.castShadow = k !== 'glass'; o.receiveShadow = k !== 'glass'; g.add(o); }
  if (name) g.name = name; return g;
}

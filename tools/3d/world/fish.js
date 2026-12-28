// The fish around the islands: ten kinds, one draw call each.
// They are drawn after the sea, tinted by the depth. Their depth is moved to the surface, so land and objects still hide them.
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { T, U, R, reseed, TAU, clamp } from './kit.js';
import { PLACES, HOME, height } from './land.js';

const glsl = c => { const q = new T.Color(c); return `vec3(${q.r.toFixed(4)},${q.g.toFixed(4)},${q.b.toFixed(4)})`; };
const tagged = (g, tag) => { if (g.index) g = g.toNonIndexed(); for (const k of Object.keys(g.attributes)) if (k !== 'position' && k !== 'normal') g.deleteAttribute(k); g.setAttribute('tag', new T.BufferAttribute(new Float32Array(g.attributes.position.count).fill(tag), 1)); return g; };

/** Body from nose to tail. rings: [z, half width, up, down] */
function body(rings, seg = 12, n = 15) {
  const c = new T.CatmullRomCurve3(rings.map(r => new T.Vector3(r[1], r[2], r[3])), false, 'centripetal'), z = new T.CatmullRomCurve3(rings.map(r => new T.Vector3(r[0], 0, 0)), false, 'centripetal'), P = [], I = [];
  for (let i = 0; i <= n; i++) { const a = c.getPoint(i / n), q = z.getPoint(i / n).x; for (let j = 0; j < seg; j++) { const w = j / seg * TAU, s = Math.sin(w); P.push(Math.cos(w) * Math.max(.001, a.x), s * Math.max(.001, s > 0 ? a.y : a.z), q); } }
  for (let i = 0; i < n; i++) for (let j = 0; j < seg; j++) { const a = i * seg + j, b = i * seg + (j + 1) % seg, d = a + seg, e = b + seg; I.push(a, d, b, b, d, e); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(P, 3)); g.setIndex(I); g.computeVertexNormals(); return tagged(g, 0);
}
const flat = pts => { const s = new T.Shape(); s.moveTo(...pts[0]); s.splineThru(pts.slice(1).map(p => new T.Vector2(...p))); s.closePath(); return new T.ShapeGeometry(s, 3); };
/** Upright fin, points as [z, y] */
const fin = pts => tagged(flat(pts).rotateY(-Math.PI / 2), 1);
/** The two side fins, points as [x, z], tilted down */
const sides = (pts, y, tilt) => [1, -1].map(k => { const g = flat(pts).rotateX(Math.PI / 2).rotateZ(-tilt); g.translate(0, y, 0); if (k < 0) { const p = g.attributes.position; for (let i = 0; i < p.count; i++) p.setX(i, -p.getX(i)); } return tagged(g, 1); });
const eyes = (x, y, z, r) => [1, -1].flatMap(k => [tagged(new T.SphereGeometry(r, 8, 6).translate(k * x, y, z), 3), tagged(new T.SphereGeometry(r * .66, 8, 6).translate(k * (x + r * .52), y, z + r * .16), 2)]);
const tail = (h, l, fork) => fin([[-.34, .03], [-.42, h * .55], [-.36 - l, h], [-.36 - l + fork, 0], [-.36 - l, -h], [-.42, -h * .55], [-.34, -.03]]);

// shape, length, how it moves [side to side, wings], colours as GLSL: p is the point on the fish (nose z = .5, tail z = -.5), fn = 1 on a fin
const KINDS = {
  sardine: { len: .62, move: [.12, 0], make: () => [body([[.5, .004, .004, .004], [.4, .035, .05, .05], [.12, .055, .085, .095], [-.2, .035, .055, .06], [-.38, .012, .02, .02]], 10, 11), tail(.13, .16, .1), fin([[.08, .07], [0, .16], [-.08, .07]]), ...eyes(.032, .015, .38, .02)],
    paint: `c=mix(${glsl('#E8F1F3')},${glsl('#2F6F9A')},smoothstep(-.01,.05,p.y));c=mix(c,${glsl('#1F4560')},smoothstep(.016,.01,length(vec2(fract(p.z*9.)-.5,(p.y-.012)*9.)/9.))*step(-.25,p.z)*step(p.z,.3));if(fn>.5)c=${glsl('#7FA6B8')};` },
  clown: { len: .8, move: [.16, 0], make: () => [body([[.5, .006, .006, .006], [.4, .075, .1, .1], [.14, .105, .19, .18], [-.18, .075, .14, .13], [-.38, .03, .06, .06]]), tail(.17, .19, .03), fin([[.24, .14], [.16, .29], [.02, .24], [-.12, .28], [-.25, .1]]), fin([[-.02, -.15], [-.14, -.28], [-.25, -.1]]), ...sides([[.08, .16], [.27, .1], [.24, -.06], [.08, .06]], -.03, .5), ...eyes(.07, .045, .37, .034)],
    paint: `c=${glsl('#F4741B')};float w=1.;for(int i=0;i<3;i++){float a=i==0?.24:i==1?-.02:-.31;w=min(w,abs(p.z-a+p.y*p.y*(i==1?-1.6:.6))-(i==2?.03:.048));}c=mix(c,${glsl('#1E1A1C')},smoothstep(.026,.018,w));c=mix(c,${glsl('#FFF8EE')},smoothstep(.006,-.004,w));if(fn>.5)c=mix(c,${glsl('#1E1A1C')},smoothstep(.2,.26,max(abs(p.y),max(-p.z-.28,abs(p.x)))));` },
  tang: { len: .9, move: [.12, 0], make: () => [body([[.5, .006, .006, .006], [.41, .05, .1, .1], [.12, .075, .23, .22], [-.2, .045, .14, .13], [-.38, .014, .035, .035]]), tail(.2, .18, .08), fin([[.3, .16], [.12, .3], [-.14, .26], [-.3, .06]]), fin([[.1, -.2], [-.08, -.28], [-.3, -.06]]), ...sides([[.05, .18], [.2, .13], [.19, .02], [.05, .1]], -.02, .4), ...eyes(.05, .05, .37, .03)],
    paint: `c=${glsl('#1C62E0')};float e=length(vec2(p.z+.02,(p.y-.05)*1.5));float b=smoothstep(.27,.25,e)*smoothstep(.13,.15,length(vec2(p.z-.02,(p.y-.01)*1.7)));b=max(b,step(p.z,-.02)*smoothstep(.05,.035,abs(p.y-.02)));c=mix(c,${glsl('#0D1840')},b*step(p.z,.26));if(p.z<-.37)c=mix(${glsl('#FFD02E')},${glsl('#12204E')},smoothstep(.14,.17,abs(p.y)));else if(fn>.5)c=mix(${glsl('#1C62E0')},${glsl('#0D1840')},smoothstep(.2,.27,abs(p.y)));` },
  butterfly: { len: .8, move: [.12, 0], make: () => [body([[.52, .006, .01, .01], [.42, .03, .04, .045], [.3, .055, .15, .15], [.04, .07, .27, .26], [-.22, .04, .16, .15], [-.37, .014, .045, .045]]), tail(.12, .13, .0), fin([[.22, .22], [.06, .34], [-.2, .34], [-.32, .08]]), fin([[.05, -.24], [-.14, -.35], [-.32, -.08]]), ...eyes(.045, .05, .33, .03)],
    paint: `c=mix(${glsl('#FFFDF0')},${glsl('#FFC91F')},smoothstep(.28,.02,p.z+p.y*.25));c=mix(c,${glsl('#E99A12')},smoothstep(.01,.004,abs(fract((p.z+p.y)*9.)-.5)*.11)*step(p.z,.2)*(1.-fn)*.7);c=mix(c,${glsl('#17171C')},smoothstep(.042,.034,abs(p.z-.33-p.y*.12)));if(fn>.5)c=mix(${glsl('#FFC91F')},${glsl('#17171C')},smoothstep(.29,.32,abs(p.y))*step(-.36,p.z));` },
  idol: { len: .95, move: [.1, 0], make: () => [body([[.54, .006, .01, .012], [.42, .03, .045, .05], [.28, .055, .19, .17], [.04, .065, .29, .26], [-.2, .035, .16, .15], [-.36, .013, .04, .04]]), tail(.13, .13, .03), fin([[.16, .24], [.02, .5], [-.28, .74], [-.6, .82], [-.26, .58], [-.14, .34], [-.24, .12]]), fin([[.06, -.23], [-.1, -.44], [-.17, -.26], [-.26, -.1]]), ...eyes(.045, .07, .33, .028)],
    paint: `c=mix(${glsl('#FFFDF2')},${glsl('#FFD64A')},smoothstep(.02,-.12,p.z));float b=max(smoothstep(.1,.09,abs(p.z-.23+p.y*.1)),smoothstep(.062,.052,abs(p.z+.18-p.y*.05)));if(p.y>.33)b*=0.;c=mix(c,${glsl('#15151B')},b);c=mix(c,${glsl('#F39A2B')},smoothstep(.45,.47,p.z));if(p.z<-.37&&p.y<.2)c=${glsl('#15151B')};` },
  grouper: { len: 1.35, move: [.12, 0], make: () => [body([[.5, .02, .015, .02], [.42, .075, .075, .09], [.18, .115, .165, .16], [-.14, .08, .125, .11], [-.38, .03, .055, .05]]), tail(.15, .16, -.03), fin([[.22, .14], [.14, .25], [0, .23], [-.16, .24], [-.3, .07]]), fin([[-.06, -.1], [-.18, -.2], [-.28, -.06]]), ...sides([[.09, .2], [.27, .15], [.27, -.02], [.09, .08]], -.05, .55), ...eyes(.075, .065, .36, .028)],
    paint: `c=mix(${glsl('#F0875C')},${glsl('#D23A2A')},smoothstep(-.12,.03,p.y));vec2 g=vec2(p.z*15.,p.y*15.+floor(p.z*15.)*.5),f=fract(g)-.5;c=mix(c,${glsl('#A9DDF5')},smoothstep(.24,.15,length(f+.18*sin(floor(g)*7.)))*(1.-smoothstep(.1,.16,abs(p.x)*fn)));` },
  puffer: { len: .78, move: [.08, 0], make: () => [body([[.46, .02, .02, .02], [.38, .11, .1, .1], [.12, .23, .2, .23], [-.14, .15, .13, .15], [-.36, .035, .035, .035]], 14), tail(.1, .13, -.02), fin([[-.14, .12], [-.24, .24], [-.3, .06]]), ...sides([[.17, .14], [.33, .1], [.33, -.04], [.17, 0]], .0, .25), ...eyes(.13, .09, .31, .05)],
    paint: `c=mix(${glsl('#FFFAEA')},${glsl('#E0B15A')},smoothstep(-.06,.04,p.y));vec2 g=p.zx*12.,f=fract(g)-.5;c=mix(c,${glsl('#7A4A22')},smoothstep(.3,.2,length(f+.22*sin(floor(g).yx*9.)))*smoothstep(.02,.07,p.y)*(1.-fn));if(fn>.5)c=${glsl('#F0C878')};` },
  bream: { len: 1, move: [.13, 0], make: () => [body([[.5, .008, .01, .012], [.41, .05, .09, .075], [.15, .08, .19, .155], [-.18, .05, .115, .1], [-.38, .015, .032, .032]]), tail(.17, .19, .11), fin([[.22, .17], [.1, .26], [-.14, .2], [-.3, .05]]), fin([[-.04, -.12], [-.14, -.19], [-.28, -.05]]), ...sides([[.06, .18], [.2, .1], [.24, -.08], [.06, .1]], -.04, .6), ...eyes(.052, .045, .36, .03)],
    paint: `c=mix(${glsl('#F2F5F2')},${glsl('#8FA7B0')},smoothstep(-.02,.17,p.y));c=mix(c,${glsl('#E8B23A')},smoothstep(.014,.006,abs(fract(p.y*13.)-.5)/13.)*step(p.z,.28)*(1.-fn)*.85);c=mix(c,${glsl('#F2B62C')},smoothstep(.03,.015,abs(p.z-.38+p.y*.3))*smoothstep(.02,.05,p.y));c=mix(c,${glsl('#2B3942')},smoothstep(.03,.022,length(vec2(p.z+.33,p.y))));if(fn>.5)c=mix(${glsl('#8FA7B0')},${glsl('#E8B23A')},.35);` },
  sword: { len: 2.5, move: [.1, 0], make: () => [body([[.66, .001, .001, .001], [.4, .008, .008, .006], [.3, .035, .04, .04], [.1, .06, .08, .08], [-.16, .036, .048, .048], [-.38, .01, .014, .014]], 12, 20), tail(.2, .13, .1), fin([[.16, .07], [.06, .24], [.05, .09], [-.02, .05]]), fin([[-.1, -.05], [-.18, -.13], [-.18, -.04]]), ...sides([[.05, .14], [.17, .02], [.05, .08]], -.04, .5), ...eyes(.034, .012, .27, .016)],
    paint: `c=mix(${glsl('#F6FAFA')},${glsl('#1B3C63')},smoothstep(-.01,.035,p.y));if(fn>.5||p.z>.38)c=${glsl('#16304E')};` },
  ray: { len: 1.9, move: [.0, .3], make: () => {
    const g = new T.SphereGeometry(1, 22, 9), q = g.attributes.position; for (let i = 0; i < q.count; i++) { const x = q.getX(i), y = q.getY(i), z = q.getZ(i), a = Math.abs(x); q.setXYZ(i, x * .56, y * .075 * (1 - a * .82), z * .34 * (1 - a * .62) + .16 - a * a * .24); } g.computeVertexNormals();
    return [tagged(g, 0), tagged(new T.ConeGeometry(.013, .62, 6).rotateX(-Math.PI / 2).translate(0, 0, -.42), 1), ...eyes(.075, .05, .36, .022)]; },
    paint: `vec2 g=p.xz*13.,f=fract(g)-.5;c=mix(${glsl('#28506B')},${glsl('#3F7C93')},smoothstep(.5,.0,abs(p.x)));c=mix(c,${glsl('#F3FAF7')},smoothstep(.2,.12,length(f+.24*sin(floor(g).yx*8.)))*step(-.13,p.z));if(gl_FrontFacing&&nn.y<-.25)c=${glsl('#EEF3F0')};if(fn>.5)c=${glsl('#1D3A4E')};` },
};

// who swims where: kind, how many, around which island, distance from the shore, direction, speed, depth, room between them, start (0 to 1)
const SHOALS = [
  ['sardine', 22, 'home', 1.1, 1, 1.15, .3, [1.3, 2.6], .13], ['tang', 6, 'home', 1.5, -1, .62, .34, [1.4, 1.9], .27], ['clown', 5, 'home', .15, 1, .4, .24, [.8, 1.6], .17], ['bream', 5, 'home', .9, -1, .7, .36, [1.2, 2.2], .06], ['grouper', 2, 'home', .8, 1, .38, .42, [.9, 1.6], .4],
  ['butterfly', 6, 'cove', .3, 1, .45, .26, [1, 1.7], .3], ['clown', 4, 'cove', .1, -1, .4, .22, [.7, 1.4], .12], ['bream', 5, 'wood', .5, 1, .6, .34, [1, 1.9], .1], ['puffer', 2, 'wood', .2, -1, .3, .28, [.8, 1.4], .22],
  ['idol', 5, 'heights', .4, -1, .45, .34, [1, 1.8], .25], ['sardine', 16, 'heights', 1, 1, 1.05, .3, [1.2, 2.3], .6], ['tang', 5, 'gate', .4, 1, .5, .32, [1, 1.7], .2], ['ray', 2, 'home', 2.1, 1, .55, .55, [1.2, 2.6], .22], ['ray', 1, 'gate', 1.2, -1, .5, .5, [.4, 1], .3], ['sword', 1, 'open', 0, 1, 1.7, .2, [.5, .5], .2],
];
const LEAP = { bream: 1.15, tang: .85, sword: 1.7 };
const N = 220;

/** A closed way around an island, always in deep enough water */
function way(land, place, off) {
  const open = place === 'open', c = open ? [0, -11] : place === 'home' ? HOME : PLACES[place], wet = (a, r) => height(land, c[0] + Math.cos(a) * r, c[1] + Math.sin(a) * r) < -.85, r = [];
  for (let i = 0; i < 72; i++) { const a = i / 72 * TAU; let q; if (open) { q = 38; while (q > 12 && wet(a, q)) q -= .3; q += 2.4; } else { q = 4; while (q < 16 && !(wet(a, q) && wet(a, q + .35))) q += .15; } r.push(q); }
  const w = open ? 9 : 2, wide = r.map((_, i) => Math.max(...Array.from({ length: w * 2 + 1 }, (_, j) => r[(i + j - w + 72) % 72]))), soft = wide.map((_, i) => { let s = 0; for (let j = -w; j <= w; j++) s += wide[(i + j + 72) % 72]; return s / (w * 2 + 1); });
  const pts = soft.map((q, i) => { const a = i / 72 * TAU; let k = off; while (k > 0 && !wet(a, q + k)) k -= .15; return new T.Vector3(c[0] + Math.cos(a) * (q + Math.max(0, k)), 0, c[1] + Math.sin(a) * (q + Math.max(0, k))); });
  const curve = new T.CatmullRomCurve3(pts, true), p = curve.getSpacedPoints(N);
  // how far a shoal can spread outwards before the next island gets close
  const free = p.map((a, i) => { const b = p[(i + 1) % N], tx = b.x - a.x, tz = b.z - a.z, l = Math.hypot(tx, tz) || 1; let k = 0; while (k < 3.2 && height(land, a.x + tz / l * (k + .5), a.z - tx / l * (k + .5)) < -.8) k += .2; return k; }), least = free.map((_, i) => Math.min(...Array.from({ length: 17 }, (_, j) => free[(i + j - 8 + free.length) % free.length])));
  return { p, len: curve.getLength(), room: least.map((_, i) => { let q = 0; for (let j = -5; j <= 5; j++) q += least[(i + j + least.length) % least.length]; return q / 11; }) };
}

const VERT = `attribute float tag;attribute vec4 life;varying vec3 vP,vN,vW;varying float vT;uniform float uT;
void main(){vec3 p=position;vP=p;vT=tag;float b=clamp(.42-p.z,0.,1.);p.x+=sin(life.x+p.z*5.5)*life.y*(.08+b*b*1.5);float a=abs(p.x);p.y+=sin(life.x-a*3.2)*life.z*a;
mat4 m=modelMatrix*instanceMatrix;vec4 w=m*vec4(p,1.);vN=normalize(mat3(m)*normal);float under=step(w.y,0.);w.xz+=under*vec2(sin(uT*1.9+w.z*3.),cos(uT*1.6+w.x*3.))*.022;vW=w.xyz;
gl_Position=projectionMatrix*viewMatrix*w;float h=max(w.y,.05+.04*w.y);vec3 d=w.xyz-cameraPosition;if(d.y<-.01&&h>w.y){vec4 s=projectionMatrix*viewMatrix*vec4(cameraPosition+d*((h-cameraPosition.y)/d.y),1.);gl_Position.z=s.z/s.w*gl_Position.w;}}`;
const frag = paint => `varying vec3 vP,vN,vW;varying float vT;uniform float uT,uN,fogN,fogF;uniform vec3 deep,shal,sky,sun,sunC,fogC;uniform sampler2D nt;
void main(){vec3 p=vP,nn=normalize(vN),c=vec3(1.);float fn=(vT>.5&&vT<1.5)?1.:0.;{${paint}}
if(vT>1.5)c=vT>2.5?vec3(.95):vec3(.012);vec3 V=normalize(cameraPosition-vW);if(fn>.5)nn=vec3(0.,1.,0.);else if(dot(nn,V)<0.)nn=-nn;
float l=max(dot(nn,normalize(sun)),0.),dp=max(0.,-vW.y);c*=mix(sky,vec3(1.),.55)*(.42+.2*nn.y)*(1.-uN*.45)+sunC*l*.62*(1.-uN*.5);
float wet=smoothstep(0.,.06,dp);float ca=texture2D(nt,(vW.xz*2.6+vec2(uT*.22,-uT*.17))/64.).r;c+=wet*c*smoothstep(.55,.85,ca)*.45*(1.-uN);
c+=(1.-wet)*pow(max(dot(reflect(-normalize(sun),nn),V),0.),24.)*sunC*.5;
vec3 wa=mix(shal,deep,.45);c=mix(c,wa,wet*(1.-exp(-dp*.85))*.8);float f=pow(1.-max(V.y,0.),4.);float al=mix(1.,(.94-.22*f)*exp(-dp*.22),wet);if(fn>.5)al*=.88;
c=mix(c,fogC,smoothstep(fogN,fogF,length(vW-cameraPosition)));gl_FragColor=vec4(c,al);
#include <tonemapping_fragment>
#include <colorspace_fragment>
}`;

/** Builds every shoal. seaU: the uniforms of the sea, shared so the light always matches. ring(x, z, k) is called when a fish breaks the surface */
export function fish(land, seaU, o = {}) {
  reseed(301); const g = new T.Group(), all = [], sets = {}, shared = Object.fromEntries(['nt', 'deep', 'shal', 'sky', 'sun', 'sunC', 'fogC', 'fogN', 'fogF', 'uT', 'uN'].map(k => [k, seaU[k]])); g.name = 'fish';
  for (const [k, n, place, off, dir, v, y, room, at] of SHOALS) {
    const w = way(land, place, off), S = { w, dir, v, s: at * w.len }, m = n > 3 && o.low ? Math.ceil(n * .55) : n;
    for (let i = 0; i < m; i++) { const f = { k, S, side: R(0, room[0]), wide: room[0], along: R(-.5, .5) * room[1] * (n > 12 ? 1.7 : 1.25), y: -y - R(0, .16), size: KINDS[k].len * R(.88, 1.12), ph: R(0, TAU), sp: R(.8, 1.2), ox: 0, oz: 0, vx: 0, vz: 0, fear: 0, leap: 0, at: new T.Vector3() }; all.push(f); (sets[k] = sets[k] || []).push(f); }
  }
  const mesh = {}; for (const k in sets) {
    const K = KINDS[k], geo = mergeGeometries(K.make(), false), n = sets[k].length, life = new T.InstancedBufferAttribute(new Float32Array(n * 4), 4); life.setUsage(T.DynamicDrawUsage); geo.setAttribute('life', life);
    const m = mesh[k] = new T.InstancedMesh(geo, new T.ShaderMaterial({ transparent: true, side: T.DoubleSide, uniforms: shared, vertexShader: VERT, fragmentShader: frag(K.paint) }), n); m.instanceMatrix.setUsage(T.DynamicDrawUsage); m.frustumCulled = false; m.renderOrder = 2; m.castShadow = m.receiveShadow = false; g.add(m);
  }
  const D = new T.Object3D(); D.rotation.order = 'YXZ'; let next = 6; const shoals = [...new Set(all.map(f => f.S))];
  function step(t, dt, focus) {
    for (const S of shoals) S.s += S.v * S.dir * dt;
    if (dt && (next -= dt) < 0) { next = 7 + Math.random() * 9; const L = all.filter(f => LEAP[f.k] && !f.leap && focus && Math.hypot(f.x - focus.x, f.z - focus.z) < 19); if (L.length) L[Math.floor(Math.random() * L.length)].leap = .001; }
    for (const f of all) {
      const { w, dir } = f.S, u = (((f.S.s + f.along) / w.len % 1 + 1) % 1) * N, i = Math.floor(u), a = w.p[i], b = w.p[(i + 1) % N], q = u - i, tx = (b.x - a.x), tz = (b.z - a.z), l = Math.hypot(tx, tz) || 1, side = Math.min(f.side, (w.room[i] + (w.room[(i + 1) % N] - w.room[i]) * q) * (.55 + .45 * f.side / f.wide)) + Math.sin(t * .31 * f.sp + f.ph) * .16;
      if (f.fear > .01 || Math.abs(f.ox) + Math.abs(f.oz) > .01) { const nx = f.ox + f.vx * dt, nz = f.oz + f.vz * dt; if (f.x !== undefined && height(land, f.x + nx - f.ox, f.z + nz - f.oz) < -.45) { f.ox = nx; f.oz = nz; } else { f.vx = f.vz = 0; } const e = Math.exp(-1.7 * dt), c = Math.exp(-.45 * dt); f.vx *= e; f.vz *= e; f.ox *= c; f.oz *= c; f.fear *= Math.exp(-.9 * dt); }
      const x = a.x + tx * q + tz / l * side + f.ox, z = a.z + tz * q - tx / l * side + f.oz; let y = f.y + Math.sin(t * .5 * f.sp + f.ph * 2) * .05, tip = 0;
      const dx = f.x === undefined ? 0 : x - f.x, dz = f.x === undefined ? 0 : z - f.z, mv = Math.hypot(dx, dz); let want = Math.atan2(tx * dir, tz * dir); if (dt && mv / dt > .15) want = Math.atan2(dx, dz); if (f.yaw === undefined) f.yaw = want; let dy = (want - f.yaw) % TAU; if (dy > Math.PI) dy -= TAU; if (dy < -Math.PI) dy += TAU; f.yaw += dy * Math.min(1, dt * (4 + f.fear * 8)); f.x = x; f.z = z;
      if (f.leap) { const big = f.k === 'sword' ? 1.5 : 1.05, p = f.leap = Math.min(1, f.leap + dt / big), H = LEAP[f.k], y0 = y; y = y0 + (H - y0) * 4 * p * (1 - p); tip = -(1 - 2 * p) * .95; const up = y > 0; if (up !== !!f.up) { f.up = up; o.ring && o.ring(x, z, f.k === 'sword' ? 1.1 : .7); } if (p >= 1) { f.leap = 0; f.up = false; } }
      f.ph2 = (f.ph2 ?? f.ph) + dt * f.sp * (f.k === 'ray' ? 2.1 : f.k === 'sword' ? 5 : 7.5) * (1 + f.fear * 1.8);
      D.position.set(x, y, z); D.rotation.set(tip, f.yaw, clamp(-dy * .5, -.4, .4)); D.scale.setScalar(f.size); D.updateMatrix(); (f.M = f.M || new T.Matrix4()).copy(D.matrix); f.at.copy(D.position); f.bend = KINDS[f.k].move[0] * (1 + f.fear * .5);
    }
  }
  /** Only the fish in the picture are sent to the graphics chip */
  const eye = new T.Frustum(), ball = new T.Sphere(), pv = new T.Matrix4();
  function pack(cam) {
    cam.updateMatrixWorld(); eye.setFromProjectionMatrix(pv.multiplyMatrices(cam.projectionMatrix, cam.matrixWorldInverse)); const near = 1 / Math.tan(cam.fov * Math.PI / 360) * 450;
    for (const k in sets) {
      const m = mesh[k], life = m.geometry.attributes.life; let n = 0;
      for (const f of sets[k]) { ball.center.copy(f.at); ball.radius = f.size * .9 + .15; if (!eye.intersectsSphere(ball) || f.size * near / f.at.distanceTo(cam.position) < 5) continue; m.setMatrixAt(n, f.M); life.setXYZW(n++, f.ph2, f.bend, KINDS[k].move[1], 0); }
      m.count = n; m.visible = n > 0; m.instanceMatrix.needsUpdate = life.needsUpdate = true;
    }
  }
  /** A hand in the water: the fish close by swim away, then come back to their shoal */
  function scare(x, z, k = 1) { for (const f of all) { const dx = f.x - x, dz = f.z - z, d = Math.hypot(dx, dz); if (d < 4 && !f.leap) { const p = (1 - d / 4) * k * 5.5; f.vx += dx / (d || 1) * p; f.vz += dz / (d || 1) * p; f.fear = Math.min(1, f.fear + (1 - d / 4) * k * 1.3); } } }
  step(0, 0); return { g, step, pack, scare, all };
}

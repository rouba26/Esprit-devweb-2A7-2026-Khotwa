// The place: a deep arched window in a lime wall, the roofs of the medina behind it. The companion is the lamp of the room.
import * as T from 'three';
import { clamp, lerp, smooth } from './creature.js';
const V = (x, y, z) => new T.Vector3(x, y, z), PI = Math.PI;
// sky: top, middle, horizon · stars · light on the houses, light from the sky, its strength
export const SKIES = {
  night: ['#0A1330', '#1E3166', '#5C6699', 1, '#53659F', '#6E8BD6', .55], morning: ['#4F7FBE', '#A3C0DE', '#FFD9BC', 0, '#E3D5D3', '#BFD4F2', 1.0],
  day: ['#3A7FC4', '#86BDE4', '#DDEEF2', 0, '#F2EFE6', '#CFE4F7', 1.15], sunset: ['#2A3672', '#A25C86', '#FFB27A', .25, '#D39A8E', '#D59AA8', .8] };
let seed = 7; const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647, R = (a, b) => a + rnd() * (b - a);
const canvas = (w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d'), w, h); const t = new T.CanvasTexture(c); t.wrapS = t.wrapT = T.RepeatWrapping; t.anisotropy = 4; return t; };
export const soft = canvas(128, 128, g => { const r = g.createRadialGradient(64, 64, 0, 64, 64, 64); r.addColorStop(0, 'rgba(255,255,255,1)'); r.addColorStop(.18, 'rgba(255,255,255,.55)'); r.addColorStop(.5, 'rgba(255,255,255,.13)'); r.addColorStop(1, 'rgba(255,255,255,0)'); g.fillStyle = r; g.fillRect(0, 0, 128, 128); });

function plaster() {   // hand-smoothed lime: large soft waves, trowel lines, small pits
  const n = 512, h = new Float32Array(n * n), add = (cx, cy, rx, ry, a, k) => { const m = Math.ceil(Math.max(rx, ry)), c = Math.cos(a), s = Math.sin(a); for (let y = -m; y <= m; y++) for (let x = -m; x <= m; x++) { const u = (x * c + y * s) / rx, v = (-x * s + y * c) / ry, d = u * u + v * v; if (d < 1) h[((cy + y + n * 2) % n | 0) * n + ((cx + x + n * 2) % n | 0)] += k * (1 - d) * (1 - d); } };
  for (let i = 0; i < 90; i++) add(R(0, n) | 0, R(0, n) | 0, R(50, 110), R(24, 60), R(-.6, .6), R(-1, 1) * 1.5); for (let i = 0; i < 420; i++) add(R(0, n) | 0, R(0, n) | 0, R(18, 60), R(2, 6), R(-.7, .7), R(-1, 1) * .5); for (let i = 0; i < 700; i++) add(R(0, n) | 0, R(0, n) | 0, R(1.5, 4), R(1.5, 4), 0, -R(.2, .9));
  const at = (x, y) => h[((y + n) % n) * n + (x + n) % n];
  return canvas(n, n, g => { const im = g.createImageData(n, n); for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) { const dx = at(x + 1, y) - at(x - 1, y), dy = at(x, y + 1) - at(x, y - 1), v = V(-dx * .9, dy * .9, 1).normalize(), i = (y * n + x) * 4; im.data[i] = v.x * 127 + 128; im.data[i + 1] = v.y * 127 + 128; im.data[i + 2] = v.z * 127 + 128; im.data[i + 3] = 255; } g.putImageData(im, 0, 0); });
}
function tiles() {   // zellige: eight-pointed stars, every tile a slightly different glaze
  const n = 512, k = 128, c = { teal: ['#0B7F88', '#12919A', '#087079', '#1A9BA0'], navy: ['#12306A', '#173A7C', '#0F2958'], cream: ['#EFE4CB', '#F6EEDB', '#E6D8BA'], amber: ['#E8932B', '#F0A343', '#D98420'] }, p = a => a[rnd() * a.length | 0];
  const t = canvas(n, n, g => { g.fillStyle = '#C9BFA8'; g.fillRect(0, 0, n, n); const poly = (q, col) => { g.beginPath(); q.forEach(([x, y], i) => g[i ? 'lineTo' : 'moveTo'](x, y)); g.closePath(); g.fillStyle = col; g.fill(); g.strokeStyle = 'rgba(205,195,170,.9)'; g.lineWidth = 2.6; g.stroke(); };
    for (let j = 0; j < 4; j++) for (let i = 0; i < 4; i++) { const x = i * k + k / 2, y = j * k + k / 2, r = k * .5; poly([[x - r, y - r], [x + r, y - r], [x + r, y + r], [x - r, y + r]], p(c.cream)); for (const [a, b] of [[-1, -1], [1, -1], [1, 1], [-1, 1]]) poly([[x + a * r, y + b * r], [x + a * r * .42, y + b * r], [x + a * r, y + b * r * .42]], p(c.navy)); const s = []; for (let q = 0; q < 16; q++) { const a = q * PI / 8 + PI / 8, d = q % 2 ? r * .9 : r * .68; s.push([x + Math.cos(a) * d, y + Math.sin(a) * d]); } poly(s, p(c.teal)); const o = []; for (let q = 0; q < 8; q++) { const a = q * PI / 4 + PI / 8; o.push([x + Math.cos(a) * r * .33, y + Math.sin(a) * r * .33]); } poly(o, p((i + j) % 2 ? c.amber : c.cream)); } });
  t.colorSpace = T.SRGBColorSpace; return t;
}
const arch = (p, w, y0, ys, cw) => { const r = w * 1.03, dx = Math.sqrt(r * r - w * w), a = Math.asin(dx / r); p.moveTo(-w, y0); p.lineTo(-w, ys); p.absarc(0, ys + dx, r, PI + a, -a, true); p.lineTo(w, y0); p.closePath(); return p; };   // a slightly horseshoe arch

export class Place {
  constructor({ low = false } = {}) {
    this.low = low; const g = this.group = new T.Group(); this.lights = []; const nm = plaster(); nm.repeat.set(.36, .36);
    // wall with its opening
    const W = this.W = 1.85, wall = new T.Shape(); wall.moveTo(-13, -5); wall.lineTo(13, -5); wall.lineTo(13, 9); wall.lineTo(-13, 9); wall.closePath(); wall.holes.push(arch(new T.Path(), W, -.02, 1.95));
    this.lime = new T.MeshLambertMaterial({ color: '#6F84BC', normalMap: nm, normalScale: new T.Vector2(.55, .55) }); const wg = new T.ExtrudeGeometry(wall, { depth: 1.45, bevelEnabled: true, bevelSize: .07, bevelThickness: .07, bevelSegments: 5, curveSegments: 56 }); wg.translate(0, 0, -.75); const w = new T.Mesh(wg, this.lime); g.add(w);
    // painted band around the arch
    const band = arch(new T.Shape(), W + .30, -.02, 1.95); band.holes.push(arch(new T.Path(), W + .20, -.02, 1.95)); const b = new T.Mesh(new T.ShapeGeometry(band, 56), new T.MeshStandardMaterial({ color: '#8DB6C4', roughness: .9, polygonOffset: true, polygonOffsetFactor: -2 })); b.position.z = .773; g.add(b);
    // sill: a worn slab of pale stone over a row of tiles
    this.stone = new T.MeshStandardMaterial({ color: '#D9CDB9', roughness: .62, normalMap: nm, normalScale: new T.Vector2(.25, .25) }); const s = new T.Shape(), a = 2.35, z0 = -1.0, z1 = 1.12, c = .1; s.moveTo(-a + c, z0); s.lineTo(a - c, z0); s.quadraticCurveTo(a, z0, a, z0 + c); s.lineTo(a, z1 - c); s.quadraticCurveTo(a, z1, a - c, z1); s.lineTo(-a + c, z1); s.quadraticCurveTo(-a, z1, -a, z1 - c); s.lineTo(-a, z0 + c); s.quadraticCurveTo(-a, z0, -a + c, z0);
    const sg = new T.ExtrudeGeometry(s, { depth: .1, bevelEnabled: true, bevelSize: .03, bevelThickness: .03, bevelSegments: 5, curveSegments: 10 }); sg.rotateX(PI / 2); sg.translate(0, -.03, 0); const sill = new T.Mesh(sg, this.stone); g.add(sill);
    const tt = tiles(); tt.repeat.set(26 / 1.5, 1.5 / 1.5); this.tile = new T.MeshStandardMaterial({ map: tt, roughness: .24, metalness: 0 }); const tl = new T.Mesh(new T.PlaneGeometry(26, 1.5), this.tile); tl.position.set(0, -.92, .79); g.add(tl);
    // sky
    this.sky = { uT: { value: 0 }, uA: { value: new T.Color() }, uB: { value: new T.Color() }, uC: { value: new T.Color() }, uStars: { value: 1 }, uWarm: { value: 0 } };
    const sky = new T.Mesh(new T.PlaneGeometry(70, 46), new T.ShaderMaterial({ depthWrite: false, uniforms: this.sky, vertexShader: 'varying vec2 v; void main(){ v=position.xy; gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.); }', fragmentShader: `varying vec2 v; uniform float uT,uStars,uWarm; uniform vec3 uA,uB,uC;
      float h(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);} float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1,0)),f.x),mix(h(i+vec2(0,1)),h(i+vec2(1,1)),f.x),f.y);}
      void main(){ float y=(v.y+1.)/15.; vec3 c=mix(uC,uB,smoothstep(0.,.45,y)); c=mix(c,uA,smoothstep(.35,1.1,y)); vec2 w=vec2(v.x*.13+uT*.012,v.y*.36); w+=.55*vec2(n(w*2.1),n(w*2.1+7.)); float cl=n(w)*.5+n(w*2.3+3.)*.27+n(w*5.1+9.)*.15+n(w*11.)*.08; c=mix(c,uC*1.04,smoothstep(.5,.82,cl)*smoothstep(1.,.1,y)*.42);
      vec2 g=v*1.7,i=floor(g); float r=h(i); vec2 o=vec2(h(i+3.),h(i+7.))*.7+.15; float d=length(fract(g)-o),tw=.65+.35*sin(uT*(1.+r*2.)+r*40.); float s=step(.62,r)*(smoothstep(.055*r,.0,d)+.16*smoothstep(.2,0.,d)); c+=vec3(.86,.9,1.)*s*tw*uStars*smoothstep(.08,.4,y)*(.45+.55*r);
      vec2 m=v-vec2(3.4,10.2); float moon=smoothstep(.80,.74,length(m)); float bite=smoothstep(.74,.82,length(m-vec2(.42,.2))); float mo=moon*bite; c=mix(c,vec3(1.,.95,.82),mo*uStars); c+=vec3(.45,.5,.7)*exp(-length(m)*.75)*.45*uStars; c+=vec3(.5,.24,.08)*uWarm*exp(-max(v.y+1.,0.)*.35)*.5;
      gl_FragColor=vec4(c,1.);
#include <colorspace_fragment>

      }` })); sky.position.z = -30; sky.renderOrder = 5; g.add(sky);
    this.town(g); this.air(g);
    // lamps
    const L = this.lamp = new T.PointLight('#FFB45E', 8, 12, 1.7); L.position.set(0, .62, .12); g.add(L);
    this.fill = new T.PointLight('#FFB45E', 1, 15, 1.15); this.fill.position.set(-.5, 1.25, 2.9); g.add(this.fill);
    this.moon = new T.DirectionalLight('#7F9BE0', .8); this.moon.position.set(-2.2, 4, -5); g.add(this.moon); this.hemi = new T.HemisphereLight('#7C93CF', '#2A2F55', .5); g.add(this.hemi);
    this.setSky('night');
  }
  town(g) {   // white houses with domes and terraces, windows that light up one by one
    seed = 23; const P = [], N = [], C = [], win = []; const put = (geo, m, c) => { const q = geo.index ? geo.toNonIndexed() : geo; q.applyMatrix4(m); const p = q.attributes.position, n = q.attributes.normal; for (let i = 0; i < p.count; i++) { P.push(p.getX(i), p.getY(i), p.getZ(i)); N.push(n.getX(i), n.getY(i), n.getZ(i)); C.push(c, c, c); } }, M = (x, y, z) => new T.Matrix4().makeTranslation(x, y, z);
    for (let row = 0; row < 4; row++) { const z = -6.5 - row * 3.6, n = 13 + row * 3, span = 9 + row * 3.4; for (let i = 0; i < n; i++) { const w = R(1, 1.9), h = R(.9, 2.1) + (rnd() > .86 ? 1.1 : 0), x = -span + (i + R(.1, .9)) * span * 2 / n, base = -3.6, top = -1.9 + row * .74 + h * .62, d = R(1, 1.6), c = R(.78, 1) - row * .02; put(new T.BoxGeometry(w, top - base, d), M(x, (top + base) / 2, z), c); put(new T.BoxGeometry(w + .06, .07, d + .06), M(x, top + .03, z), c * .9);
      const k = rnd(); if (k > .72) put(new T.SphereGeometry(w * .36, 18, 9, 0, PI * 2, 0, PI / 2), M(x, top + .03, z), c); else if (k > .5) put(new T.BoxGeometry(w * .4, .42, d * .5), M(x + w * .2, top + .22, z), c);
      for (let q = 0; q < 2; q++) if (rnd() > .3 && !(row === 0 && Math.abs(x) > 2.3)) win.push([x + (q - .5) * w * .5, top - R(.35, .5) - (rnd() > .6 ? .55 : 0), z + d / 2 + .02, rnd()]); } }
    put(new T.CylinderGeometry(.34, .36, 5.4, 4, 1).rotateY(PI / 4), M(-4.1, .5, -15.4), .95); put(new T.CylinderGeometry(.2, .22, .8, 8), M(-4.1, 3.5, -15.4), .95); put(new T.ConeGeometry(.26, .5, 8), M(-4.1, 4.15, -15.4), .7);   // the tower of the medina
    const geo = new T.BufferGeometry(); geo.setAttribute('position', new T.Float32BufferAttribute(P, 3)); geo.setAttribute('normal', new T.Float32BufferAttribute(N, 3)); geo.setAttribute('color', new T.Float32BufferAttribute(C, 3));
    this.house = { uC: { value: new T.Color() }, uH: { value: new T.Color() } };
    g.add(new T.Mesh(geo, new T.ShaderMaterial({ vertexColors: true, uniforms: this.house, vertexShader: 'varying vec3 c,n; varying float z,y; void main(){ c=color; n=normal; y=position.y; vec4 m=modelViewMatrix*vec4(position,1.); z=-m.z; gl_Position=projectionMatrix*m; }', fragmentShader: 'varying vec3 c,n; varying float z,y; uniform vec3 uC,uH; void main(){ float l=.42+.34*max(dot(normalize(n),normalize(vec3(-.55,.6,.35))),0.)+.24*max(n.y,0.); vec3 k=uC*c*l*(.72+.28*smoothstep(-3.,1.5,y)); k=mix(k,uH,smoothstep(12.,34.,z)*.62); gl_FragColor=vec4(k,1.);\n#include <colorspace_fragment>\n}' })));
    const wg = new T.InstancedBufferGeometry().copy(new T.PlaneGeometry(.2, .3)); wg.setAttribute('at', new T.InstancedBufferAttribute(new Float32Array(win.flat()), 4)); wg.instanceCount = win.length; this.win = { uOn: { value: .3 }, uT: { value: 0 } };
    const wm = new T.Mesh(wg, new T.ShaderMaterial({ transparent: true, depthWrite: false, uniforms: this.win, vertexShader: 'attribute vec4 at; varying vec2 v; varying float k; void main(){ v=uv; k=at.w; gl_Position=projectionMatrix*modelViewMatrix*vec4(position*1.7+at.xyz,1.); }', fragmentShader: 'varying vec2 v; varying float k; uniform float uOn,uT; void main(){ float on=smoothstep(k-.03,k+.03,uOn); vec2 p=(v-.5)*1.7; float a=step(abs(p.x),.32)*step(-.5,p.y)*(1.-smoothstep(.31,.33,length(vec2(p.x,max(p.y-.12,0.))))); float g=exp(-dot(p,p)*3.6)*.55; float f=.9+.1*sin(uT*2.+k*50.); vec3 c=mix(vec3(.08,.11,.22),vec3(1.,.74,.36)*f,on); float o=mix(a*.5,max(a,g),on); gl_FragColor=vec4(c,o);\n#include <colorspace_fragment>\n}' })); wm.frustumCulled = false; g.add(wm);
  }
  air(g) {
    const pts = (n, f, size, fs) => { const p = new Float32Array(n * 3), q = new Float32Array(n * 4); for (let i = 0; i < n; i++) { p.set(f(i), i * 3); q.set([rnd(), rnd(), rnd(), rnd()], i * 4); } const b = new T.BufferGeometry(); b.setAttribute('position', new T.BufferAttribute(p, 3)); b.setAttribute('q', new T.BufferAttribute(q, 4)); return b; };
    // dust and sparks rising in the light
    seed = 91; this.motes = { uT: { value: 0 }, uC: { value: new T.Color('#FFD28A') }, uUp: { value: .4 }, uA: { value: .5 }, uPx: { value: 1 }, map: { value: soft } }; const n = this.low ? 46 : 90;
    const m = new T.Points(pts(n, () => [R(-1.7, 1.7), R(.05, 3.1), R(-.7, 1.3)]), new T.ShaderMaterial({ transparent: true, depthWrite: false, blending: T.AdditiveBlending, uniforms: this.motes, vertexShader: 'attribute vec4 q; uniform float uT,uUp,uPx; varying float a; void main(){ vec3 p=position; float y=mod(p.y+uT*(.05+q.x*.14)*uUp,3.2); p.y=y; p.x+=sin(uT*(.3+q.y*.5)+q.z*20.)*.16; p.z+=cos(uT*(.25+q.z*.4)+q.x*20.)*.12; a=smoothstep(0.,.35,y)*smoothstep(3.2,2.,y)*(.35+.65*sin(uT*(1.+q.w*2.)+q.x*30.)*.5+.3)*smoothstep(2.3,.3,length(p.xy-vec2(0.,.7))); vec4 v=modelViewMatrix*vec4(p,1.); gl_PointSize=uPx*(8.+q.w*22.)/-v.z; gl_Position=projectionMatrix*v; }', fragmentShader: 'uniform sampler2D map; uniform vec3 uC; uniform float uA; varying float a; void main(){ gl_FragColor=vec4(uC,texture2D(map,gl_PointCoord).a*a*uA); }' })); m.frustumCulled = false; g.add(m);
    // rain outside: it stays outside
    this.rain = { uT: { value: 0 }, uA: { value: 0 } }; const r = new T.Mesh(new T.PlaneGeometry(9, 7), new T.ShaderMaterial({ transparent: true, depthWrite: false, uniforms: this.rain, vertexShader: 'varying vec2 v; void main(){ v=uv; gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.); }', fragmentShader: 'varying vec2 v; uniform float uT,uA; float h(float n){return fract(sin(n)*43758.5);} float l(vec2 p,float n,float s){ p.x+=p.y*.06; float i=floor(p.x*n),r=h(i+s); float y=fract(p.y*1.3+uT*(1.1+r*.7)+r*9.); return smoothstep(.13,.0,abs(fract(p.x*n)-.5))*smoothstep(0.,.02,y)*smoothstep(.16,.02,y)*step(.45,h(i*1.7+s)); } void main(){ float a=l(v,70.,1.)*.5+l(v,120.,5.)*.3+l(v,190.,9.)*.2; gl_FragColor=vec4(.75,.83,1.,a*uA*.62); }' })); r.position.set(0, 1.6, -1.7); g.add(r); this.rainMesh = r;
    // other small lights: they come in and sit close on a hard day
    const fly = 9; this.flies = []; const mat = c => new T.SpriteMaterial({ map: soft, color: c, transparent: true, depthWrite: false, blending: T.AdditiveBlending }); for (let i = 0; i < fly; i++) { const s = new T.Sprite(mat(i % 3 ? '#FFC873' : i % 2 ? '#8FE0D6' : '#FFA6A0')), c = new T.Mesh(new T.SphereGeometry(.02, 12, 8), new T.MeshBasicMaterial({ color: '#FFF6DC' })); s.scale.setScalar(.34); const q = new T.Group(); q.add(s, c); const a = i / fly * PI * 2; q.userData = { away: V(R(-3.4, 3.4), R(1, 3.4), R(-7, -4)), near: [[-.74, .1, .5], [.62, .06, .22], [-.55, .62, .5], [.66, .92, .16], [-.5, 1.3, .1], [.42, .05, .8], [-.98, .06, .3], [.2, 1.62, .05], [-.32, .05, .86]][i], s: R(.5, 1.2), a, k: 0, mat: s.material }; q.userData.near = V(...q.userData.near); g.add(q); this.flies.push(q); }
    // halo of the companion
    const halo = (s, o) => { const q = new T.Sprite(new T.SpriteMaterial({ map: soft, transparent: true, depthWrite: false, blending: T.AdditiveBlending, opacity: o })); q.scale.setScalar(s); q.position.set(0, .62, -.35); g.add(q); return q; }; this.halo = [halo(3.1, .5), halo(6.4, .2)];
    // what you give away: a grain of light
    const sp = new T.Sprite(new T.SpriteMaterial({ map: soft, color: '#FFE2A6', transparent: true, depthWrite: false, depthTest: false, blending: T.AdditiveBlending, opacity: 0 })); sp.scale.setScalar(.5); g.add(sp); this.spark = sp; this.kept = [];
  }
  setSky(name) { const k = this.k = SKIES[name] || SKIES.night, day = name === 'day' || name === 'morning'; this.sky.uA.value.set(k[0]); this.sky.uB.value.set(k[1]); this.sky.uC.value.set(k[2]); this.sky.uStars.value = k[3]; this.house.uC.value.set(k[4]).multiplyScalar(name === 'night' ? .9 : day ? 1.5 : 1.25); this.house.uH.value.set(k[2]); this.moon.color.set(k[5]); this.moon.intensity = k[6] * 1.5; this.hemi.color.set(k[5]); this.hemi.intensity = day ? 1.5 : name === 'sunset' ? 1.15 : 1.05; this.dayK = day ? .45 : name === 'sunset' ? .75 : 1; }
  /** c: colour of the light, s: numbers of the moment */
  step(t, dt, s, c, m) {
    const sk = this.sky; sk.uT.value = this.win.uT.value = t * (m || .15); sk.uWarm.value = s.company * .5; this.win.uOn.value = this.dayK > .6 ? s.windows : s.windows * .22;
    const fl = 1 + (m ? (Math.sin(t * 7.3) + Math.sin(t * 11.9 + 1)) * .012 : 0); this.lamp.color.copy(c); this.lamp.intensity = (2.2 + 8.2 * s.glow) * fl; this.lamp.position.set(s.x * .5, .6 + s.hop * .8, .16); this.fill.color.copy(c); this.fill.intensity = (1.2 + 4.6 * s.glow) * fl;
    const glow = clamp(s.glow, 0, 1.6); this.halo.forEach((h, i) => { h.material.color.copy(c); h.material.opacity = (i ? .26 : .62) * glow * (.6 + .4 * this.dayK); h.position.y = .6 + s.hop; h.scale.setScalar((i ? 7.4 : 3.3) * (.8 + .25 * glow) * s.puff); });
    const mo = this.motes; mo.uT.value += dt * (m || .1); mo.uUp.value = s.rise; mo.uA.value = .25 + .6 * s.glow; mo.uC.value.copy(c).lerp(new T.Color('#fff'), .35); this.rain.uT.value = t * (m ? 1 : 0); this.rain.uA.value = s.rain; this.rainMesh.visible = s.rain > .01;
    this.flies.forEach((f, i) => { const u = f.userData, want = i < Math.round(s.near) ? 1 : 0; u.k = m ? lerp(u.k, want, 1 - Math.exp(-dt * (.55 + u.s * .5))) : want; const k = smooth(0, 1, u.k), w = 1 - k * .82; f.position.lerpVectors(u.away, u.near, k); f.position.x += Math.sin(t * u.s + i) * .34 * w * m; f.position.y += Math.sin(t * u.s * 1.3 + i * 2) * .22 * w * m + Math.sin(k * PI) * .5; u.mat.opacity = (.32 + .5 * k) * (.8 + .2 * Math.sin(t * 2 + i)) * (.4 + .6 * this.dayK) * clamp(.25 + s.company + k); f.visible = u.mat.opacity > .03; });
  }
}

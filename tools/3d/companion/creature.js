// The little light: a soft body lit from the inside. The face is drawn in the shader, so every expression is one set of numbers.
import * as T from 'three';
// each light: its colour, its heart, its edge, then its tone on a hard day and on a bright one
export const COLORS = { honey: ['#FFB23E', '#FFF0B8', '#FF7A1E', '#FF7B3A', '#FFCB4A'], coral: ['#FF8264', '#FFE0C2', '#F2453F', '#EE5540', '#FFA26A'], rose: ['#FF92B0', '#FFE6E4', '#E8507F', '#E45C8C', '#FFB2BC'], lagoon: ['#3CC9C0', '#DDFFF0', '#008C98', '#1A98B4', '#62E4BE'], lilac: ['#A995FF', '#F2E8FF', '#6E55DA', '#7D62E6', '#CFA8FF'], moon: ['#DCE6F5', '#FFFFFF', '#8FA9D6', '#97ADE4', '#FFF0CE'] };
export const FORMS = ['flame', 'fennec', 'sprout', 'moon'], WEARS = ['none', 'chechia', 'jasmine', 'scarf'];
export const lerp = (a, b, k) => a + (b - a) * k, clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x)), smooth = (a, b, x) => { const t = clamp((x - a) / (b - a)); return t * t * (3 - 2 * t); };
const V = (x, y, z) => new T.Vector3(x, y, z), PI = Math.PI;
const ink = '#2A1420';

const VERT = `
uniform float uTime,uSway,uSoft; varying vec3 vP,vN,vV; varying float vTip;
void main(){ vec3 p=position; vTip=smoothstep(.86,1.5,p.y); float k=max(p.y-.8,0.); p.x+=uSway*k*k*1.5; p.z+=sin(uTime*1.3+p.y*2.)*k*k*.12;
 p+=normal*sin(uTime*1.7+p.y*5.+p.x*3.)*.0045*uSoft; vP=position; vN=normalize(normalMatrix*normal); vec4 m=modelViewMatrix*vec4(p,1.); vV=-m.xyz; gl_Position=projectionMatrix*m; }`;
const FRAG = `
precision highp float; uniform vec3 uCol,uCore,uDeep,uRim; uniform float uTime,uGlow,uFace,uBlush,uAlpha; uniform vec2 uLook; uniform vec4 uEye,uBrow,uMouth; varying vec3 vP,vN,vV; varying float vTip;
// uEye: open, upper lid, lid tilt, closed shape (1 happy, -1 resting) · uBrow: height, tilt, strength, size of the eye · uMouth: width, curve, open, height
float hash(vec3 p){p=fract(p*.3183+.1);p*=17.;return fract(p.x*p.y*p.z*(p.x+p.y+p.z));}
float noise(vec3 x){vec3 i=floor(x),f=fract(x);f=f*f*(3.-2.*f);return mix(mix(mix(hash(i),hash(i+vec3(1,0,0)),f.x),mix(hash(i+vec3(0,1,0)),hash(i+vec3(1,1,0)),f.x),f.y),mix(mix(hash(i+vec3(0,0,1)),hash(i+vec3(1,0,1)),f.x),mix(hash(i+vec3(0,1,1)),hash(i+vec3(1,1,1)),f.x),f.y),f.z);}
float aa(float d){float w=fwidth(d)*.8;return 1.-smoothstep(-w,w,d);}
float ell(vec2 p,vec2 r){float k=length(p/r);return (k-1.)*min(r.x,r.y);}
float arc(vec2 p,float w,float c,float t){float x=clamp(p.x,-w,w);float y=c*(1.-x*x/(w*w));return length(vec2(p.x-x,(p.y-y)*(abs(p.x)<w?1./sqrt(1.+pow(2.*c*x/(w*w),2.)):1.)))-t;}
void main(){
 vec3 n=normalize(vN),v=normalize(vV); float f=clamp(dot(n,v),0.,1.);
 float body=step(uFace,1.5)*step(.5,uFace); float heart=mix(.16,exp(-dot(vP.xy-vec2(0.,.36),vP.xy-vec2(0.,.36))*4.6)*smoothstep(.1,1.,f),body);
 float swirl=noise(vP*3.2+vec3(0.,-uTime*.22,uTime*.1))*.6+noise(vP*7.+vec3(uTime*.12))*.4;
 vec3 c=mix(uDeep,uCol,smoothstep(.02,1.02,f*.86+vP.y*.16+.02)); c=mix(c,uCore,clamp(heart*(.52+.6*swirl)*(.40+.72*uGlow),0.,1.)); if(uFace>1.5){ float in_=smoothstep(.075,.02,abs(vP.x)-.075*(1.-vP.y/.62))*smoothstep(.02,.12,vP.y)*smoothstep(.5,.34,vP.y)*step(0.,vP.z); c=mix(c,mix(uDeep,vec3(1.,.42,.40),.35),in_*.72); }
 c=mix(c,mix(uCol,uCore,.45),vTip*.5); c*=.9+.18*swirl;
 float rim=pow(1.-f,2.4); c+=mix(uCol,uDeep,.35)*rim*.42; c+=uRim*pow(1.-f,3.)*smoothstep(-.2,.9,n.y)*.55;   // the body lets light through its edges, the sky touches the top
 vec3 h=normalize(v+normalize(vec3(-.45,.8,.6))); c+=vec3(1.,.97,.9)*pow(max(dot(n,h),0.),70.)*.28;
 c*=.5+.62*uGlow;
 if(body>.5 && vP.z>0.){ vec2 q=vP.xy-uLook*vec2(.062,.045); float side=q.x<0.?-1.:1.; vec2 e=vec2(abs(q.x)-.158,q.y-.565);
  float s=uBrow.w,open=uEye.x; vec2 r=vec2(.061,.084*mix(.35,1.,clamp(open,0.,1.)))*s; vec3 dark=vec3(.105,.035,.055);
  float ck=exp(-dot((vec2(abs(q.x)-.262,q.y-.452))/vec2(.074,.047),(vec2(abs(q.x)-.262,q.y-.452))/vec2(.074,.047))); c=mix(c,mix(uDeep,vec3(1.,.32,.30),.55)*(.62+.5*uGlow),ck*uBlush);
  float shut=1.-smoothstep(.10,.26,open); float ball=aa(ell(e,r))*(1.-shut);
  float lid=e.y-(r.y*(1.-2.*uEye.y))-uEye.z*e.x; ball*=aa(lid);
  vec2 g=e+vec2(-uLook.x*.004*side,-uLook.y*.004);
  vec3 eye=mix(dark,mix(vec3(.42,.16,.08),uDeep*.8,.35),smoothstep(-.01,-r.y*.95,g.y)*.85); eye+=vec3(1.,.72,.38)*.35*exp(-dot((g+vec2(0.,r.y*.62))/vec2(.03,.016),(g+vec2(0.,r.y*.62))/vec2(.03,.016)))*uGlow;
  vec2 l=vec2(q.x-side*.158,e.y); float hi=aa(ell(l-vec2(-.017,.028)*s,vec2(.0185,.022)*s)); float hi2=aa(length(l-vec2(.022,-.024)*s)-.0088*s); eye=mix(eye,vec3(1.),max(hi,hi2*.8));
  c=mix(c,eye,ball);
  float ln=aa(arc(e+vec2(0.,uEye.w*.004),.054*s,.030*uEye.w,.0095)); c=mix(c,dark,ln*shut);
  vec2 b=vec2(abs(q.x)-.158,q.y-.565-.118*s-uBrow.x); b.y-=uBrow.y*b.x; c=mix(c,mix(uDeep,dark,.55),aa(arc(b,.042,.010,.0085))*uBrow.z);
  vec2 m=vec2(q.x,q.y-uMouth.w); float w=uMouth.x,k=uMouth.y; float base=-k;
  if(uMouth.z>.02){ float top=k*0.0; float x=clamp(m.x/w,-1.,1.); float up=mix(0.,.012,uMouth.z)*(1.-x*x), lo=-(.028+.075*uMouth.z)*sqrt(max(1.-x*x,0.)); float d=max(max(m.y-up,lo-m.y),abs(m.x)-w); float in_=aa(d); vec3 mo=mix(vec3(.30,.05,.08),vec3(.95,.38,.36),smoothstep(-.02,.012,-(m.y-lo)+.022+.02*uMouth.z)); c=mix(c,mo,in_*smoothstep(.02,.2,uMouth.z)); }
  float ml=aa(arc(m+vec2(0.,-base),w,base,.0085)); c=mix(c,dark,ml*(1.-smoothstep(.04,.2,uMouth.z)));
 }
 gl_FragColor=vec4(c,uAlpha);
#include <tonemapping_fragment>

 #include <colorspace_fragment>
}`;

/** Body: a soft drop, wider below. tip = [height, bend sideways] */
function bodyGeometry(tip, seg) {
  const g = new T.SphereGeometry(1, seg, Math.round(seg * .8), PI / 2 * 1, PI * 2), p = g.attributes.position;
  for (let i = 0; i < p.count; i++) {
    let x = p.getX(i), y = p.getY(i), z = p.getZ(i); const t = (y + 1) / 2, a = Math.atan2(z, x), r0 = Math.hypot(x, z);
    let r = r0 * (.505 - .115 * smooth(.35, 1, t) + .035 * Math.sin(t * PI)), h = .035 + t * .93; if (t < .16) h = .035 + (.16 * .93) * smooth(-.16, .16, t) * 1.0;
    const k = smooth(.8, 1, t); h += tip[0] * k * k; r *= 1 - .35 * k * Math.min(1, tip[0] * 2.4); const u = tip[0] ? clamp((h - .92) / (tip[0] + .05)) : 0;
    x = Math.cos(a) * r + tip[1] * u * u; z = Math.sin(a) * r * .93; y = h - (tip[2] || 0) * u * u * u; p.setXYZ(i, x, y, z);
  }
  g.computeVertexNormals(); const n = g.attributes.normal, w = seg + 1;   // close the seam of the sphere
  for (let j = 0; j <= Math.round(seg * .8); j++) { const a = j * w, b = a + seg, q = V().fromBufferAttribute(n, a).add(V().fromBufferAttribute(n, b)).normalize(); n.setXYZ(a, q.x, q.y, q.z); n.setXYZ(b, q.x, q.y, q.z); }
  return g;
}
function earGeometry() {
  const g = new T.SphereGeometry(1, 28, 24), p = g.attributes.position;
  for (let i = 0; i < p.count; i++) { const x = p.getX(i), y = p.getY(i), z = p.getZ(i), t = (y + 1) / 2, w = .155 * Math.pow(1 - t, .55) * (1 + t * .9) + .004; p.setXYZ(i, x * w * 1.12, t * .56, (z * .34 - (z > 0 ? .28 * (1 - x * x) * Math.sin(t * PI) : 0)) * w); }
  g.computeVertexNormals(); return g;
}
function leafGeometry() { const g = new T.SphereGeometry(1, 20, 20), p = g.attributes.position; for (let i = 0; i < p.count; i++) { const t = (p.getY(i) + 1) / 2, w = Math.sin(Math.pow(t, .8) * PI) * .085 + .003; p.setXYZ(i, p.getX(i) * w * 1.6, t * .34, p.getZ(i) * .022 + t * t * .09 - Math.abs(p.getX(i)) * -.03 * Math.sin(t * PI)); } g.computeVertexNormals(); return g; }

export class Creature {
  constructor({ low = false } = {}) {
    this.low = low; this.root = new T.Group(); this.rig = new T.Group(); this.root.add(this.rig); this.seg = low ? 64 : 96;
    this.u = { uTime: { value: 0 }, uSway: { value: 0 }, uSoft: { value: 1 }, uCol: { value: new T.Color() }, uCore: { value: new T.Color() }, uDeep: { value: new T.Color() }, uRim: { value: new T.Color('#5B7BC0') }, uGlow: { value: 1 }, uBlush: { value: .5 }, uAlpha: { value: 1 }, uLook: { value: new T.Vector2() }, uEye: { value: new T.Vector4(1, 0, 0, 1) }, uBrow: { value: new T.Vector4(0, 0, 0, 1) }, uMouth: { value: new T.Vector4(.05, .03, 0, .45) } };
    const mat = face => new T.ShaderMaterial({ vertexShader: VERT, fragmentShader: FRAG, uniforms: { ...this.u, uFace: { value: face } } });
    this.skin = mat(1); this.limb = mat(0); this.earM = mat(2); this.body = new T.Mesh(new T.BufferGeometry(), this.skin); this.rig.add(this.body);
    const nub = new T.SphereGeometry(1, 28, 20); this.arms = [-1, 1].map(s => { const g = new T.Group(), m = new T.Mesh(nub, this.limb); m.scale.set(.074, .135, .078); m.position.y = -.085; g.add(m); g.position.set(s * .415, .43, .13); this.rig.add(g); return g; });
    this.feet = [-1, 1].map(s => { const m = new T.Mesh(nub, this.limb); m.scale.set(.118, .07, .16); m.position.set(s * .165, .075, .2); this.root.add(m); return m; });
    this.top = new T.Group(); this.rig.add(this.top); this.extra = new T.Group(); this.rig.add(this.extra);
    this.cloth = []; this.base = [0, 1, 2, 3, 4].map(() => new T.Color()); this.tint = new T.Color('#FF9A3C');
    this.look('honey', 'flame', 'none');
  }
  look(color, form, wear) {
    if (color !== this.color) { this.color = color; (COLORS[color] || COLORS.honey).forEach((c, i) => this.base[i].set(c)); }
    if (form !== this.form) this.shape(form); if (wear !== this.wear || this.placed !== this.form) this.dress(wear);
  }
  shape(form) {
    this.form = form; const tip = { flame: [.40, .17, .05], fennec: [0, 0], sprout: [.03, 0], moon: [.52, .40, .30] }[form] || [.4, .17, .05];
    this.body.geometry.dispose(); this.body.geometry = bodyGeometry(tip, this.seg); this.top.clear(); this.ears = null; this.leaves = null; this.star = null;
    if (form === 'fennec') { const g = earGeometry(); this.ears = [-1, 1].map(s => { const m = new T.Mesh(g, this.earM); m.position.set(s * .235, .79, -.02); m.rotation.set(-.05, s * -.12, s * -.42); this.top.add(m); return m; }); }
    if (form === 'sprout') { const green = this.fabric('#7FB24A', .55), g = leafGeometry(), st = new T.Mesh(new T.CylinderGeometry(.014, .022, .16, 10), green); st.position.y = 1.03; this.top.add(st); this.leaves = [-1, 1].map(s => { const m = new T.Mesh(g, green); m.position.y = 1.09; m.rotation.set(.1, 0, s * -.95); this.top.add(m); return m; }); }
    if (form === 'moon') { const sh = new T.Shape(); for (let i = 0; i < 10; i++) { const a = i * PI / 5 + PI / 2, r = i % 2 ? .036 : .078; sh[i ? 'lineTo' : 'moveTo'](Math.cos(a) * r, Math.sin(a) * r); } const m = new T.Mesh(new T.ExtrudeGeometry(sh, { depth: .02, bevelEnabled: true, bevelSize: .016, bevelThickness: .014, bevelSegments: 4 }), new T.MeshBasicMaterial({ color: '#FFF1BF' })); this.star = new T.Group(); m.position.set(0, -.13, -.01); this.star.add(m); const th = new T.Mesh(new T.CylinderGeometry(.004, .004, .08, 6), m.material); th.position.y = -.035; this.star.add(th); this.star.position.set(.42, 1.14, 0); this.top.add(this.star); }
  }
  fabric(c, glow = .3, map = null) { return new T.ShaderMaterial({ side: T.DoubleSide, uniforms: { c: { value: new T.Color(c) }, g: this.u.uGlow, l: this.u.uCol, k: { value: glow }, map: { value: map }, m: { value: map ? 1 : 0 } }, vertexShader: 'varying vec3 n,v; varying vec2 q; void main(){ q=uv; n=normalize(normalMatrix*normal); vec4 p=modelViewMatrix*vec4(position,1.); v=-p.xyz; gl_Position=projectionMatrix*p; }', fragmentShader: `varying vec3 n,v; varying vec2 q; uniform vec3 c,l; uniform float g,k,m; uniform sampler2D map; void main(){ vec3 a=normalize(n); if(!gl_FrontFacing) a=-a; vec3 b=m>.5?texture2D(map,q).rgb:c; float d=max(dot(a,normalize(vec3(-.4,.75,.6))),0.),up=max(-a.y,0.),f=pow(1.-max(dot(a,normalize(v)),0.),3.); vec3 o=b*(.34+.62*d+k)+b*l*up*g*.9+(b*.5+l*.12)*f*.6; gl_FragColor=vec4(o*(.72+.3*g),1.);\n#include <tonemapping_fragment>\n#include <colorspace_fragment>\n}` }); }
  dress(w) {
    this.wear = w; this.placed = this.form; this.extra.traverse(o => o.geometry && o.geometry.dispose()); this.extra.clear(); this.tassel = null; const f = this.form;
    if (w === 'chechia') {   // the red felt hat of Tunis, worn a little to the side
      const g = new T.Group(), red = this.fabric('#B5202C', .12), hat = new T.Mesh(new T.LatheGeometry([[0, .215], [.12, .215], [.158, .203], [.176, .172], [.186, .09], [.196, 0], [.186, -.012], [.17, 0]].map(p => new T.Vector2(...p)), 48), red); g.add(hat);
      const silk = this.fabric('#1D2D66', .25); this.tassel = new T.Group(); const b = new T.Mesh(new T.SphereGeometry(.022, 14, 10), silk); this.tassel.add(b); for (let i = 0; i < 9; i++) { const a = i / 9 * PI * 2, l = new T.Mesh(new T.CylinderGeometry(.0055, .004, .16, 5), silk); l.position.set(Math.cos(a) * .013, -.09, Math.sin(a) * .013); this.tassel.add(l); } this.tassel.position.set(.175, .19, .05); g.add(this.tassel); const c = new T.Mesh(new T.CylinderGeometry(.005, .005, .18, 6), silk); c.rotation.z = PI / 2; c.position.set(.09, .222, .025); g.add(c);
      const at = { flame: [-.2, .845, .1, .42], fennec: [.015, .915, .05, .07], sprout: [-.215, .83, .1, .46], moon: [-.2, .845, .1, .42] }[f] || [-.2, .845, .1, .42]; g.position.set(at[0], at[1], at[2]); g.rotation.set(.12, 0, at[3]); this.extra.add(g);
    }
    if (w === 'jasmine') {   // a mashmoum of jasmine, behind the ear
      const g = new T.Group(), white = this.fabric('#FFF8EA', .62), green = this.fabric('#6E9E4B', .4), pet = new T.SphereGeometry(1, 12, 8);
      for (let i = 0; i < 17; i++) { const y = 1 - (i / 16) * 1.25, r = Math.sqrt(Math.max(0, 1 - y * y)), a = i * 2.4, d = V(Math.cos(a) * r, y, Math.sin(a) * r), m = new T.Mesh(pet, white); m.scale.set(.02, .043, .02); m.position.copy(d).multiplyScalar(.066); m.quaternion.setFromUnitVectors(V(0, 1, 0), d); g.add(m); }
      const st = new T.Mesh(new T.CylinderGeometry(.013, .008, .17, 8), green); st.position.y = -.12; g.add(st); for (const s of [-1, 1]) { const m = new T.Mesh(pet, green); m.scale.set(.02, .052, .009); m.position.set(s * .035, -.055, .015); m.rotation.z = s * -.8; g.add(m); }
      const at = f === 'fennec' ? [.335, .80, .2] : [.315, .825, .16]; g.position.set(...at); g.rotation.set(.35, 0, -.5); g.scale.setScalar(1.18); this.extra.add(g);
    }
    if (w === 'scarf') {
      const knit = (() => { const c = document.createElement('canvas'); c.width = 256; c.height = 32; const x = c.getContext('2d'); for (let i = 0; i < 16; i++) { x.fillStyle = i % 4 === 3 ? '#F6E7C8' : i % 4 === 1 ? '#0E6F7C' : '#0A5A68'; x.fillRect(i * 16, 0, 16, 32); } x.strokeStyle = 'rgba(0,0,0,.16)'; for (let i = 0; i < 64; i++) { x.beginPath(); x.moveTo(i * 4, 0); x.lineTo(i * 4 + 3, 16); x.lineTo(i * 4, 32); x.stroke(); } const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; t.wrapS = t.wrapT = T.RepeatWrapping; return t; })();
      const m = this.fabric('#fff', .14, knit);
      class Ring extends T.Curve { getPoint(t, o = V()) { const a = t * PI * 2; return o.set(Math.cos(a) * .475, .285 + Math.sin(a * 2 + .4) * .012 - Math.sin(a) * .03, Math.sin(a) * .445); } } const r = new T.Mesh(new T.TubeGeometry(new Ring(), 72, .062, 14, true), m); r.scale.set(1, 1, 1); this.extra.add(r); const uv = r.geometry.attributes.uv; for (let i = 0; i < uv.count; i++) uv.setX(i, uv.getX(i) * 4);
      this.tail = [0, 1].map(i => { const q = new T.Group(), b = new T.Mesh(new T.CapsuleGeometry(.058, .19 - i * .05, 6, 14), m); b.scale.z = .42; b.position.y = -.12; const u = b.geometry.attributes.uv; for (let k = 0; k < u.count; k++) u.setXY(k, u.getY(k) * 1.6, u.getX(k)); q.add(b); q.position.set(.2 + i * .07, .27, .43 - i * .035); q.rotation.set(-.16, 0, .14 + i * .28); this.extra.add(q); return q; });
    } else this.tail = null;
  }
  /** s: the numbers of the moment (see mood.js), t: time in seconds, m: how much it may move (0 with reduced motion) */
  pose(s, t, m) {
    const u = this.u, br = Math.sin(t * s.pulse) * .016 * (m ? 1 : 0), sq = s.squash + br; u.uTime.value = t * (m ? 1 : 0); u.uSoft.value = m;
    const w = clamp(s.shift); u.uCol.value.copy(this.base[0]).lerp(this.tint.copy(this.base[4]).lerp(this.base[3], s.ember), w); u.uCore.value.copy(this.base[1]).lerp(this.tint, w * .32); u.uDeep.value.copy(this.base[2]).lerp(this.tint, w * .6);
    u.uGlow.value = s.glow * (1 + (m ? Math.sin(t * 2.3) * .018 + Math.sin(t * 5.1) * .01 : 0)); u.uBlush.value = s.blush; u.uSway.value = (Math.sin(t * s.beat) * .16 * s.sway + s.tip) * m; u.uLook.value.set(s.lookX, s.lookY);
    u.uEye.value.set(s.open * s.wink, s.lid, s.lidTilt, s.shut); u.uBrow.value.set(s.browY, s.browTilt, s.brow, s.eye); u.uMouth.value.set(s.mouthW, s.smile, s.mouthO, s.mouthY);
    this.root.position.y = s.hop; this.rig.position.y = s.lift; this.rig.scale.set(1 / Math.sqrt(sq) * s.puff, sq * s.puff, 1 / Math.sqrt(sq) * s.puff); this.rig.rotation.set(s.nod - s.lookY * .07, s.lookX * .30 + s.turn, s.lean + Math.sin(t * s.beat) * .045 * s.sway * m);
    this.arms.forEach((a, i) => { const q = i ? 1 : -1, hug = s.hug, wv = (i && s.wave) ? s.wave : 0; a.position.set(q * lerp(.418, .235, hug), lerp(.43, .40, hug) + wv * .06, lerp(.12, .415, hug)); a.rotation.set(lerp(0, -.5, hug), 0, q * (lerp(.34, -.95, hug) + s.arms * 1.5 + wv * (2.1 + Math.sin(t * 9) * .32) + Math.sin(t * s.beat + i * 2) * .07 * s.sway * m)); });
    this.feet.forEach((f, i) => { const k = s.step ? Math.max(0, Math.sin(t * s.beat * 2 + i * PI)) * .07 * s.step : 0; const z = Math.min(1, s.puff); f.position.set((i ? 1 : -1) * .165 * z, .075 * z + k, .2 * z); f.scale.set(.118 * z, .07 * z, .16 * z); });
    if (this.ears) this.ears.forEach((e, i) => { const q = i ? 1 : -1; e.rotation.z = q * (-.42 - s.droop * .75 + Math.sin(t * 1.1 + i) * .03 * m) ; e.rotation.x = -.05 + s.droop * .3; });
    if (this.leaves) this.leaves.forEach((e, i) => { const q = i ? 1 : -1; e.rotation.z = q * (-.95 - s.droop * .75 + Math.sin(t * 1.4 + i * 1.7) * .07 * m + (s.arms || 0) * .3); });
    if (this.star) { this.star.position.x = .42 + u.uSway.value * .2; this.star.rotation.z = Math.sin(t * 1.9) * .22 * m - this.rig.rotation.z; }
    if (this.tassel) this.tassel.rotation.z = Math.sin(t * 2.1) * .16 * s.sway * m - this.rig.rotation.z * 1.4 - (this.form === 'fennec' ? 0 : .42);
    if (this.tail) this.tail.forEach((q, i) => { q.rotation.x = -.16 + Math.sin(t * 1.6 + i) * .06 * m; });
  }
}

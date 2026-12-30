// Surfaces, painted once when the page opens: bark, rock, pebbles, soil, moss and a leafy twig.
// Each tile repeats without a seam. rg: slope, b: height, a: tone.
import { WebGLRenderTarget, Mesh, PlaneGeometry, Scene, OrthographicCamera, ShaderMaterial, RepeatWrapping, LinearFilter, LinearMipmapLinearFilter, NoBlending, CanvasTexture, HalfFloatType, NearestFilter } from 'three';

const NOISE = `precision highp float; varying vec2 vU;
float hh(vec2 i){ vec3 p=fract(vec3(i.xyx)*.1031); p+=dot(p,p.yzx+33.33); return fract((p.x+p.y)*p.z); }
float pn(vec2 p,vec2 per){ vec2 i=floor(p),f=p-i; f=f*f*f*(f*(f*6.-15.)+10.); return mix(mix(hh(mod(i,per)),hh(mod(i+vec2(1.,0.),per)),f.x),mix(hh(mod(i+vec2(0.,1.),per)),hh(mod(i+1.,per)),f.x),f.y); }
float pf(vec2 p,vec2 per){ float a=.5,s=0.; for(int i=0;i<6;i++){ s+=a*pn(p,per); p*=2.; per*=2.; a*=.52; } return s; }
// distance to nearest cell, distance to the edge between cells, cell number, offset from its centre
vec3 cell(vec2 p,vec2 per,out vec2 off){ vec2 i=floor(p),f=p-i; float a=9.,b=9.,id=0.; off=vec2(0.); for(int y=-1;y<=1;y++)for(int x=-1;x<=1;x++){ vec2 g=vec2(x,y),c=mod(i+g,per); vec2 r=g+.12+.76*vec2(hh(c+7.),hh(c+31.))-f; float d=dot(r,r); if(d<a){ b=a; a=d; id=hh(c+77.); off=r; } else if(d<b) b=d; } return vec3(sqrt(a),sqrt(b)-sqrt(a),id); }
`;
const KIND = {
  // long plates split by deep fissures, with fibres running along the trunk
  bark: `vec2 surf(vec2 p){ vec2 o; vec2 w=p+vec2(pf(p*vec2(3.,2.),vec2(3.,2.))-.5,pf(p*vec2(4.,3.)+9.,vec2(4.,3.))-.5)*vec2(.20,.10); float rid=1.-abs(2.*pf(w*vec2(9.,1.),vec2(9.,1.))-1.); rid=smoothstep(.45,1.,rid);
    float r2=1.-abs(2.*pn(w*vec2(17.,3.),vec2(17.,3.))-1.); vec3 c=cell(w*vec2(9.,7.),vec2(9.,7.),o); float split=smoothstep(.0,.16,c.y); float fib=pf(w*vec2(34.,5.),vec2(34.,5.)); float fine=pf(p*vec2(26.),vec2(26.));
    return vec2(.16+(1.-rid)*.34+(1.-r2)*.12+split*.10+fib*.20+fine*.14,pf(p*vec2(5.,2.),vec2(5.,2.))*.5+fine*.5); }`,
  rock: `vec2 surf(vec2 p){ vec2 o; float big=pf(p*3.,vec2(3.)); vec2 w=p+(vec2(pf(p*4.,vec2(4.)),pf(p*4.+2.,vec2(4.)))-.5)*.16; vec3 c=cell(w*3.,vec2(3.),o); float crack=smoothstep(.0,.035,c.y); vec3 c2=cell(w*8.,vec2(8.),o); float chip=smoothstep(.0,.06,c2.y);
    float grit=pf(p*28.,vec2(28.)); float pit=smoothstep(.28,.40,pn(p*46.,vec2(46.))); float lay=abs(fract(big*5.)-.5);
    return vec2(big*.46+crack*.14+chip*.05+grit*.22+pit*.06+lay*.08,.55*pf(p*5.+3.,vec2(5.))+.45*grit); }`,
  // river pebbles of many sizes, worn round
  pebble: `vec2 surf(vec2 p){ vec2 o; float g=pf(p*32.,vec2(32.)); vec2 w=p+(vec2(pf(p*9.,vec2(9.)),pf(p*9.+3.,vec2(9.)))-.5)*.035; float h=pf(p*22.,vec2(22.))*.22,t=.25+g*.2;
    for(int k=0;k<4;k++){ float fk=float(k),m=k==0?23.:k==1?15.:k==2?10.:6.; vec3 c=cell(w*m+fk*.31,vec2(m),o); float an=c.z*39.; o=mat2(cos(an),-sin(an),sin(an),cos(an))*o; o.y*=1.15+.6*fract(c.z*13.); float r=(.26+.20*fract(c.z*7.))-length(o); float on=step(k==3?.62:.32,c.z)*smoothstep(.0,.03,r); float dome=.20+.10*fk+(.20+.05*fk)*sqrt(clamp(r/.34,0.,1.)); if(on>0.&&dome>h){ h=mix(h,dome,on); t=mix(t,.12+.68*fract(c.z*23.)+.25*(g-.5),on); } }
    return vec2(h*.9+g*.08,t); }`,
  // crumbly earth with fallen leaves and bits of stem
  soil: `vec2 surf(vec2 p){ vec2 o; float n=pf(p*7.,vec2(7.)); vec3 c=cell(p*26.,vec2(26.),o); float clod=smoothstep(.0,.5,c.y)*(.3+.7*c.z); float h=n*.42+clod*.20+pf(p*40.,vec2(40.))*.14; float t=n*.5+.1;
    for(int k=0;k<3;k++){ float fk=float(k),m=6.+fk*4.; vec3 l=cell(p*m+fk*.37,vec2(m),o); float an=l.z*43.+fk; vec2 q=mat2(cos(an),-sin(an),sin(an),cos(an))*o; float wd=k==2?.045:.17; float e=1.-abs(q.y)/(wd*(1.-pow(abs(q.x)/.42,2.))+.001); float on=step(abs(q.x),.41)*smoothstep(.0,.18,e)*step(.35,fract(l.z*7.)); float rib=smoothstep(.0,.02,abs(q.y)); h=mix(h,.52+.14*fk*.5+e*.10-.05*(1.-rib)+q.x*.12,on); t=mix(t,.55+.45*fract(l.z*17.)-.14*(1.-rib),on); }
    return vec2(h,t); }`,
  moss: `vec2 surf(vec2 p){ vec2 o; vec3 a=cell(p*9.,vec2(9.),o); vec3 b=cell(p*34.,vec2(34.),o); float cush=1.-smoothstep(.0,.85,a.x); float tuft=1.-smoothstep(.0,.8,b.x); float f=pf(p*52.,vec2(52.)); return vec2(cush*.34+tuft*.34+f*.30,.4*pf(p*5.,vec2(5.))+.3*b.z+.3*f); }`
};
const DEEP = { bark: 3.4, rock: 2.6, pebble: 2.0, soil: 2.6, moss: 2.4 };

export function paint(gl, U, q) {
  const scene = new Scene(), cam = new OrthographicCamera(-1, 1, 1, -1, 0, 1), quad = new Mesh(new PlaneGeometry(2, 2)), size = q.skin; quad.frustumCulled = false; scene.add(quad);
  const aniso = Math.min(q.aniso, gl.capabilities.getMaxAnisotropy());
  const VS = 'varying vec2 vU; void main(){vU=position.xy*.5+.5;gl_Position=vec4(position.xy,0.,1.);}', how = { depthTest: false, depthWrite: false, blending: NoBlending, vertexShader: VS };
  const run = (t, m) => { quad.material = m; gl.setRenderTarget(t); gl.render(scene, cam); };
  // first the heights, then the slopes read back from them
  const flat = new WebGLRenderTarget(size, size, { type: HalfFloatType, wrapS: RepeatWrapping, wrapT: RepeatWrapping, magFilter: NearestFilter, minFilter: NearestFilter, depthBuffer: false });
  const slope = new ShaderMaterial(Object.assign({ uniforms: { t: { value: flat.texture }, k: { value: 1 } }, fragmentShader: `precision highp float; varying vec2 vU; uniform sampler2D t; uniform float k; void main(){ float e=1./${size}.; vec2 a=texture2D(t,vU).xy; float x=texture2D(t,vU+vec2(e,0.)).x-texture2D(t,vU-vec2(e,0.)).x,y=texture2D(t,vU+vec2(0.,e)).x-texture2D(t,vU-vec2(0.,e)).x; vec3 n=normalize(vec3(-vec2(x,y)*.5*k,1.)); gl_FragColor=vec4(n.xy*.5+.5,clamp(a,0.,1.)); }` }, how));
  for (const k in KIND) {
    const t = new WebGLRenderTarget(size, size, { wrapS: RepeatWrapping, wrapT: RepeatWrapping, magFilter: LinearFilter, minFilter: LinearMipmapLinearFilter, generateMipmaps: true, depthBuffer: false, anisotropy: aniso });
    const m = new ShaderMaterial(Object.assign({ fragmentShader: `${NOISE}${KIND[k]} void main(){ gl_FragColor=vec4(surf(vU),0.,1.); }` }, how));
    run(flat, m); slope.uniforms.k.value = DEEP[k] * size / 32; run(t, slope); m.dispose(); U['t' + k].value = t.texture;
  }
  slope.dispose(); flat.dispose();
  gl.setRenderTarget(null); U.ttwig.value = twig(aniso);
}

// a twig drawn leaf by leaf. r: light and veins, g: 1 on leaves, 0 on wood, b: a different tint per leaf
function twig(aniso) {
  const S = 512, c = document.createElement('canvas'); c.width = c.height = S; const x = c.getContext('2d'); let s = 5; const R = () => (s = s * 16807 % 2147483647) / 2147483647;
  const line = (a, b, d, e, w) => { x.strokeStyle = 'rgb(105,0,90)'; x.lineCap = 'round'; x.lineWidth = w; x.beginPath(); x.moveTo(a, b); x.quadraticCurveTo((a + d) / 2 + (R() - .5) * 26, (b + e) / 2, d, e); x.stroke(); };
  const leaf = (px, py, ang, len) => {
    const w = len * (.24 + R() * .06), t = Math.floor(40 + R() * 190), l = 150 + R() * 55, col = v => `rgb(${Math.max(0, Math.min(255, v | 0))},255,${t})`;
    x.save(); x.translate(px, py); x.rotate(ang); const half = k => { x.beginPath(); x.moveTo(0, 0); x.bezierCurveTo(len * .22, k * w * 1.25, len * .62, k * w * 1.1, len, 0); x.closePath(); };
    for (const k of [-1, 1]) { const g = x.createLinearGradient(0, 0, 0, k * w); g.addColorStop(0, col(l * (k > 0 ? .72 : 1.05))); g.addColorStop(1, col(l * (k > 0 ? 1 : .78))); half(k); x.fillStyle = g; x.fill(); }
    x.save(); x.beginPath(); x.moveTo(0, 0); x.bezierCurveTo(len * .22, w * 1.25, len * .62, w * 1.1, len, 0); x.bezierCurveTo(len * .62, -w * 1.1, len * .22, -w * 1.25, 0, 0); x.clip();
    x.strokeStyle = col(l * 1.28); x.lineWidth = 1.1; for (let i = 1; i < 7; i++) for (const k of [-1, 1]) { const a = len * i / 7.6; x.beginPath(); x.moveTo(a, 0); x.quadraticCurveTo(a + len * .07, k * w * .5, a + len * .17, k * w * 1.05); x.stroke(); }
    if (R() < .35) { x.fillStyle = col(l * .45); x.beginPath(); x.arc(len * (.3 + R() * .5), (R() - .5) * w, 1.5 + R() * 3, 0, 7); x.fill(); }
    x.restore(); x.strokeStyle = col(l * 1.4); x.lineWidth = 2; x.beginPath(); x.moveTo(-5, 0); x.lineTo(len * .94, 0); x.stroke(); x.restore();
  };
  const arm = (a, b, ang, len, n, size) => {
    const d = a + Math.cos(ang) * len, e = b + Math.sin(ang) * len; line(a, b, d, e, 4.5);
    for (let i = 1; i <= n; i++) { const u = i / n, k = i % 2 ? 1 : -1; leaf(a + (d - a) * u, b + (e - b) * u, ang + k * (.95 - u * .45 + (R() - .5) * .3), size * (.85 + R() * .35)); }
    leaf(d, e, ang + (R() - .5) * .3, size * 1.1);
  };
  const U = -Math.PI / 2; arm(256, 380, U - .95, 120, 5, 82); arm(256, 350, U + .9, 125, 5, 82); arm(256, 270, U - .7, 95, 4, 76); arm(256, 240, U + .75, 90, 4, 76); arm(256, 508, U, 380, 7, 80);
  const t = new CanvasTexture(c); t.premultiplyAlpha = true; t.anisotropy = aniso; t.minFilter = LinearMipmapLinearFilter; return t;
}

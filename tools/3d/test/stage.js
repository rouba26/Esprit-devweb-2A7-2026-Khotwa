// Pictures for the rest of the page, taken in the same valley. Run: npm run stills
import * as T from 'three';
import '../src/light.js';
import { buildWorld, cx, hop, ground } from '../src/world.js';
import { paint } from '../src/skin.js';
import { COMMON } from '../src/glsl.js';
const V = v => ({ value: v }), save = (n, c, q = .86) => new Promise(f => c.toBlob(async b => { await fetch('/save?n=' + n, { method: 'POST', body: b }); f(); }, 'image/webp', q));
const want = new URLSearchParams(location.search).get('only'), on = n => !want || want.split(',').some(w => n.startsWith(w));

// ---- whole views ----
const VIEW = {
  lake: { eye: [cx(-136) - 1, 2.6, -128], look: [cx(-150) - 4, 2.2, -175], fov: 46, dawn: 1, pow: 0, light: [0, -20, -400], hide: ['wisps', 'sparks', 'stone', 'leaf', 'bark'] },
  path: { eye: [cx(-22) - 1.5, 7.6, -18.2], look: [cx(-44) + .5, .4, -44], fov: 44, dawn: .86, pow: .9, light: z => [cx(z), hop(z), z], at: -31.4, hide: [], pins: [-30, -36, -45, -57] },
  lantern: { eye: [cx(-131) + 2.4, 1.25, -128], look: [cx(-131) + .2, .95, -140], fov: 40, dawn: .37, pow: .9, light: [cx(-131), .62, -133.4], hide: ['orb', 'stone', 'sparks', 'ribbon'], lantern: true },
  shore: { eye: [cx(-84) - 4.5, 2.5, -80], look: [cx(-104) - 13, 3.4, -112], fov: 44, dawn: .93, pow: 0, light: [0, -20, -400], hide: ['orb', 'wisps', 'sparks', 'ribbon', 'dust'] },
  dusk: { eye: [cx(-84) - 4.5, 2.5, -80], look: [cx(-104) - 13, 3.4, -112], fov: 44, dawn: .3, pow: 0, light: [0, -20, -400], hide: ['orb', 'wisps', 'sparks', 'ribbon', 'dust'] },
  // three windows: a light on the next stone, lights that keep each other company, a path in full sun
  first: { eye: [cx(-21) + .5, 1.75, -18.5], look: [cx(-30), .55, -30], fov: 40, dawn: .3, pow: 1.25, light: [cx(-27), 1.0, -27], hide: ['wisps', 'sparks', 'ribbon'] },
  company: { eye: [cx(-70) + .4, 1.9, -66], look: [cx(-82), 1.7, -82], fov: 44, dawn: .5, pow: 1.2, light: [cx(-75), 1.3, -75], crowd: 1, hide: ['ribbon'] },
  sunny: { eye: [cx(-92) + .8, 2.6, -88], look: [cx(-108) - 1.5, 1.7, -108], fov: 46, dawn: .95, pow: .5, light: [cx(-99), 1.0, -99], hide: ['wisps', 'sparks', 'ribbon', 'dust'] },
  // the same corner of the meadow, asleep and awake
  asleep: { eye: [cx(-58) - 3.9, 1.5, -56.6], look: [cx(-61) - 5.6, .98, -61], fov: 34, dawn: 0, pow: .0, light: [0, -20, 200], hide: ['wisps', 'sparks', 'ribbon', 'orb', 'dust'] },
  awake: { eye: [cx(-58) - 3.9, 1.5, -56.6], look: [cx(-61) - 5.6, .98, -61], fov: 34, dawn: 0, pow: 1.7, light: [cx(-61) - 5.0, 1.75, -63.2], crowd: .35, hide: ['wisps', 'sparks', 'ribbon', 'orb', 'dust'] },
  circle: { eye: [cx(-76) + 1.0, 3.1, -68], look: [cx(-79) - 2.6, 1.0, -79], fov: 46, dawn: 0, pow: 1.5, light: [cx(-79) - 5.6, 1.25, -78.6], crowd: .9, hide: ['orb', 'wisps', 'sparks', 'ribbon', 'stone'] }
};
function lantern(U) {
  const g = new T.CylinderGeometry(.30, .235, .62, 4, 6, true); g.rotateY(Math.PI / 4); const grp = new T.Group();
  const f = `varying vec3 q; varying vec2 vQ; void main(){ vec2 Q=vec2(fract(vQ.x),vQ.y); float x=abs(Q.x-.5)*2.; float d=length(vec2((Q.x-.5)*.9,(vQ.y-.26)*1.05)); float glow=exp(-d*3.3); float fib=fbm(vQ*vec2(24.,90.))*.5+fbm(vQ*vec2(9.,7.))*.5; float rib=smoothstep(.90,.96,x)+smoothstep(.955,.975,vQ.y)+smoothstep(.045,.025,vQ.y); vec3 c=mix(vec3(.85,.22,.035),vec3(2.6,1.55,.62),glow)*(.25+1.5*glow)*(.72+.5*fib); c=mix(c,vec3(.05,.022,.010),clamp(rib,0.,1.)); gl_FragColor=finish(c,1.); }`;
  const m = new T.ShaderMaterial({ vertexShader: 'varying vec3 q; varying vec2 vQ; void main(){q=position;vQ=vec2(uv.x*4.,uv.y);gl_Position=projectionMatrix*viewMatrix*modelMatrix*vec4(position,1.);}', fragmentShader: COMMON + f, uniforms: U, side: T.DoubleSide });
  const body = new T.Mesh(g, m); body.position.y = .40; grp.add(body);
  const wood = new T.ShaderMaterial({ vertexShader: 'varying vec3 q; void main(){q=(modelMatrix*vec4(position,1.)).xyz;gl_Position=projectionMatrix*viewMatrix*vec4(q,1.);}', fragmentShader: COMMON + 'varying vec3 q; void main(){ gM=0.; vec3 n=normalize(cross(dFdx(q),dFdy(q))); vec3 c=vec3(.11,.065,.035)*(.5+fbm(q.xz*vec2(9.,60.))); c=lit(q,n,c,.0,.2)*.35+c*vec3(.5,.22,.08)*step(.5,n.y); gl_FragColor=finish(c,1.); }', uniforms: U });
  for (const z of [-.2, 0, .2]) { const b = new T.Mesh(new T.BoxGeometry(.86, .055, .17), wood); b.position.set(0, .055, z); grp.add(b); }
  return grp;
}
async function view(name, v, W, H, tag) {
  const c = document.createElement('canvas'); c.style.cssText = `width:${W}px;height:${H}px;position:absolute;left:0;top:0`; document.body.appendChild(c); let extra;
  const L = await new Promise((ok, no) => { const l = KhotwaLight.create(c, { tier: 'high', keep: true, fixed: true, onFail: () => no('fail'), onReady: () => setTimeout(() => ok(l)), stage(cam, U, scene, eye) {
    const tall = W < H; cam.position.set(...(tall && v.eyeT || v.eye)); eye.copy(cam.position); cam.up.set(0, 1, 0); cam.lookAt(...(tall && v.lookT || v.look)); cam.fov = v.fov + (tall ? 16 : 0); cam.aspect = W / H; cam.updateProjectionMatrix();
    U.uDawn.value = v.dawn; U.uForm.value = 0; U.uCrowd.value = v.crowd || 0; U.uPow.value = v.pow; U.uL.value.set(...(typeof v.light === 'function' ? v.light(v.at) : v.light)); U.uSize.value = 5.2;
    scene.userData.mark.visible = false; if (v.lantern && !extra) { extra = lantern(U); extra.position.set(v.light[0], 0, v.light[2]); extra.rotation.y = .5; extra.traverse(o => { o.frustumCulled = false; }); scene.add(extra); scene.updateMatrixWorld(true); }
    scene.children.forEach(m => m.layers.set(v.hide.includes(m.material && m.material.name) ? 5 : 0));
    v.cam = cam;
  } }); });
  L.snap(.5, 22); L.snap(.5, 22.1); await save(name + tag, c); if (v.pins) await say(name + tag + ' pins ' + JSON.stringify(v.pins.map(z => { const p = new T.Vector3(cx(z), .25, z).project(v.cam); return [+((p.x + 1) * 50).toFixed(1), +((1 - p.y) * 50).toFixed(1)]; })));
  L.stop && L.stop(); c.getContext('webgl2').getExtension('WEBGL_lose_context').loseContext(); c.remove();
}

// ---- cut-outs with a transparent background ----
async function cuts() {
  const W = 1400, c = document.createElement('canvas'), gl = new T.WebGLRenderer({ canvas: c, antialias: true, alpha: true, premultipliedAlpha: true, preserveDrawingBuffer: true }); gl.outputColorSpace = T.LinearSRGBColorSpace; gl.toneMapping = T.NoToneMapping; gl.setClearColor(0, 0);
  const q = { high: true, direct: true, skin: 1024, aniso: 8, stone: 90, grass: 40000, flowers: 4200, leaves: 8, mist: 0, wisps: 10, sparks: 10, dust: 10, mark: 10 };
  const U = { uTime: V(12), uPow: V(0), uDawn: V(1), uClip: V(0), uPulseT: V(9), uCrowd: V(0), uL: V(new T.Vector3(0, -50, 500)), uPulse: V(new T.Vector3(0, -99, 0)), uPx: V(900), uForm: V(0), uMark: V(new T.Vector3()), uScale: V(24), uSize: V(5), tR: V(null), uRes: V(new T.Vector2(1, 1)), uMir: V(0), uGrow: V(1) };
  { const d = new Uint8Array(65536); for (let i = 0, s = 9; i < d.length; i++) { s = (s * 16807) % 2147483647; d[i] = s / 2147483647 * 255; } const t = new T.DataTexture(d, 256, 256, T.RedFormat); t.wrapS = t.wrapT = T.RepeatWrapping; t.minFilter = t.magFilter = T.LinearFilter; t.needsUpdate = true; U.tN = V(t); }
  for (const k of ['bark', 'rock', 'pebble', 'soil', 'moss', 'twig']) U['t' + k] = V(null); paint(gl, U, q);
  const w = buildWorld(q, U), scene = new T.Scene(); scene.add(w.scene); scene.updateMatrixWorld(true);
  w.scene.traverse(m => { const s = m.material; if (!s) return; s.fragmentShader = s.fragmentShader.replace(/if\(vF\.a>\.985\)\{[^}]*\}/g, '').replace(/mix\((.*?),vF\.rgb,vF\.a\)/g, 'mix($1,vF.rgb,vF.a*.0)').replace('lit(vec3 p', 'lit(vec3 p');
    if (s.name === 'bark' || s.name === 'leaf' || s.name === 'stone') s.fragmentShader = s.fragmentShader.replace('(1.-.4*m);', '2.6;c+=alb*vec3(.95,.86,.70)*max(dot(n,normalize(vec3(.45,.75,.6))),0.)*1.5;'); if (s.name === 'stone') s.fragmentShader = s.fragmentShader.replace('gM=vW.x;', 'if(vStep<.5) discard; gM=vW.x;'); if (s.name === 'leaf') s.vertexShader = s.vertexShader.replace('uniform float uTime', 'uniform float uGrow,uTime').replace(/float g=smoothstep\(.*?\+\.02\);/, 'float g=smoothstep(.0,1.,uGrow*1.5-aR.y*.5);'); if (s.name === 'grass' || s.name === 'flower') s.vertexShader = s.vertexShader.replace('*smoothstep(.9,2.8,distance(b.xz,cameraPosition.xz))', '').replace('s*=smoothstep(1.4,4.,distance(b.xz,cameraPosition.xz));', ''); });
  const cam = new T.PerspectiveCamera(30, 1, .1, 400);
  const shoot = async (n, W, H, eye, look, fov, near, far, names, chunk) => { gl.setSize(W, H, false); cam.fov = fov; cam.aspect = W / H; cam.near = near; cam.far = far; cam.position.set(...eye); cam.lookAt(...look); cam.updateProjectionMatrix(); cam.updateMatrixWorld(); w.scene.children.forEach(m => { m.visible = names.includes(m.material.name); if (chunk && m.visible) m.visible = chunk(m); }); gl.setRenderTarget(null); gl.clear(); gl.render(scene, cam); await save(n, c, .88); };
  if (on('tree')) { const z = -134, k = w.chunks, y = 5.0, X = cx(z) - (-13) * -1 + 0; await say('lake tree near ' + JSON.stringify(w.scene.userData.trees && w.scene.userData.trees[7]));
    const t = w.scene.userData.trees[7]; for (const [n, g] of [['tree-1', 0], ['tree-2', .36], ['tree-3', 1]]) { U.uGrow.value = g; await shoot(n, 1300, 1200, [t[0] - 2.4, 4.4, t[2] + 24], [t[0] - 2.4, 5.4, t[2]], 32, 10, 34, ['bark', 'leaf']); } U.uGrow.value = 1; }
  if (on('stone')) { let i = 0; U.uClip.value = 1; for (const n of [7, 9, 16]) { const z = -3 * n, x = cx(z); await shoot('stone-' + ++i, 1240, 700, [x, 1.75, z + 5.2], [x, .13, z], 20, 3.9, 6.6, ['stone']); } }
  if (on('bank')) { const z = -121; for (const [n, zz] of [['bank-1', -88], ['bank-2', -60]]) { const x = cx(zz) - 6.0; await shoot(n, 2200, 620, [x + 6, 1.35, zz], [x, 1.02, zz], 26, 2.0, 7.5, ['grass', 'flower', 'terrain']); } }
  if (on('branch')) { const t = w.scene.userData.trees[4]; await shoot('branch', 1300, 900, [t[0] - 3, 5.4, t[2] + 11], [t[0] - 3, 7.0, t[2]], 36, 4, 16, ['bark', 'leaf']); }
}
window.stage = async () => { for (const n in VIEW) if (on(n)) { await view(n, VIEW[n], 2000, 1125, ''); await view(n, VIEW[n], 900, 1350, '-tall'); } if (['tree', 'stone', 'bank', 'branch'].some(on)) await cuts(); };

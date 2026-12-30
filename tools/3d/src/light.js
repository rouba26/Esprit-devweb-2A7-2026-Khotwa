// "The light you carry": camera, light and picture. window.KhotwaLight.create(canvas, options)
// Everything on screen is a function of the scroll position, plus wind, water and where the visitor points.
import { WebGLRenderer, Scene, PerspectiveCamera, Mesh, PlaneGeometry, ShaderMaterial, WebGLRenderTarget, HalfFloatType, LinearFilter, Vector2, Vector3, Matrix4, OrthographicCamera, AdditiveBlending, NoBlending, NoToneMapping, LinearSRGBColorSpace, DataTexture, RedFormat, RepeatWrapping } from 'three';
import { buildWorld, cx, hop, ss, LAST_STEP } from './world.js';
import { paint } from './skin.js';
import { FS, DOWN, UP, LAST } from './glsl.js';

const LEVELS = {
  high: { high: true, direct: false, skin: 1024, aniso: 8, stone: 52, grass: 26000, flowers: 2600, leaves: 7, mist: 9, wisps: 420, sparks: 900, dust: 700, mark: 10000, dpr: 1.5, mirror: .5 },
  mid: { high: true, direct: true, skin: 512, aniso: 4, stone: 32, grass: 10000, flowers: 1300, leaves: 5, mist: 0, wisps: 300, sparks: 700, dust: 400, mark: 7000, dpr: 1.25, mirror: 0 },
  low: { high: false, direct: true, skin: 512, aniso: 2, stone: 24, grass: 6500, flowers: 800, leaves: 5, mist: 0, wisps: 200, sparks: 420, dust: 220, mark: 6000, dpr: 1.35, mirror: 0 }
};
// p: scroll, s: how far the light has travelled (metres), back/side/up: camera around it, ax/ay/az: what it looks at, sh: subject shift on wide screens
//          p     s     back  side   up   ax    ay    az   fov   sh
const KEYS = [
  [0.00,  40.5,  6.2,  1.3,  1.15, 0.0,  1.15,  6,  42, .34],
  [0.12,  47.0,  5.6,  0.6,  1.00, 0.0,  1.15,  6,  44, .32],
  [0.33,  61.5,  9.8,  1.4,  3.60, 0.0,  1.30,  9,  46, .24],
  [0.49,  76.5,  5.6,  2.4,  0.80, -.3,  1.45,  6,  48, .22],
  [0.62,  92.0,  6.8, -1.6,  1.50, 0.0,  1.90,  9,  50, .22],
  [0.75, 112.0,  8.2,  0.6,  2.60, 0.0,  3.00, 14,  50, .10],
  [0.87, 126.0, 12.0,  0.0,  2.30, 0.0,  9.50, 60,  50, .22],
  [1.00, 126.0, 15.0,  0.0,  3.20, 0.0, 10.50, 60,  48, .24]
];
function track(p) { // monotone cubic through the keys: no overshoot, no stops
  let i = 0; while (i < KEYS.length - 2 && p > KEYS[i + 1][0]) i++;
  const a = KEYS[i], b = KEYS[i + 1], h = b[0] - a[0], t = Math.min(1, Math.max(0, (p - a[0]) / h)), t2 = t * t, t3 = t2 * t, out = [];
  const sl = (j, c) => (KEYS[j + 1][c] - KEYS[j][c]) / (KEYS[j + 1][0] - KEYS[j][0]);
  const m = (j, c) => { if (j === 0) return sl(0, c); if (j === KEYS.length - 1) return 0; const x = sl(j - 1, c), y = sl(j, c); return x * y <= 0 ? 0 : 2 * x * y / (x + y); };
  for (let c = 1; c < a.length; c++) out.push(a[c] * (2 * t3 - 3 * t2 + 1) + m(i, c) * h * (t3 - 2 * t2 + t) + b[c] * (3 * t2 - 2 * t3) + m(i + 1, c) * h * (t3 - t2));
  return out;
}

// the graphics chip decides the level: laptops often run the browser on the small built-in one
function pick(o) {
  const c = document.createElement('canvas').getContext('webgl2'); if (!c) throw new Error('no WebGL2');
  const e = c.getExtension('WEBGL_debug_renderer_info'), n = e ? String(c.getParameter(e.UNMASKED_RENDERER_WEBGL)) : '', x = c.getExtension('WEBGL_lose_context'); x && x.loseContext();
  if (!o.fixed && /swiftshader|llvmpipe|basic render|software/i.test(n)) throw new Error('no graphics chip');
  return !o.fixed && o.tier === 'high' && /intel(?!.*arc)|uhd|iris|mali|adreno|powervr|radeon\(tm\) graphics|vega \d/i.test(n) ? 'mid' : o.tier;
}

function create(canvas, o) {
  const side = o.rtl ? -1 : 1; // Arabic: the page turns the canvas around, so the mark is built reversed to read right
  const q = Object.assign({ side }, LEVELS[pick(o)] || LEVELS.low), wide = () => canvas.clientWidth / canvas.clientHeight;
  const gl = new WebGLRenderer({ canvas, antialias: q.direct, alpha: false, stencil: false, powerPreference: 'high-performance', preserveDrawingBuffer: !!o.keep });
  gl.outputColorSpace = LinearSRGBColorSpace; gl.toneMapping = NoToneMapping; gl.autoClear = false; gl.setClearColor(0x000b16, 1);
  const V = v => ({ value: v });
  const U = { uTime: V(0), uPow: V(0), uDawn: V(0), uClip: V(0), uPulseT: V(9), uCrowd: V(0), uL: V(new Vector3()), uPulse: V(new Vector3(0, -99, 0)), uPx: V(900), uForm: V(0), uMark: V(new Vector3()), uScale: V(24), uSize: V(5.2), tR: V(null), uRes: V(new Vector2(1, 1)), uMir: V(q.mirror ? 1 : 0) };
  { const d = new Uint8Array(65536); for (let i = 0, s = 9; i < d.length; i++) { s = (s * 16807) % 2147483647; d[i] = s / 2147483647 * 255; } const t = new DataTexture(d, 256, 256, RedFormat); t.wrapS = t.wrapT = RepeatWrapping; t.minFilter = t.magFilter = LinearFilter; t.needsUpdate = true; U.tN = V(t); }
  for (const k of ['bark', 'rock', 'pebble', 'soil', 'moss', 'twig']) U['t' + k] = V(null); paint(gl, U, q);
  const world = buildWorld(q, U), scene = new Scene(); scene.add(world.scene); scene.matrixWorldAutoUpdate = false; scene.updateMatrixWorld(true);
  const cam = new PerspectiveCamera(45, 1, .08, 420), mir = new PerspectiveCamera(); mir.matrixAutoUpdate = false; mir.matrixWorldAutoUpdate = false;
  const FLIP = new Matrix4().makeScale(1, -1, 1);

  // ---- picture: scene in HDR, soft bloom, one grade ----
  const quad = new Mesh(new PlaneGeometry(2, 2)), qs = new Scene(), qc = new OrthographicCamera(-1, 1, 1, -1, 0, 1); quad.frustumCulled = false; qs.add(quad);
  const pass = (f, u, add) => new ShaderMaterial({ vertexShader: FS, fragmentShader: f, uniforms: u, depthTest: false, depthWrite: false, transparent: !!add, blending: add ? AdditiveBlending : NoBlending });
  const down = pass(DOWN, { t: V(null), px: V(new Vector2()), first: V(0) }), up = pass(UP, { t: V(null), px: V(new Vector2()), k: V(1) }, true), last = pass(LAST, Object.assign({}, U, { t: V(null), tB: V(null), uB: V(.34) }));
  const rt = (w, h, s) => new WebGLRenderTarget(Math.max(2, w | 0), Math.max(2, h | 0), { type: HalfFloatType, minFilter: LinearFilter, magFilter: LinearFilter, depthBuffer: !!s, samples: s > 1 ? s : 0 });
  let main = null, mirror = null, chain = [];
  const blit = (m, target) => { quad.material = m; gl.setRenderTarget(target); gl.render(qs, qc); };

  let ratio = Math.min(window.devicePixelRatio || 1, q.dpr), W = 0, H = 0, soft = 1; // soft: how much the resolution was lowered for this device
  function resize() {
    const w = Math.max(1, canvas.clientWidth), h = Math.max(1, canvas.clientHeight); W = w; H = h;
    gl.setPixelRatio(ratio * soft); gl.setSize(w, h, false);
    const pw = Math.round(w * ratio * soft), ph = Math.round(h * ratio * soft); U.uRes.value.set(pw, ph);
    if (!q.direct) {
      [main, mirror, ...chain].forEach(t => t && t.dispose()); main = rt(pw, ph, 4); chain = []; for (let i = 1; i <= 5; i++) chain.push(rt(pw >> i, ph >> i));
      if (q.mirror) { mirror = rt(pw * q.mirror, ph * q.mirror, 1); U.tR.value = mirror.texture; }
    }
  }

  // ---- state ----
  let goal = o.at || 0, now = goal, time = 0, born = o.intro ? 0 : 1, running = false, raf = 0, prev = 0, dead = false, ready = false;
  const aim = new Vector2(), hand = new Vector2(), target = new Vector3(), eye = new Vector3(), look = new Vector3(), tmp = new Vector3();
  function place() {
    const p = now, k = track(p), z = -k[0], a = wide(), tall = a < .85, mid = a < 1.25;
    const rise = ss(.79, .95, p), form = ss(.75, .97, p), dawn = ss(.57, .92, p); // the light rises, the mark forms, morning comes
    U.uDawn.value = dawn; U.uForm.value = form; U.uCrowd.value = ss(.12, .36, p) * (1 - .5 * dawn);
    U.uScale.value = tall ? 17 : mid ? 21 : 25; U.uMark.value.set(cx(-126) * .4 + (tall || mid ? 0 : 0), tall ? 20 : mid ? 19 : 18.5, -172);
    const l = U.uL.value; l.set(cx(z), hop(z), z);
    const free = 1 - rise; l.x += (hand.x * 1.15 + Math.sin(time * .9) * .05) * free; l.y += (Math.max(-.35, hand.y * .8) + Math.sin(time * 1.4) * .06) * free;
    if (rise > 0) { target.set(U.uMark.value.x + side * LAST_STEP[0] * U.uScale.value, U.uMark.value.y + LAST_STEP[1] * U.uScale.value, U.uMark.value.z + .6); const e = rise; tmp.copy(l).lerp(target, e); tmp.x += Math.sin(e * Math.PI) * 5; tmp.y += Math.sin(e * Math.PI) * -1.5; l.copy(tmp); }
    U.uPow.value = (o.intro ? 1 - Math.pow(1 - born, 3) : 1) * (1 + .5 * rise); U.uSize.value = 5.2 + rise * 9;
    // camera
    const back = k[1] * (tall ? 1.32 : mid ? 1.15 : 1), ez = z + back, near = 1 - ss(.82, .90, p);
    eye.set(cx(ez) * .55 + cx(z) * .45 + k[2] * (tall ? .6 : 1), k[3] + (tall ? .25 : 0), ez);
    look.set(cx(z - k[6]) * .5 + cx(z) * .5 + k[4], k[5], z - k[6]);
    if (near < 1) look.x = look.x * near + U.uMark.value.x * (1 - near), eye.x = eye.x * near + U.uMark.value.x * (1 - near);
    eye.x += hand.x * .22 + Math.sin(time * .21) * .06; eye.y = Math.max(.32, eye.y + hand.y * .10 + Math.sin(time * .27) * .035);
    cam.position.copy(eye); cam.up.set(Math.sin(p * 9) * .018, 1, 0); cam.lookAt(look);
    cam.fov = tall ? k[7] + 14 : mid ? k[7] + 7 : k[7]; cam.aspect = a; cam.updateProjectionMatrix();
    const shx = tall || mid ? 0 : o.rtl ? k[8] * (1 + .42 * rise) : k[8], shy = tall ? .20 : mid ? .16 : 0; cam.projectionMatrix.elements[8] = -shx; cam.projectionMatrix.elements[9] = -shy; cam.projectionMatrixInverse.copy(cam.projectionMatrix).invert();
    if (o.stage) o.stage(cam, U, world.scene, eye); // the still pictures further down the page are taken with this
    cam.updateMatrixWorld(); U.uPx.value = H * ratio * soft / (2 * Math.tan(cam.fov * Math.PI / 360));
    for (const [m, a0, b0] of world.chunks) m.visible = b0 < eye.z + 1 && a0 > eye.z - (q.high ? 95 : 70);
    world.scene.userData.mark.visible = form > 0; world.scene.userData.ribbons.forEach(m => { m.visible = rise < .02; });
    U.uTime.value = time;
  }
  function draw() {
    place(); const ud = world.scene.userData;
    if (q.direct) { gl.setRenderTarget(null); gl.clear(); gl.render(scene, cam); return; }
    if (q.mirror) {
      mir.matrixWorld.multiplyMatrices(FLIP, cam.matrixWorld); mir.matrixWorldInverse.copy(mir.matrixWorld).invert(); mir.projectionMatrix.copy(cam.projectionMatrix); mir.projectionMatrixInverse.copy(cam.projectionMatrixInverse);
      const px = U.uPx.value; U.uPx.value = px * q.mirror; U.uClip.value = 1; ud.water.visible = false; if (ud.mist) ud.mist.visible = false;
      gl.setRenderTarget(mirror); gl.clear(); gl.render(scene, mir); U.uPx.value = px; U.uClip.value = 0; ud.water.visible = true; if (ud.mist) ud.mist.visible = true;
    }
    gl.setRenderTarget(main); gl.clear(); gl.render(scene, cam);
    let src = main; chain.forEach((c, i) => { down.uniforms.t.value = src.texture; down.uniforms.px.value.set(.5 / src.width, .5 / src.height); down.uniforms.first.value = i ? 0 : 1; blit(down, c); src = c; });
    for (let i = chain.length - 1; i > 0; i--) { up.uniforms.t.value = chain[i].texture; up.uniforms.px.value.set(1 / chain[i].width, 1 / chain[i].height); up.uniforms.k.value = .85; blit(up, chain[i - 1]); }
    last.uniforms.t.value = main.texture; last.uniforms.tB.value = chain[0].texture; blit(last, null);
  }

  // ---- slower devices: lower the cost once, never flicker back up ----
  let ema = 0, count = 0, stage = 0; // [what, value, only if a frame takes longer than this]
  const steps = q.direct ? [['g', .6, .0178], ['s', .84, .0195], ['g', .35, .028], ['s', .7, .036], ['s', .55, .05]] : [['s', .85, .0215], ['m', 0, .0215], ['g', .6, .0215], ['s', .7, .03], ['s', .55, .05]];
  const thin = f => world.scene.children.forEach(m => { if (m.material.name === 'grass') { m.userData.n = m.userData.n || m.geometry.instanceCount; m.geometry.instanceCount = m.userData.n * f | 0; } });
  function adapt(dt) {
    if (o.fixed || dt > .25 || (o.busy && o.busy())) return; ema = ema ? ema * .94 + dt * .06 : dt; if (++count < 50 || stage >= steps.length || ema < steps[stage][2]) return;
    const [k, v] = steps[stage++]; if (k === 's') { soft = v; resize(); } else if (k === 'g') thin(v); else { q.mirror = 0; U.uMir.value = 0; } count = 0; ema = 0;
  }
  // the light touches a stone every 3 metres (see hop in world.js); not while it jumps far ahead or has left the path
  let stone = null;
  function touch() {
    const m = track(now)[0] / 3, s = Math.floor(m), was = stone; stone = s;
    if (was !== null && s !== was && now < .79 && Math.abs(m - Math.round(m)) < .2) o.onStone && o.onStone();
  }
  function tick(ms) {
    raf = running ? requestAnimationFrame(tick) : 0; const dt = (ms - prev) / 1000 || 0; prev = ms; if (ready) adapt(dt); const d = Math.min(dt, .05);
    time += d; if (born < 1) born = Math.min(1, born + d / 2.6); U.uPulseT.value += d;
    now += (goal - now) * (1 - Math.exp(-Math.min(dt, .3) * 6)); if (Math.abs(goal - now) < 1e-5) now = goal;
    hand.x += (aim.x - hand.x) * (1 - Math.exp(-d * 3.2)); hand.y += (aim.y - hand.y) * (1 - Math.exp(-d * 3.2));
    draw(); touch();
  }
  function start() { if (running || dead || !ready) return; running = true; count = 0; ema = 0; prev = performance.now(); raf = requestAnimationFrame(tick); }
  function stop() { running = false; cancelAnimationFrame(raf); }
  function fail() { if (dead) return; dead = true; stop(); o.onFail && o.onFail(); }
  canvas.addEventListener('webglcontextlost', e => { e.preventDefault(); fail(); });

  resize(); place(); world.scene.userData.mark.visible = true;
  // compile in the background so the page stays responsive, then show the first picture
  const wait = gl.compileAsync ? gl.compileAsync(scene, cam) : Promise.resolve();
  wait.then(() => { if (dead) return; if (gl.getContext().isContextLost()) return fail(); draw(); ready = true; o.onReady && o.onReady(); }).catch(fail);

  return {
    setProgress(p) { goal = p; }, resize() { if (dead) return; if (canvas.clientWidth !== W || canvas.clientHeight !== H) { ratio = Math.min(window.devicePixelRatio || 1, q.dpr); resize(); if (ready && !running) draw(); } },
    point(x, y) { aim.set(x, y); }, start, stop,
    // a tap sends a ring of light through the valley
    pulse() { U.uPulse.value.copy(U.uL.value); U.uPulseT.value = 0; },
    // test handle: exact position, no smoothing
    snap(p, t) { goal = now = p; born = 1; if (t !== undefined) time = t; draw(); const i = gl.info; return { calls: i.render.calls, tris: i.render.triangles, leaves: world.scene.userData.leaves, soft, stage, mirror: q.mirror, size: [gl.domElement.width, gl.domElement.height] }; },
    parts: world.scene.children,
    stats() { return { ema, soft, stage, mirror: q.mirror }; }, gpu() { const g = gl.getContext(), e = g.getExtension('WEBGL_debug_renderer_info'); return e ? g.getParameter(e.UNMASKED_RENDERER_WEBGL) : ''; }
  };
}
window.KhotwaLight = { create };

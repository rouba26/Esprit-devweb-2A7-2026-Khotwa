// The candle on the hall shelf of the dashboard, that leads to the Calm corner. The same candle as in tools/3d/calm/table.js, in daylight, without its flame
// (the flame is drawn in views/frontoffice/user/_candle.php). node test/still.mjs x ../companion/candle : picture in test/out/candle.webp, and where the wick ends (WICK x, y)
import { T, model, torus, turned, tube, ball, reseed } from '../world/kit.js';
const W = 560, H = 760;
window.stage = async () => {
  reseed(12); const g = new T.Group(), HI = 1.72, wax = '#F4E6CB';
  g.add(model([turned([[0, .03], [.42, .03], [.6, .05], [.7, .14], [.74, .2], [.7, .2], [.6, .11], [.4, .085], [0, .08]], '#0E6670', { n: 64 }), torus(.13, .035, '#0E6670', { at: [.84, .15, 0], n: 36 }), torus(.72, .02, '#E8A640', { at: [0, .2, 0], rot: [Math.PI / 2, 0, 0], n: 64 })]));
  g.add(model([turned([[.325, .08], [.318, .5], [.309, 1.2], [.302, HI - .03], [.31, HI + .012], [.296, HI + .04], [.262, HI + .034], [.23, HI + .004], [.12, HI - .022], [0, HI - .03]], wax, { n: 64 }),
    // wax that ran down and set: half sunk in the candle, thinner on the way, a soft drop at the end
    ...[[.62, .5], [1.75, .74], [2.5, .26], [4.1, .4]].flatMap(([a, h]) => { const k = .292, x = Math.cos(a) * k, z = Math.sin(a) * k; return [tube([[x, HI + .012, z], [x * 1.015, HI - h * .5, z * 1.015], [x * 1.03, HI - h, z * 1.03]], .03, wax, { to: .7, n: 12, k: 20 }), ball(.032, wax, { at: [x * 1.03, HI - h, z * 1.03], s: [1, 1.5, 1], n: 20 }), ball(.044, wax, { at: [x, HI + .004, z], s: [1.25, .75, 1.25], n: 20 })]; }),
    tube([[0, HI - .03, 0], [.004, HI + .06, 0], [.022, HI + .13, .004], [.05, HI + .168, .008]], .0135, '#2A1C14')]));
  const pool = new T.Mesh(new T.CircleGeometry(.235, 40), new T.MeshBasicMaterial({ color: '#F6C877' })); pool.rotation.x = -Math.PI / 2; pool.position.y = HI + .003; g.add(pool);
  const r = new T.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true }); r.toneMapping = T.NeutralToneMapping; r.toneMappingExposure = 1.02; r.shadowMap.enabled = true; r.shadowMap.type = T.PCFSoftShadowMap; r.setPixelRatio(2); r.setSize(W, H, false);
  const s = new T.Scene(), l = new T.DirectionalLight('#FFF1D6', 2.9); l.position.set(-3, 5, 4); l.castShadow = true; l.shadow.mapSize.set(2048, 2048); Object.assign(l.shadow.camera, { left: -3, right: 3, top: 4, bottom: -2 }); l.shadow.bias = -.0006; l.shadow.normalBias = .02;
  s.add(l, new T.HemisphereLight('#E4F1FF', '#C9B08F', 1.7), g);
  const cam = new T.PerspectiveCamera(16, W / H, .1, 80); cam.position.set(.1, 2.3, 9.2); cam.lookAt(.1, .95, 0); r.render(s, cam);
  const q = new T.Vector3(.05, HI + .168, .008).project(cam); await say('WICK ' + ((q.x + 1) * W).toFixed(1) + ' ' + ((1 - q.y) * H).toFixed(1));
  const b = await new Promise(k => r.domElement.toBlob(k, 'image/webp', .95)); await fetch('/save?n=candle', { method: 'POST', body: b });
};

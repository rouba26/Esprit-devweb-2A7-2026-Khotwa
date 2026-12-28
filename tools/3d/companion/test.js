// Pictures of the companion, for looking at it: node companion/pics.mjs
import { Stage } from './stage.js';
window.stage = async () => {
  const jobs = __JOBS__;
  for (const j of jobs) {
    const c = document.createElement('canvas'), s = new Stage(c, { manual: true, keep: true, dpr: 1 }); s.look(j.c || 'honey', j.f || 'flame', j.w || 'none'); s.sky(j.sky || 'night'); s.setMood(j.m || 0, j.feel); s.size(j.W || 1500, j.H || 800, j.at || .66, j.up || .5); s.jump(); s.next = { blink: 1e9, look: 1e9, act: 1e9 }; s.pose = 1; s.ptr = j.look || [0, 0];
    const n = j.t || 40; if (j.do) for (const f of [].concat(j.do)) s[f](j.arg); for (let i = 0; i < n; i++) { s.seen = s.t; s.frame(.05); }
    if (j.time) { const t0 = performance.now(); for (let i = 0; i < 60; i++) s.frame(.016); const gl = s.r.getContext(); gl.readPixels(0, 0, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(4)); await say(j.n + ' ' + ((performance.now() - t0) / 60).toFixed(1) + ' ms, calls ' + s.r.info.render.calls + ', triangles ' + s.r.info.render.triangles); s.frame(.016); }
    const b = await new Promise(r => c.toBlob(r, 'image/webp', .92)); await fetch('/save?n=' + j.n, { method: 'POST', body: b }); s.r.dispose(); s.r.forceContextLoss();
  }
};

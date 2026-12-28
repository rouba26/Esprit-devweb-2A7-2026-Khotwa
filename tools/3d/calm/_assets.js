import { Table } from './table.js';
window.stage = async () => { const cv = document.createElement('canvas'); document.body.append(cv); const t = new Table(cv, {}); t.dpr = 1; const sv = async n => { t.r.shadowMap.needsUpdate = true; t.draw(); t.r.render(t.scene, t.cam); const b = await new Promise(q => cv.toBlob(q, 'image/webp', .86)); await fetch('/save?n=calm-a-' + n, { method: 'POST', body: b }); };
  t.size(1400, 860, .5, .5); t.look('front', .01); for (let i = 0; i < 40; i++) t.step(.05); await sv('off'); t.light_(1, 1); for (let i = 0; i < 90; i++) t.step(.05); await sv('lit');
  t.can.visible = false; t.still = true; t.size(1600, 1000, .5, .5); t.eye = [[0, 7.4, 1.301], [0, 0, 1.3]]; t.eyeGoal = t.eye; t.move = 1; for (let i = 0; i < 9; i++) t.step(.05); await sv('table'); };

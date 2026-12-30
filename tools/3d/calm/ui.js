// The ten minute escape: one candle, five minutes for a real thing, five minutes to play, and a gentle end. Nothing is sent or saved on the server.
import { Table } from './table.js';
import { bubbles } from './play/bubbles.js';
import { sand } from './play/sand.js';
import { studio } from './play/studio.js';
import { mind } from './play/mind.js';
import { sounds } from './play/sounds.js';
import { clamp, hand } from './play/kit.js';
const root = document.querySelector('[data-ep]'), $ = (s, r = root) => r.querySelector(s), $$ = (s, r = root) => [...r.querySelectorAll(s)], PLAY = { bubbles, sand, studio, mind }, KEY = 'khotwa-escape', FIVE = 300;
if (root) start();
function start() {
  const D = JSON.parse($('[data-ep-data]').textContent), rtl = document.documentElement.dir === 'rtl', reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, low = window.KH_TIER !== 'high', view = $('[data-view]'), said = $('[data-said]'), clock = $('[data-clock]'), spots = $('[data-spots]'), box = $('[data-play]'), wide = () => innerWidth > 900;
  const S = { step: 'off', t1: 0, t2: 0, act: '', toy: '', told: 0 }; let table = null, game = null, lit = false, breath = null, tipT = null, tipN = 0, kept = null, feel = '', busy = false;
  const NIL = new Proxy({}, { get: (t, k) => k === 'strike' ? (a, b) => { a?.(); b?.(); } : k === 'spot' || k === 'wick' ? () => null : () => {} }); let T = NIL;
  const say = t => { said.textContent = ''; setTimeout(() => { said.textContent = t; }, 60); }, left = k => Math.max(0, Math.ceil((S[k] - Date.now()) / 1000));
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify({ ...S, at: Date.now() })); } catch { /* private window */ } }, forget = () => { try { sessionStorage.removeItem(KEY); } catch { /* private window */ } };

  // ---- the table in 3D; without it, a picture and the same buttons
  try { if (window.WebGL2RenderingContext) table = new Table($('[data-canvas]'), { low, still: reduce, rtl }); } catch (e) { table = null; }
  if (table) {
    T = table; root.classList.add('is-3d'); window.__table = table; const place = () => { const w = view.clientWidth, h = view.clientHeight; if (!w || !h) return; const at = w > 900 ? Math.min(.72, .685 + Math.max(0, 1280 - w) * .0001) : .5; T.size(w, h, rtl && w > 900 ? 1 - at : at, w > 900 ? .5 : .63, w > 900 ? h : Math.min(h, Math.max(600, innerHeight - 92))); pins(); };
    new ResizeObserver(place).observe(view); T.look('front', .01); T.step?.(.01); place(); let seen = true; const run = () => T.run(seen && !document.hidden && !game); T.go = run; new IntersectionObserver(e => { seen = e[0].isIntersecting; run(); }).observe(view); document.addEventListener('visibilitychange', run); run();
    let px = null; view.addEventListener('pointermove', e => { if (px != null) T.wind(clamp((e.clientX - px) * .012, -.3, .3)); px = e.clientX; }, { passive: true });
    $('[data-canvas]').addEventListener('webglcontextlost', e => { e.preventDefault(); T.run(false); T = NIL; table = null; root.classList.remove('is-3d'); root.classList.add('is-flat'); pins(); });
  } else { root.classList.add('is-flat'); $('[data-toy][data-k=sand]').parentNode.remove(); }   // the sand needs the graphics chip

  // ---- buttons that lie exactly on the things of the table
  function pins() {
    const px = v => v.toFixed(1) + 'px', put = (b, r) => { b.style.cssText = r ? `left:${px(r.x)};top:${px(r.y)};width:${px(r.w)};height:${px(r.h)}` : ''; }; put($('[data-wick]'), T.wick()); $$('button', spots).forEach(b => put(b, T.spot(b.dataset.k)));
  }
  function table_(set) {
    spots.replaceChildren(); T.show(set); if (!set || !table) return; for (const b of $$(`[data-panel="${set === 'act' ? 'light' : 'toys'}"] [data-k]`)) { const p = document.createElement('button'), s = document.createElement('span'); p.type = 'button'; p.className = 'ep-spot' + (['air', 'call', 'bubbles'].includes(b.dataset.k) ? ' is-high' : ''); p.dataset.k = b.dataset.k; s.textContent = b.dataset.short; p.append(s); p.setAttribute('aria-label', b.dataset.name); p.addEventListener('click', () => b.click()); for (const [n, v] of [['pointerenter', 1], ['focus', 1], ['pointerleave', 0], ['blur', 0]]) p.addEventListener(n, () => hover(b, v)); spots.append(p); } pins();
  }
  const hover = (b, on) => { b.classList.toggle('is-over', !!on); T.hover(on ? b.dataset.k : null); };
  $$('[data-k]').forEach(b => { for (const [n, v] of [['pointerenter', 1], ['focus', 1], ['pointerleave', 0], ['blur', 0]]) b.addEventListener(n, () => hover(b, v)); });

  // ---- steps
  function go(step, o = {}) {
    S.step = step; root.dataset.step = step; $$('[data-panel]').forEach(p => { p.hidden = p.dataset.panel !== step; }); if (step !== 'light' && step !== 'act') stopBreath(); if (step !== 'act') clearInterval(tipT);
    clock.hidden = !((S.t1 && ['light', 'act'].includes(step)) || (S.t1 && step === 'rest' && left('t1')) || (S.t2 && ['toys', 'game'].includes(step))); tick(); save(); if (o.quiet) return; $(`[data-panel="${step}"] [data-head]`)?.focus({ preventScroll: true }); const top = root.getBoundingClientRect().top; if (step === 'game' || top < 40 || !wide()) root.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
  }
  function light(then) {
    if (busy) return; if (lit) { then(); return; } busy = true; root.classList.add('is-striking'); T.strike(() => { lit = true; root.classList.add('is-lit'); }, () => { busy = false; root.classList.remove('is-striking'); then(); });
  }
  const minutes = () => { S.t1 = Date.now() + FIVE * 1000; S.told = 0; };
  function candle() { if (S.step !== 'off' || busy) return; light(() => { minutes(); T.look('act', 2.4); table_('act'); go('light'); }); }
  function choose(k) { S.act = k; T.show('act', k); T.look('one', 2); spots.replaceChildren(); const p = $('[data-panel="act"]'); $('[data-head]', p).textContent = D.act[k].name; tipN = 0; const tip = () => { const e = $('[data-tip]'); e.classList.add('is-off'); setTimeout(() => { e.textContent = D.act[k].tips[tipN++ % D.act[k].tips.length]; e.classList.remove('is-off'); }, reduce || !tipN ? 0 : 420); }; tip(); clearInterval(tipT); tipT = setInterval(tip, 24000); $('[data-support-now]').hidden = k !== 'call'; go('act'); }
  function rest(over) { S.act = ''; const p = $('[data-panel="rest"]'); $('[data-head]', p).textContent = over ? D.over[0] : D.did[0]; $('[data-line]', p).textContent = over ? D.over[1] : D.did[1]; $('[data-more]', p).hidden = !over; $('[data-other]', p).hidden = over; T.show(''); T.look('front', 2); spots.replaceChildren(); go('rest'); }
  function toys() { light(() => { S.t1 = 0; T.wane(S.t2 ? .5 * left('t2') / FIVE : .5); T.look('toy', 2.4); table_('toy'); go('toys'); }); }

  // ---- the playground
  const noise = sounds(), bell = $('[data-sound]'); try { noise.on = localStorage.getItem('khotwa-escape-sound') !== 'off'; } catch { /* private window */ } const ring = () => bell.setAttribute('aria-pressed', noise.on); ring();
  bell.addEventListener('click', () => { noise.on = !noise.on; ring(); try { localStorage.setItem('khotwa-escape-sound', noise.on ? 'on' : 'off'); } catch { /* private window */ } });
  function play(k) {
    if (busy) return; busy = true; S.toy = k; if (noise.has(k)) noise.wake(); spots.replaceChildren(); T.dive(k); root.classList.add('is-diving'); setTimeout(() => {
      busy = false; root.classList.remove('is-diving'); box.hidden = false; box.className = 'ep-play is-' + k; const stage = $('[data-stage]'), cv = document.createElement('canvas'); cv.setAttribute('aria-label', D.play[k].name); cv.setAttribute('role', 'img'); stage.replaceChildren(cv); $('[data-game-name]').textContent = D.play[k].name; tell(D.play[k].how0); if (!S.t2) S.t2 = Date.now() + FIVE * 1000; $('[data-toast]').hidden = true;
      const tools = $('[data-tools]'); tools.replaceChildren(); go('game'); try { bell.hidden = !noise.has(k); game = PLAY[k]({ stage, cv, noise, reduce, low, rtl, words: D.play[k], tell, save: download }); } catch (e) { console.error(e); game = null; } if (!game) { box.hidden = true; toys(); return; }
      window.__game = game; tools.append(...game.tools); game.key = k; T.go?.(); game.size(); $('[data-game-name]').focus({ preventScroll: true }); requestAnimationFrame(() => box.classList.add('is-in'));
    }, reduce ? 0 : 900);
  }
  const tell = t => { if (t) { const e = $('[data-hint]'); e.textContent = t; } };
  function leave(next) { if (!game) return next(); let im = null; try { im = game.image?.() || null; } catch { /* the picture is only a keepsake */ } if (im) kept = im; game.stop(); game = null; window.__game = null; box.classList.remove('is-in'); setTimeout(() => { box.hidden = true; $('[data-stage]').replaceChildren(); $('[data-tools]').replaceChildren(); }, reduce ? 0 : 450); T.go?.(); next(); }
  function download(c) { c.toBlob(b => { const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'khotwa-drawing.png'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 4000); tell(D.kept); }, 'image/png'); }
  new ResizeObserver(() => game?.size()).observe($('[data-stage]'));

  // ---- the end: a question that can stay without an answer
  function finish() { leave(() => { spots.replaceChildren(); T.show(''); T.look('end', 2.6); if (kept) T.keepsake(kept); feel = ''; $$('[data-feel]').forEach(b => b.setAttribute('aria-pressed', 'false')); $('[data-reply]').textContent = ''; $('[data-support]').hidden = true; $('[data-find]').setAttribute('aria-expanded', 'false'); go('end'); }); }
  function out() { T.blow(); lit = false; root.classList.remove('is-lit'); T.show(''); T.look('front', 3.4); Object.assign(S, { t1: 0, t2: 0, act: '', toy: '' }); go('out'); $('[data-out-support]').hidden = feel !== 'heavy'; $('[data-panel="out"] a.ep-link').hidden = feel === 'heavy'; forget(); }
  function again() { T.keepsake(null); kept = null; T.wane(1); go('off', { quiet: true }); forget(); setTimeout(candle, reduce ? 0 : 350); }

  // ---- breathing with the flame: four seconds in, six seconds out
  function stopBreath() { if (!breath) return; clearTimeout(breath); breath = null; T.breathe(0); $$('[data-breathe]').forEach(b => b.setAttribute('aria-pressed', 'false')); $$('[data-breath]').forEach(b => { b.textContent = ''; }); root.classList.remove('is-in', 'is-breathing'); }
  function startBreath() { let inn = false; $$('[data-breathe]').forEach(b => b.setAttribute('aria-pressed', 'true')); root.classList.add('is-breathing'); const turn = () => { inn = !inn; T.breathe(inn ? 1 : -.55); root.classList.toggle('is-in', inn); $$('[data-breath]').forEach(b => { b.textContent = inn ? D.breath[0] : D.breath[1]; }); breath = setTimeout(turn, inn ? 4000 : 6000); }; turn(); }

  // ---- time: only the clock of the computer counts, so a sleeping phone stays right
  function tick() {
    const k = S.t1 && !['toys', 'game', 'end'].includes(S.step) ? 't1' : S.t2 ? 't2' : ''; if (!k) return; const s = left(k); $('[data-left]').textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); const b = k === 't1' ? .5 + .5 * s / FIVE : .5 * s / FIVE; root.style.setProperty('--burn', b.toFixed(4)); if (S.step !== 'out') T.wane(b);
    if (k === 't1' && !s) { S.t1 = 0; if (['light', 'act', 'rest'].includes(S.step)) { rest(true); say(D.over[0]); } } if (k === 't2' && !s && S.step === 'game' && !S.told) { S.told = 1; const t = $('[data-toast]'); t.hidden = false; say(D.toast); save(); }
  }
  setInterval(tick, 500); document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });

  // a tap that comes right after a drag is sometimes kept back by the phone: it still counts
  let late = 0, from = null; root.addEventListener('pointerdown', e => { from = e.target.closest('button'); }, true); root.addEventListener('pointerup', e => { const b = e.target.closest('button'); if (e.pointerType === 'mouse' || !b || b !== from) return; clearTimeout(late); late = setTimeout(() => b.click(), 380); }, true); root.addEventListener('click', () => clearTimeout(late), true);

  // ---- every button of the page
  const on = (s, f) => $$(s).forEach(b => b.addEventListener('click', f)); on('[data-light]', candle); on('[data-wick]', candle); on('[data-play-now]', () => { if (S.step === 'off') T.wane(.5); toys(); }); on('[data-act]', e => choose(e.currentTarget.dataset.k)); on('[data-toy]', e => play(e.currentTarget.dataset.k)); on('[data-did]', () => rest(false)); on('[data-other]', () => { T.look('act', 1.8); table_('act'); go('light'); }); on('[data-back]', () => { T.look('act', 1.8); table_('act'); go('light'); });
  on('[data-more]', () => { minutes(); T.look('act', 1.8); table_('act'); go('light'); }); on('[data-change]', () => leave(toys)); on('[data-finish]', finish); on('[data-stay]', () => { $('[data-toast]').hidden = true; }); on('[data-breathe]', () => breath ? stopBreath() : startBreath()); on('[data-blow]', out); on('[data-again]', again); on('[data-replay]', () => { T.keepsake(null); if (!left('t2')) { S.t2 = 0; S.told = 0; } toys(); });
  on('[data-feel]', e => { feel = e.currentTarget.dataset.feel; $$('[data-feel]').forEach(b => b.setAttribute('aria-pressed', String(b === e.currentTarget))); $('[data-reply]').textContent = D.feel[feel]; if (feel === 'heavy') { $('[data-support]').hidden = false; $('[data-find]').setAttribute('aria-expanded', 'true'); } });
  on('[data-find]', e => { const p = $('[data-support]'); p.hidden = !p.hidden; e.currentTarget.setAttribute('aria-expanded', String(!p.hidden)); });

  // ---- a page that was closed or reloaded on the way goes on where it was
  try { const o = JSON.parse(sessionStorage.getItem(KEY)); if (o && Date.now() - o.at < 9e5 && !['off', 'out'].includes(o.step)) { Object.assign(S, o); lit = true; root.classList.add('is-lit'); T.light_(1, true); if (['toys', 'game'].includes(o.step)) toys(); else if (o.step === 'end') finish(); else if (o.step === 'act' && left('t1')) choose(o.act); else if (o.step === 'light' && left('t1')) { T.look('act', .01); table_('act'); go('light', { quiet: true }); } else rest(!left('t1')); } } catch { /* start from the beginning */ }
  root.classList.add('is-ready');
}

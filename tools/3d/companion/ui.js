// My little light: the page around the companion. Without 3D the same page works with a still picture.
import { Stage } from './stage.js';
import { swing } from './string.js';
import { play } from './song.js';
import { moodVoice, voice } from './voice.js';
const root = document.querySelector('[data-lc]'), $ = (s, r = root) => r.querySelector(s), $$ = (s, r = root) => [...r.querySelectorAll(s)];
if (root) { start(); swing(); }
function start() {
  const D = JSON.parse($('[data-lc-data]').textContent), rtl = document.documentElement.dir === 'rtl', view = $('[data-view]'), sayBox = $('[data-say]'), said = $('[data-said]'), petBtn = $('[data-pet]');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, low = window.KH_TIER !== 'high'; let pet = { ...D.pet }, met = D.met, mood = D.mood, feel = null, stage = null, panel = 'home', saved = D.mood > 0;
  const NIL = new Proxy({}, { get: (t, k) => k === 'give' ? (x, y, done) => done && done() : () => {} }); let S = NIL;   // no 3D: every gesture simply does nothing
  // ---- words of the companion, written in the sky
  const used = {}; let sayT;
  function say(key, keep) { const L = D.say[key]; if (!L) return; used[key] = ((used[key] ?? -1) + 1) % L.length; const text = L[used[key]].replace('{x}', pet.name); clearTimeout(sayT); sayBox.replaceChildren(...text.split(' ').flatMap((w, i) => { const s = document.createElement('span'); s.textContent = w; s.style.setProperty('--i', i); return i ? [' ', s] : [s]; })); sayBox.classList.remove('is-gone'); said.textContent = text; if (!keep) sayT = setTimeout(() => sayBox.classList.add('is-gone'), 5200 + text.length * 75); }
  // ---- the 3D window
  try { if (window.WebGL2RenderingContext) stage = new Stage($('[data-canvas]'), { low, still: reduce }); } catch (e) { stage = null; }
  if (stage) {
    S = stage; root.classList.add('is-3d'); S.sky(D.sky); S.look(pet.color, pet.form, pet.wear); S.setMood(met ? mood : 0); S.jump();
    const place = () => { const w = view.clientWidth, h = view.clientHeight; if (!w || !h) return; const wide = innerWidth > 900, at = wide ? Math.min(.76, .66 + Math.max(0, 1400 - w) * .0002) : .5; S.size(w, h, rtl ? 1 - at : at, wide ? .52 : .5); const b = S.bodySpot(), px = v => v.toFixed(1) + 'px'; petBtn.style.cssText = `left:${px(b.x)};top:${px(b.y)};width:${px(b.w)};height:${px(b.h)}`; sayBox.style.left = px(b.x + b.w / 2); sayBox.style.bottom = px(h - b.y + 6); sayBox.style.maxWidth = px(Math.min(w - 40, b.w * 2.35)); };
    S.size2 = place; new ResizeObserver(place).observe(view); place();
    let seen = true; const run = () => S.run(seen && !document.hidden); new IntersectionObserver(e => { seen = e[0].isIntersecting; run(); }).observe(view); document.addEventListener('visibilitychange', run);
    addEventListener('pointermove', e => { const r = view.getBoundingClientRect(), b = S.bodySpot(); S.point((e.clientX - r.left - b.x - b.w / 2) / (r.width * .4), -(e.clientY - r.top - b.y - b.h * .5) / (r.height * .5)); wakeUp(); }, { passive: true });
    $('[data-canvas]').addEventListener('webglcontextlost', e => { e.preventDefault(); S.run(false); S = NIL; stage = null; root.classList.remove('is-3d'); root.classList.add('is-flat'); picture(); });
    window.__companion = S;
  } else root.classList.add('is-flat');
  const still = $('[data-still]'), picture = () => { if (root.classList.contains('is-flat')) still.src = `assets/companion/${D.sky}-${mood}.webp`; }; picture();
  // it dozes when nothing happens, and wakes at the first movement
  let last = Date.now(), asleep = false; const wakeUp = () => { last = Date.now(); if (asleep) { asleep = false; S.sleep(false); say('wake'); } };
  for (const ev of ['keydown', 'pointerdown', 'touchstart']) addEventListener(ev, wakeUp, { passive: true }); setInterval(() => { if (!asleep && stage && panel === 'home' && Date.now() - last > 75000) { asleep = true; S.sleep(true); say('sleep'); } }, 5000);
  // ---- stroke it
  petBtn.addEventListener('click', () => { const low = mood && mood <= 2; S.stroke(); voice(low); say(low ? 'patlow' : 'pat'); });
  // ---- one panel at a time
  let hush = null; const quiet = () => { if (hush) hush(); hush = null; }, music = $('[data-music]');   // the song of the dance
  let leave = null; const go = (name, focus = true) => { quiet(); if (leave) { leave(); leave = null; } panel = name; $$('[data-panel]').forEach(p => { p.hidden = p.dataset.panel !== name; }); const p = $(`[data-panel="${name}"]`); $$('[data-error]', p).forEach(e => { e.hidden = true; }); root.dataset.now = name; if (focus) { const h = $('h1,h2', p); h.tabIndex = -1; h.focus({ preventScroll: true }); const y = root.getBoundingClientRect().top; if (y < -40 || innerWidth <= 900) root.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' }); } (open[name] || (() => {}))(p); };
  $$('[data-close]').forEach(b => b.addEventListener('click', () => { if (panel === 'look') { pet = { ...D.pet }; S.look(pet.color, pet.form, pet.wear); if (!met) { root.classList.remove('is-new'); S.setMood(mood); } } go('home'); offer(); }));
  $$('[data-lcopen]').forEach(b => b.addEventListener('click', () => go(b.dataset.lcopen)));
  const error = (p, text) => { const e = $('[data-error]', p); e.textContent = text; e.hidden = false; };
  async function send(form, extra) { const f = new FormData(form); f.set('live', '1'); for (const k in extra) f.set(k, extra[k]); const r = await fetch(form.getAttribute('action'), { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json' } }); if (!(r.headers.get('content-type') || '').includes('json')) { form.submit(); return new Promise(() => {}); } return r.json(); }
  // ---- the light of the day
  const moodForm = $('[data-mood]'), feels = $('[data-feels]'), more = $('[data-more]'), together = $('[data-together]'), people = $('[data-people]');
  const range = () => mood <= 2 ? 'low' : mood === 3 ? 'mid' : 'high', order = { low: ['breathe', 'worry', 'crave'], mid: ['breathe', 'good', 'five'], high: ['good', 'dance', 'breathe'], anxious: ['breathe', 'five', 'worry'], sad: ['worry', 'breathe', 'good'], angry: ['breathe', 'worry', 'five'], lonely: ['worry', 'breathe', 'good'], tired: ['breathe', 'good'], craving: ['crave', 'breathe', 'five'], proud: ['dance', 'good'], hopeful: ['good', 'breathe'], grateful: ['good', 'breathe'], calm: ['breathe', 'good'] };
  function offer() { const list = mood ? (order[feel] || order[range()]) : ['breathe', 'worry', 'five', 'good']; const ul = $('ul', together); list.map(k => $(`[data-act="${k}"]`, ul)).forEach(li => ul.append(li)); $$('[data-act]', ul).forEach(li => { li.hidden = !list.includes(li.dataset.act); }); together.hidden = !!mood && !saved; people.hidden = !(mood && mood <= 2 && saved); more.hidden = !mood || saved; $('[data-lcopen]').hidden = !!mood && (!saved || mood <= 2); }
  moodForm.addEventListener('change', e => {
    if (e.target.name === 'mood') { mood = +e.target.value; picture(); saved = false; feel = null; $$('[data-feel]').forEach(i => { i.checked = false; i.closest('label').hidden = !i.closest('label').dataset.when.includes(range()); }); feels.hidden = false; offer(); const o = $('i', e.target.closest('label')).getBoundingClientRect(), v = view.getBoundingClientRect(); S.setMood(mood); S.give(o.left + o.width / 2 - v.left, o.top + o.height / 2 - v.top, null, false); moodVoice(mood); say('m' + mood, true); }
  });
  $$('[data-feel]').forEach(i => i.addEventListener('change', () => { feel = i.value; S.setMood(mood, feel); say(feel, true); }));
  $$('.lc-lights input').forEach(i => i.addEventListener('click', () => { if (saved && +i.value === mood) { saved = false; feels.hidden = false; $$('[data-feel]').forEach(f => { f.closest('label').hidden = !f.closest('label').dataset.when.includes(range()); }); offer(); } }));
  moodForm.addEventListener('submit', async e => {
    e.preventDefault(); const b = $('button[type=submit]', moodForm), home = $('[data-panel="home"]'); b.disabled = true; $('[data-error]', home).hidden = true;
    try { const r = await send(moodForm); if (!r.ok) error(home, r.text); else { saved = true; offer(); say(mood <= 2 ? 'keptlow' : 'kept'); S.nod(); $('[data-today]').textContent = r.text; refresh(); $('h2', together).tabIndex = -1; $('h2', together).focus({ preventScroll: true }); } } catch (x) { error(home, D.words.lost); } b.disabled = false;
  });
  async function refresh() { try { const d = new DOMParser().parseFromString(await (await fetch(location.href, { credentials: 'same-origin' })).text(), 'text/html').querySelector('#lights'), old = document.querySelector('#lights'); if (d && old) { const n = document.importNode(d, true); old.replaceWith(n); n.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); })); } } catch (x) {} }
  try { music.checked = localStorage.getItem('khotwa-dance-music') !== 'off'; } catch {}
  music.addEventListener('change', () => { if (!music.checked) quiet(); try { localStorage.setItem('khotwa-dance-music', music.checked ? 'on' : 'off'); } catch {} }); document.addEventListener('visibilitychange', () => { if (document.hidden) quiet(); });
  $$('[data-act]').forEach(li => $('button', li).addEventListener('click', () => { const k = li.dataset.act; if (k === 'dance') { const done = () => { if (panel === 'home') say('danced'); }; quiet(); if (music.checked) hush = play(); if (stage) S.dance(done); else setTimeout(done, 8000); view.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' }); } else go(k); }));
  // ---- name and look
  const look = $('[data-panel="look"]'); look.addEventListener('change', e => { if (['form', 'color', 'wear'].includes(e.target.name)) { pet[e.target.name] = e.target.value; S.look(pet.color, pet.form, pet.wear); S.hop(); look.dataset.c = pet.color; } });
  look.addEventListener('submit', async e => { e.preventDefault(); const b = $('button[type=submit]', look); b.disabled = true; try { const r = await send(look); if (!r.ok) error(look, r.text); else { const first = !met; pet = { ...r.companion }; D.pet = { ...pet }; met = true; root.classList.remove('is-new'); go('home'); offer(); say('named'); S.setMood(mood, feel); first ? S.hop(2) : S.nod(); } } catch (x) { error(look, D.words.lost); } b.disabled = false; });
  const minutes = s => Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
  const open = {
    look(p) { const w = met ? 'off' : 'on'; $$('[data-on]', p).forEach(n => { n.textContent = n.getAttribute('data-' + w); }); p.dataset.c = pet.color; $('input[name=name]', p).value = pet.name; for (const k of ['form', 'color', 'wear']) $(`[name=${k}][value=${pet[k]}]`, p).checked = true; say(met ? 'look' : 'ask', true); },
    breathe(p) { const out = $('[data-breath]', p), go_ = $('[data-start]', p); let t, end = () => { clearInterval(t); t = null; S.breathe(null); out.textContent = ''; go_.hidden = false; S.stay(false); }; go_.hidden = false; out.textContent = ''; S.stay(true); say('breathe', true); leave = end;
      go_.onclick = () => { const P = $('[name=lcpace]:checked', p).value.split(',').map(Number), rounds = Math.round(110 / P.reduce((a, b) => a + b)); let ph = -1, left = 0, n = 0; go_.hidden = true; sayBox.classList.add('is-gone'); const tick = () => { if (left <= 0) { do { ph = (ph + 1) % 4; if (!ph) n++; } while (!P[ph]); if (n > rounds) { end(); go('home'); offer(); say('breathed', true); S.nod(); return; } left = P[ph]; const w = D.words[['in', 'hold', 'out', 'hold'][ph]]; said.textContent = w; out.dataset.w = w; if (ph === 0) S.breathe({ to: 1, sec: P[0] }); if (ph === 2) S.breathe({ to: 0, sec: P[2] }); } out.textContent = out.dataset.w + ' ' + left; left--; }; tick(); t = setInterval(tick, 1000); }; },
    worry(p) { say('worry', true); note(p, 'worry', 'gone', 'gotit'); }, good(p) { say('good', true); note(p, 'good', 'goodkept'); },
    five(p) { let n = 0; const L = $$('.lc-five li', p), F = $$('[data-finds] li', p), show = () => F.forEach((f, i) => { f.hidden = i !== n; }); show(); L.forEach(l => l.classList.remove('on')); S.light(0); say('five', true); const b = $('[data-found]', p); b.disabled = false; b.onclick = () => { if (n >= 5) return; L[n].classList.add('on'); n++; show(); S.light(n * 1.8); say('five' + n, true); S.nod(); if (n === 5) { b.disabled = true; setTimeout(() => { if (panel === 'five') { go('home'); offer(); say('five5'); } }, 6000); } }; leave = () => { setTimeout(() => S.light(0), 9000); }; },
    crave(p) { const left = $('[data-left]', p), tip = $('[data-tip]', p), b = $('[data-start]', p); let t; left.textContent = minutes(600); tip.hidden = true; b.hidden = false; say('crave', true); S.stay(true); leave = () => { clearInterval(t); S.stay(false); };
      b.onclick = () => { const end = Date.now() + 600000; let was = 11; b.hidden = true; tip.hidden = false; tip.textContent = D.tips[0]; t = setInterval(() => { const s = Math.max(0, Math.round((end - Date.now()) / 1000)), m = Math.ceil(s / 60); left.textContent = minutes(s); if (m !== was) { was = m; if (m < 10 && m > 0) { tip.textContent = D.tips[(10 - m) % D.tips.length]; said.textContent = D.minutes[m]; } } if (!s) { go('home'); offer(); say('craved', true); S.hop(2); } }, 500); }; } };
  function note(p, key, done, mid) { const a = $('textarea', p); a.value = ''; p.onsubmit = e => { e.preventDefault(); if (!a.value.trim()) { a.focus(); return; } const r = a.getBoundingClientRect(), v = view.getBoundingClientRect(); a.value = ''; a.blur(); go('home'); offer(); S.give(r.left + r.width / 2 - v.left, r.top + r.height / 2 - v.top, () => say(done)); if (mid && stage && !reduce) say(mid, true); else if (reduce) say(done); }; }
  // a phone keyboard needs the room: the window stops following
  root.addEventListener('focusin', e => root.classList.toggle('is-typing', /^(TEXTAREA|INPUT)$/.test(e.target.tagName) && !/radio/.test(e.target.type))); root.addEventListener('focusout', () => root.classList.remove('is-typing'));
  // ---- first visit, or coming back
  offer(); if (mood) feels.hidden = true;
  if (!met) { go('look', false); root.classList.add('is-new'); sayBox.classList.add('is-gone'); S.arrive(() => { S.hello(); say('ask', true); }); if (!stage || reduce) say('ask', true); }
  else { root.dataset.now = 'home'; setTimeout(() => { const h = new Date().getHours(); say(mood ? 'm' + mood : h >= 22 || h < 5 ? 'night' : 'back'); if (!mood || mood > 2) S.hello(); }, 900); }
}

// The music of the site: one track for the 3D opening of the home page, another for everything after it and all other pages.
// Nothing plays or downloads until someone presses the note in the menu; the choice is kept, and one press stops everything.
// In the opening the sound clears up as the light moves forward, with a foot on gravel each time the light touches a stone.
(function () {
  'use strict';
  var btn = document.querySelector('[data-music-toggle]'), hero = document.getElementById('hero'); if (!btn) return;
  var KEY = 'khotwa-music', AT = 'khotwa-music-at', INTRO = .78, SITE = +btn.getAttribute('data-level') || .29, STEP = .5, PACE = .26;   // PACE: seconds between two steps at least
  AT += /island/.test(btn.getAttribute('data-site')) ? '-island' : '';   // the island has its own song, and its own place in it
  var MELT = 4.5;   // seconds for one track to melt into the other
  var ctx = null, tone = null, walk = null, tracks = {}, wanted = false, inside = false, seen = !hero, quiet = false, quietT, waiting = false, feet = null, last = 0, foot = 0, left = 1;

  function context() {
    var Ctx = window.AudioContext || window.webkitAudioContext; if (ctx || !Ctx) return;
    try { ctx = new Ctx(); } catch (e) { ctx = null; }
  }
  function make(name) {
    var t = tracks[name] = { audio: new Audio(btn.getAttribute('data-' + name)), gain: null, timer: 0 }, a = t.audio; a.loop = true; a.preload = 'auto'; a.volume = ctx ? 1 : 0;
    ['playing', 'pause'].forEach(function (e) { a.addEventListener(e, paint); });
    if (name === 'site') try { a.currentTime = parseFloat(sessionStorage.getItem(AT)) || 0; } catch (e) { /* private window */ }   // goes on where the last page stopped
    if (!ctx) return t;
    t.gain = ctx.createGain(); t.gain.gain.value = 0; t.gain.connect(ctx.destination); var from = ctx.createMediaElementSource(a);
    if (name === 'site') { from.connect(t.gain); return t; }
    tone = ctx.createBiquadFilter(); tone.type = 'lowpass'; tone.Q.value = .4; tone.frequency.value = open().hz; from.connect(tone); tone.connect(t.gain); walk = ctx.createGain(); walk.connect(ctx.destination);
    fetch(btn.getAttribute('data-steps')).then(function (r) { return r.arrayBuffer(); }).then(function (b) { return ctx.decodeAudioData(b); }).then(function (b) { feet = b; }).catch(function () { /* music without steps */ });
    return t;
  }
  // how open the sound is follows the light (js/khotwa-hero.js); with the still pictures it is fully open
  function open() {
    var p = typeof window.KH_LIGHT === 'number' ? Math.min(1, Math.max(0, window.KH_LIGHT)) : 1;
    return { hz: 2400 * Math.pow(7, Math.min(1, p * 1.6)), vol: INTRO * (.75 + .25 * p) };
  }
  // five recordings of a step, .7 second apart in one file (tools/music/steps.py), never the same one twice in a row
  function step() {
    if (!feet || !on('intro') || ctx.state !== 'running' || ctx.currentTime - last < PACE) return; last = ctx.currentTime;
    foot = (foot + 1 + Math.floor(Math.random() * 4)) % 5; left = -left;
    var s = ctx.createBufferSource(), g = ctx.createGain(), p = ctx.createStereoPanner ? ctx.createStereoPanner() : null;
    s.buffer = feet; s.playbackRate.value = .95 + Math.random() * .1; g.gain.value = STEP * open().vol / INTRO * (.8 + Math.random() * .2);
    s.connect(g); if (p) { p.pan.value = left * .22; g.connect(p); p.connect(walk); } else g.connect(walk);
    s.start(0, (foot + 1) * .7 + .03, .64);
  }
  function on(name) { return wanted && seen && !document.hidden && !quiet && (name === 'intro') === inside; }
  function level(name, sec) {
    var t = tracks[name]; if (!t) return; var o = open(), v = on(name) ? (name === 'intro' ? o.vol : SITE) : 0;
    if (!ctx) { t.audio.volume = v; return; }
    t.gain.gain.setTargetAtTime(v, ctx.currentTime, sec / 3);
    if (name === 'intro') { walk.gain.setTargetAtTime(v ? 1 : 0, ctx.currentTime, .02); tone.frequency.setTargetAtTime(o.hz, ctx.currentTime, .35); }
  }
  function start(name, sec) {
    context(); var t = tracks[name] || make(name); clearTimeout(t.timer);
    if (ctx && ctx.state === 'suspended') { ctx.resume().then(paint, paint); wait(); }
    var p = t.audio.play(); if (p) p.then(function () { level(name, sec); paint(); }, wait);
  }
  function stop(name, sec) { var t = tracks[name]; if (!t || t.audio.paused) return; level(name, sec); clearTimeout(t.timer); t.timer = setTimeout(function () { keep(); t.audio.pause(); }, sec * 1500); }
  function update(sec) { ['intro', 'site'].forEach(function (n) { if (on(n)) start(n, sec); else stop(n, sec); }); paint(); }
  function keep() { if (tracks.site) try { sessionStorage.setItem(AT, tracks.site.audio.currentTime.toFixed(2)); } catch (e) { /* private window */ } }
  // browsers ask for a first touch before any sound: the music then waits for it
  function wait() {
    if (waiting) return; waiting = true; var EV = ['pointerup', 'keydown'];
    function go(e) { if (e.target.closest && e.target.closest('[data-music-toggle]')) return; waiting = false; EV.forEach(function (n) { removeEventListener(n, go, true); }); if (wanted) update(2.5); }
    EV.forEach(function (n) { addEventListener(n, go, true); });
  }
  function paint() {
    var t = tracks[inside ? 'intro' : 'site'];
    btn.setAttribute('aria-pressed', wanted ? 'true' : 'false');
    btn.classList.toggle('is-playing', !!(wanted && (quiet || t && !t.audio.paused && (!ctx || ctx.state === 'running'))));
  }

  btn.addEventListener('click', function () {
    var silent = wanted && !btn.classList.contains('is-playing'); wanted = silent || !wanted;
    try { localStorage.setItem(KEY, wanted ? 'on' : 'off'); } catch (e) { /* private window */ } update(wanted ? 2 : .25);
  });
  // the site is open in two windows: the button of one works for both
  addEventListener('storage', function (e) { if (e.key === KEY) { wanted = e.newValue === 'on'; update(.25); } });
  document.addEventListener('visibilitychange', function () { keep(); update(document.hidden ? .4 : 2); });
  addEventListener('pagehide', keep);
  addEventListener('khotwa:light', function () { if (on('intro')) level('intro', 1); });
  addEventListener('khotwa:step', step);
  // something else speaks or sings (a lesson read aloud, the dance): the music steps back for that many seconds, 0 brings it back
  addEventListener('khotwa:hush', function (e) {
    clearTimeout(quietT); quiet = e.detail > 0; if (quiet) quietT = setTimeout(function () { quiet = false; update(2.5); }, e.detail * 1000); update(quiet ? .5 : 2.5);
  });
  try { wanted = localStorage.getItem(KEY) === 'on'; } catch (e) { /* private window */ }
  if (!hero) { update(1.2); return; }
  // the opening is over once its end has gone above the middle of the screen
  new IntersectionObserver(function (e) { var first = !seen; inside = e[e.length - 1].isIntersecting; seen = true; update(first ? 2 : MELT); }, { rootMargin: '0px 0px -50% 0px' }).observe(hero);
})();

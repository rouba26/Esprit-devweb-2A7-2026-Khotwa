// KHOTWA home: "The light you carry". Connects the 3D valley (js/khotwa-light.js) to the page:
// scroll moves the light, the pointer nudges it, a click or tap sends a ring of light.
// Without WebGL, with reduced motion or on very weak devices the same story is shown as still pictures.
(function () {
  'use strict';
  var root = document.documentElement, hero = document.getElementById('hero');
  if (!hero) return;
  var stage = hero.querySelector('.kh-stage'), chapters = [].slice.call(hero.querySelectorAll('.kh-ch'));
  var tier = window.KH_TIER || 'high', here = document.currentScript, world = null, dead = false, seen = null;
  // when each text is on screen, in hero progress
  var SPANS = [[0, .11], [.225, .405], [.5, .655], [.88, 1.01]];

  function still() { // calm version: stacked pictures and text
    dead = true;
    root.classList.remove('kh-3d');
    hero.classList.remove('is-loading', 'is-ready', 'is-dawn');
    var c = hero.querySelector('canvas'); if (c) c.remove();
    if (window.ScrollTrigger) { if (trigger) trigger.kill(); ScrollTrigger.refresh(); }
  }
  var trigger = null;
  if (!root.classList.contains('kh-3d')) return;
  if (!window.gsap || !window.ScrollTrigger) return still();
  hero.classList.add('is-loading');

  function show(p) {
    var on = -1;
    SPANS.forEach(function (s, i) { if (p >= s[0] && p <= s[1]) on = i; });
    if (on !== seen) {
      seen = on;
      chapters.forEach(function (c, i) { c.classList.toggle('is-on', i === on); });
      stage.setAttribute('data-ch', on);
    }
    hero.classList.toggle('is-dawn', p > .77);
    stage.style.setProperty('--veil', Math.max(0, (p - .84) / .16).toFixed(3));
    if (world) world.setProgress(p);
    window.KH_LIGHT = p; window.dispatchEvent(new Event('khotwa:light'));   // the music opens up with the light
  }
  gsap.registerPlugin(ScrollTrigger);
  trigger = ScrollTrigger.create({
    trigger: hero, start: 'top top', end: 'bottom bottom',
    onUpdate: function (t) { show(t.progress); },
    onRefresh: function (t) { show(t.progress); }
  });
  show(trigger.progress);

  // only draw while the hero is on screen
  var visible = true;
  // a dialog, the menu or the tour is open: let the light arrive, then hold the picture still
  function busy() { return /(^|\s)(modal|menu|tour)-on(\s|$)/.test(root.className); }
  var hold = 0;
  function run() {
    if (!world) return;
    clearTimeout(hold);
    if (!visible || document.hidden) return world.stop();
    if (busy()) { hold = setTimeout(function () { world.stop(); }, 3000); return world.start(); }
    world.start();
  }
  var wasBusy = busy();
  new MutationObserver(function () { if (busy() !== wasBusy) { wasBusy = !wasBusy; run(); } }).observe(root, { attributes: true, attributeFilter: ['class'] });
  new IntersectionObserver(function (e) { visible = e[e.length - 1].isIntersecting; run(); }).observe(stage);
  document.addEventListener('visibilitychange', run);

  var canvas = document.createElement('canvas');
  canvas.className = 'kh-world'; canvas.setAttribute('aria-hidden', 'true');
  stage.insertBefore(canvas, stage.firstChild);

  var s = document.createElement('script');
  s.src = here.getAttribute('data-world');
  s.onerror = still;
  s.onload = function () {
    if (dead) return;
    try {
      world = KhotwaLight.create(canvas, {
        tier: tier, rtl: root.dir === 'rtl', intro: true, busy: busy, at: trigger.progress, onFail: still,
        onStone: function () { window.dispatchEvent(new Event('khotwa:step')); },   // a footstep, js/khotwa-music.js
        onReady: function () { hero.classList.remove('is-loading'); hero.classList.add('is-ready'); run(); }
      });
    } catch (e) { return still(); }
    hero.khotwaLight = world; // used by the tests: hero.khotwaLight.snap(0.5)
    new ResizeObserver(function () { world.resize(); }).observe(stage);
  };
  document.body.appendChild(s);

  stage.addEventListener('pointermove', function (e) {
    if (!world || e.pointerType === 'touch') return;
    var r = stage.getBoundingClientRect();
    world.point((e.clientX - r.left) / r.width * 2 - 1, 1 - (e.clientY - r.top) / r.height * 2);
  }, { passive: true });
  stage.addEventListener('pointerleave', function () { if (world) world.point(0, 0); });
  stage.addEventListener('click', function (e) { if (world && !e.target.closest('a,button')) world.pulse(); });
})();

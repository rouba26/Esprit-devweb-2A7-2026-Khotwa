// KHOTWA home.
// The rest of the page: step rail, phone dock, the light that follows you, the six ways in (sideways, at your own pace), the
//    the message, the leaflet, the diary, the window, the letter and the circle of chairs.
// Libraries (self-hosted in assets/vendor/): GSAP + ScrollTrigger, Lenis. Every part is optional.
(function () {
  'use strict';
  var doc = document.documentElement;
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var tier = window.KH_TIER || 'high';
  var hasGsap = !!(window.gsap && window.ScrollTrigger);
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var clamp = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; };

  // ---------- smooth wheel scrolling: only where the device has headroom ----------
  var lenis = null;
  if (window.Lenis && !reduce && tier === 'high') {
    lenis = new Lenis({ lerp: 0.1, wheelMultiplier: 0.95, anchors: { offset: -84 } });
    $$('.modal-box, .nav-links').forEach(function (el) { el.setAttribute('data-lenis-prevent', ''); });
    new MutationObserver(function () {
      var hold = doc.classList.contains('modal-on') || doc.classList.contains('menu-on') || doc.classList.contains('tour-on');
      if (hold) lenis.stop(); else lenis.start();
    }).observe(doc, { attributes: true, attributeFilter: ['class'] });
    if (hasGsap) {
      lenis.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
      gsap.ticker.lagSmoothing(0);
    } else {
      (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now());
    }
  }
  function scrollToEl(el) {
    if (lenis) lenis.scrollTo(el, { offset: -84 }); else el.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
  }

  var hero = $('#hero');

  // =====================================================================
  // 2 · RAIL, DOCK, FINAL MARK (plain scroll position, no library needed)
  // =====================================================================
  var stepped = $$('[data-step]');
  var rail = document.createElement('nav');
  rail.className = 'kh-rail';
  rail.setAttribute('aria-label', 'Parts of this page');
  stepped.forEach(function (sec) {
    var b = document.createElement('button');
    b.type = 'button';
    b.setAttribute('aria-label', 'Go to: ' + sec.dataset.step);
    b.innerHTML = '<i aria-hidden="true"></i><span aria-hidden="true">' + sec.dataset.step + '</span>';
    b.addEventListener('click', function () { scrollToEl(sec); });
    rail.prepend(b); // read from the bottom up: you climb it
  });
  document.body.appendChild(rail);
  var railButtons = $$('button', rail).reverse();
  var railIndex = -1, flashTimer;
  function setStep(i) {
    if (i === railIndex) return;
    railIndex = i;
    railButtons.forEach(function (b, k) { b.classList.toggle('on', k <= i); b.classList.toggle('now', k === i); });
    var label = railButtons[i] && $('span', railButtons[i]);
    if (!label) return;
    $$('span.flash', rail).forEach(function (s) { s.classList.remove('flash'); });
    label.classList.add('flash');
    clearTimeout(flashTimer);
    flashTimer = setTimeout(function () { label.classList.remove('flash'); }, 1400);
  }

  var dock = $('.kh-dock');
  var dockLinks = dock ? $$('a', dock) : [];
  var dockShown = null;
  var finalSec = $('.kh-final');
  var dark = $$('[data-dark]');

  function onScroll() {
    var vh = innerHeight;
    // which part of the page you are on
    var at = 0;
    stepped.forEach(function (s, i) { if (s.getBoundingClientRect().top < vh * 0.55) at = i; });
    setStep(at);
    var heroBottom = hero ? hero.getBoundingClientRect().bottom : 0;
    rail.classList.toggle('show', heroBottom < vh * 0.5);
    rail.classList.toggle('on-dark', dark.some(function (s) { var r = s.getBoundingClientRect(); return r.top < vh * 0.5 && r.bottom > vh * 0.5; }));
    var finTop = finalSec ? finalSec.getBoundingClientRect().top : Infinity;
    if (finalSec && finTop < vh * 0.7) finalSec.classList.add('is-in');
    if (dock) {
      var show = heroBottom < 0 && finTop > vh * 0.8;
      if (show !== dockShown) {
        dockShown = show;
        dock.classList.toggle('show', show);
        dock.setAttribute('aria-hidden', show ? 'false' : 'true');
        dockLinks.forEach(function (a) { a.tabIndex = show ? 0 : -1; });
      }
    }
  }
  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () { ticking = false; onScroll(); });
  }, { passive: true });
  window.addEventListener('resize', onScroll);
  onScroll();
  if (reduce && finalSec) finalSec.classList.add('is-in');

  // the light from the opening follows you down the page, then settles on the last step of the logo
  (function () {
    // places on the way where the light stops: a stone, a step, the tree, the lantern, the circle
    function stop(vh) {
      var best = null, near = vh * 0.34;
      $$('[data-ember]').forEach(function (s) { var r = s.getBoundingClientRect(), d = Math.abs(r.top + r.height / 2 - vh * 0.52); if (d < near) { near = d; best = { el: s, x: r.left + r.width / 2, y: r.top + (r.height > 30 && !s.classList.contains('you') ? r.height * 0.18 : r.height / 2) }; } });
      var li = best && best.el.closest('li'); if (li) { li.classList.add('is-lit'); for (var p = li; (p = p.previousElementSibling);) p.classList.add('is-lit'); }
      return best;
    }
    var goal = $('.kh-final-mark .kh-s3') || $('.kh-final-mark'), lamp = $('.kh-lantern'), panel = $('.kh-final-panel');
    if (panel && lamp) panel.addEventListener('pointermove', function (e) {
      var r = panel.getBoundingClientRect();
      lamp.style.setProperty('--mx', (document.dir === 'rtl' ? r.right - e.clientX : e.clientX - r.left) + 'px'); lamp.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });
    if (reduce || tier === 'flat' || !hero || !goal) return;
    var el = document.createElement('i'); el.className = 'kh-ember'; el.setAttribute('aria-hidden', 'true'); document.body.appendChild(el);
    var x = innerWidth / 2, y = innerHeight, raf = 0, last = 0;
    function step(t) {
      var dt = Math.min(0.05, (t - last) / 1000 || 0.016); last = t;
      var vh = innerHeight, w = innerWidth, bottom = hero.getBoundingClientRect().bottom, g = goal.getBoundingClientRect(), fin = finalSec.getBoundingClientRect();
      var gutter = Math.max(9, (w - 1180) / 4), sway = Math.sin(scrollY / 260), k = clamp((vh * 0.95 - fin.top) / (vh * 0.55));
      k = k * k * (3 - 2 * k);
      var tx = gutter + sway * Math.min(26, gutter * 0.4), ty = vh * (0.56 + 0.16 * Math.sin(scrollY / 430));
      tx += (g.left + g.width * 0.55 - tx) * k; ty += (g.top + g.height / 2 - ty) * k;
      if (k < 0.02) { var s = stop(vh); if (s) { tx = s.x; ty = s.y; } }
      var e = 1 - Math.exp(-dt * (4 + 14 * k)); x += (tx - x) * e; y += (ty - y) * e;
      el.classList.toggle('show', bottom < vh * 0.55 && fin.bottom > 0);
      el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
      raf = Math.abs(tx - x) + Math.abs(ty - y) > 0.4 ? requestAnimationFrame(step) : 0;
    }
    document.addEventListener('kh:light', wake);
    function wake() { if (!raf) { last = performance.now(); raf = requestAnimationFrame(step); } }
    window.addEventListener('scroll', wake, { passive: true }); window.addEventListener('resize', wake); wake();
  })();

  // runs once, when the element is on the screen
  function whenSeen(el, share, run) {
    if (!el) return; if (!window.IntersectionObserver) return run();
    new IntersectionObserver(function (e, o) { if (e[0].isIntersecting) { o.disconnect(); run(); } }, { threshold: share }).observe(el);
  }

  // the message: "I'm fine." is typed, deleted, and the three real answers are left (home-template.js writes the reply)
  (function () {
    var box = $('.ko-phone'), type = $('.ko-type'); if (!box || !type) return;
    var sent = $('.ko-out', box), reply = $('.ko-reply', box), out = $('#next-out'), picks = $$('[data-choice]', box), timer, chosen = false;
    if (!reduce) whenSeen(box, 0.5, function () {
      var say = window.khT || String, steps = [say("I'm fine."), '', say('I') + ' ', '']; var word = 0, n = 0;
      (function key() {
        if (chosen) return; var t = steps[word], cut = word % 2; n += cut ? -1 : 1;
        type.textContent = (cut ? steps[word - 1] : t).slice(0, n); var end = cut ? n <= 0 : n >= t.length;
        if (end) { word++; if (word === steps.length) return; n = word % 2 ? steps[word - 1].length : 0; }
        timer = setTimeout(key, end ? (word % 2 ? 1500 : 900) : cut ? 70 : 120);
      })();
    });
    picks.forEach(function (b) { b.addEventListener('click', function () {
      chosen = true; clearTimeout(timer); type.textContent = '';
      sent.hidden = reply.hidden = true; void sent.offsetWidth; // so the bubbles play again
      sent.textContent = b.textContent; sent.hidden = reply.hidden = out.hidden = false;
      setTimeout(function () { if (window.ScrollTrigger) ScrollTrigger.refresh(); }, 1800);
    }); });
  })();

  // the leaflet opens as you scroll and the line is drawn across it
  (function () {
    var l = $('.ko-leaflet'), li = $$('.ko-leaflet li'); if (!l || reduce) return; var was = -1, wide = matchMedia('(min-width:901px)');
    function open() {
      var r = l.getBoundingClientRect(), k = clamp((innerHeight * 1.02 - r.top) / (innerHeight * 0.72)); if (Math.abs(k - was) < 0.002) return; was = k;
      var e = 1 - Math.pow(1 - k, 2); l.style.setProperty('--a', (74 - 61 * e).toFixed(2) + 'deg');
      li.forEach(function (p, n) { var q = wide.matches ? clamp((k - 0.32) / 0.48 * 4 - n) : clamp((innerHeight * 0.86 - p.getBoundingClientRect().top) / (innerHeight * 0.3)); p.style.setProperty('--p', q.toFixed(3)); });
    }
    window.addEventListener('scroll', open, { passive: true }); window.addEventListener('resize', function () { was = -1; open(); }); open();
  })();

  // the stamp lands on the card, the circle fills with people, and you can take the empty seat
  $$('#quiz [data-ans]').forEach(function (b) { b.addEventListener('click', function () { var q = $('#quiz'); q.classList.remove('is-done'); void q.offsetWidth; q.classList.add('is-done'); }); });
  (function () {
    var c = $('.ko-circle'), seat = $('.ko-seat'); if (!c || !seat) return;
    whenSeen(c, 0.6, function () { setTimeout(function () { c.classList.add('is-met'); }, reduce ? 0 : 900); });
    seat.addEventListener('click', function () { var on = c.classList.toggle('is-sat'); c.classList.add('is-met'); seat.setAttribute('aria-pressed', on); $('span', seat).textContent = on ? 'This one is yours' : 'Take this seat'; });
  })();

  // the letter: what you start on the page is carried into the capsule, also through signing in
  (function () {
    var t = $('#letter'), f = $('#capsule-form'), KEY = 'khotwa_letter'; if (!t || !f) return;
    try { t.value = sessionStorage.getItem(KEY) || ''; } catch (e) {}
    t.addEventListener('input', function () { try { sessionStorage.setItem(KEY, t.value); } catch (e) {} });
    window.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.kw-paper [data-open]') && t.value.trim()) f.msg.value = t.value; }, true);
    f.addEventListener('submit', function () { setTimeout(function () { if (!$('#capsule-ok').hidden) { t.value = ''; try { sessionStorage.removeItem(KEY); } catch (e) {} } }); });
  })();

  // the diary: the light wanders over the page and shows what is between the lines, or follows your finger
  (function () {
    var w = $('.kw-signs'); if (!w) return; var busy = 0, seen = false, raf = 0;
    function put(x, y) { w.style.setProperty('--mx', x.toFixed(1) + '%'); w.style.setProperty('--my', y.toFixed(1) + '%'); }
    w.addEventListener('pointermove', function (e) { var r = w.getBoundingClientRect(); busy = performance.now() + 1500; put((e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100); }, { passive: true });
    if (reduce || tier === 'flat' || !window.IntersectionObserver) return;
    var from = 0;
    function drift(t) { if (t > busy) { if (busy) { from = t; busy = 0; } var a = (t - from) / 1000; put(58 + 24 * Math.sin(a * 0.5), 48 + 34 * Math.sin(a * 0.31)); } raf = seen ? requestAnimationFrame(drift) : 0; }
    new IntersectionObserver(function (e) { seen = e[0].isIntersecting; if (seen && !raf) raf = requestAnimationFrame(drift); }).observe(w);
  })();

  // the tree outside the window: it grows as you scroll past, until you choose an age yourself
  (function () {
    var tree = $('.kw-tree'), b = $$('.ko-cal button'), mine = false, now = 0; if (!tree || !b.length) return;
    function age(n) { if (n === now) return; now = n; tree.dataset.now = n; b.forEach(function (k, i) { k.setAttribute('aria-pressed', i === n ? 'true' : 'false'); }); }
    b.forEach(function (k, i) { k.addEventListener('click', function () { mine = true; age(i); }); });
    if (!reduce) window.addEventListener('scroll', function () {
      if (mine) return; var r = tree.getBoundingClientRect(), p = (innerHeight - r.top) / (innerHeight + r.height); if (p > 0 && p < 1) age(p < 0.44 ? 0 : p < 0.58 ? 1 : 2);
    }, { passive: true });
  })();

  // skip intro: straight to the first section, without playing the animation on the way
  (function () {
    var a = $('.kh-skip-intro'), to = $('#explore'); if (!a || !to) return;
    a.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      var y = to.getBoundingClientRect().top + scrollY; if (lenis) lenis.scrollTo(y, { immediate: true, force: true }); else window.scrollTo({ top: to.getBoundingClientRect().top + scrollY, behavior: 'instant' });
      to.setAttribute('tabindex', '-1'); to.style.outline = 'none'; to.focus({ preventScroll: true });
    });
  })();

  // the six ways in: a plain sideways row. Swipe, trackpad, arrows or drag with the mouse; the page itself never waits for it
  (function () {
    var box = $('#ways'), nav = $('.kh-ways-nav'); if (!box || !nav) return;
    var btn = $$('button', nav), max = function () { return box.scrollWidth - box.clientWidth; };
    function state() { var m = max(); nav.hidden = m < 8; var s = Math.abs(box.scrollLeft); btn[0].disabled = s < 4; btn[1].disabled = s > m - 4; walk(); }
    // the door you stand in front of opens (or the one you point at), and its lamp comes on
    var ways = $$('.ko-door', box), now = -1;
    function at(n) { if (n === now) return; now = n; ways.forEach(function (w, k) { w.classList.toggle('is-open', k === n); var l = $('[data-lamp]', w); if (k === n) l.setAttribute('data-ember', ''); else l.removeAttribute('data-ember'); }); document.dispatchEvent(new Event('kh:light')); }
    function walk() {
      var m = max(), best = 0, d = 1e9, s = innerWidth < 700 ? 0.5 : 0.44 + 0.3 * (m > 8 ? Math.abs(box.scrollLeft) / m : 0), x = innerWidth * (doc.dir === 'rtl' ? 1 - s : s);
      ways.forEach(function (w, n) { var r = $('.ko-way', w).getBoundingClientRect(), k = Math.abs(r.left + r.width / 2 - x); if (k < d) { d = k; best = n; } });
      at(best);
    }
    ways.forEach(function (w, n) { w.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') at(n); }); w.addEventListener('focus', function () { at(n); }); });
    btn.forEach(function (b) { b.addEventListener('click', function () {
      var a = ways, w = a[1].offsetLeft - a[0].offsetLeft;
      box.scrollBy({ left: b.dataset.go * w * Math.max(1, Math.floor(box.clientWidth / w / 2)), behavior: reduce ? 'auto' : 'smooth' });
    }); });
    box.addEventListener('scroll', state, { passive: true }); window.addEventListener('resize', state); state();
    var from = null, moved = false;
    box.addEventListener('dragstart', function (e) { e.preventDefault(); });
    box.addEventListener('pointerdown', function (e) { moved = false; if (e.pointerType === 'mouse' && e.button === 0 && !e.target.closest('button')) from = { x: e.clientX, l: box.scrollLeft }; });
    window.addEventListener('pointermove', function (e) {
      if (!from) return; var d = e.clientX - from.x; if (!moved && Math.abs(d) < 6) return;
      moved = true; box.classList.add('is-drag'); box.scrollLeft = from.l - d;
    }, { passive: true });
    function drop() { from = null; box.classList.remove('is-drag'); }
    window.addEventListener('pointerup', drop); window.addEventListener('pointercancel', drop);
    window.addEventListener('click', function (e) { if (moved && box.contains(e.target)) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  })();

  // =====================================================================
  // 3 · GSAP CHOREOGRAPHY (skipped on the flat tier and with reduced motion)
  // =====================================================================
  if (!hasGsap || reduce || tier === 'flat') return;
  gsap.registerPlugin(ScrollTrigger);

  // headings widen as they arrive (Readex Pro's HEXP axis)
  if (doc.dir !== 'rtl') $$('.kh-h2').forEach(function (h) {
    gsap.fromTo(h, { '--hexp': 0 }, { '--hexp': +(h.dataset.hexp || 70) * (innerWidth < 700 ? 0.45 : 1), ease: 'none', scrollTrigger: { trigger: h, start: 'top 95%', end: 'top 50%', scrub: true } });
  });

  // nearer things move a little faster than the view behind them
  if (tier === 'high') {
    $$('.kw-bank').forEach(function (b) { gsap.fromTo(b, { yPercent: 16 }, { yPercent: 0, ease: 'none', scrollTrigger: { trigger: b, start: 'top bottom', end: 'bottom bottom', scrub: true } }); });
    $$('.kw-scene .kw-bg img').forEach(function (b) { gsap.fromTo(b, { scale: 1.09 }, { scale: 1, ease: 'none', scrollTrigger: { trigger: b, start: 'top bottom', end: 'bottom bottom', scrub: true } }); });
  }

  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { ScrollTrigger.refresh(); });
  window.addEventListener('load', function () { ScrollTrigger.refresh(); });
})();

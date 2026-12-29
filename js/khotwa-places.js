// Module pages: small helpers for the objects you can use
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function press(list, on) { list.forEach(function (b) { b.setAttribute('aria-pressed', String(b === on)); }); }

  /* ---- Medical network: booking ---- */
  var book = $('[data-booking]');
  if (book) {
    var date = $('#date_rdv'), time = $('#heure'), mode = $('#mode'), why = $('#motif'), slots = $('#smart-slots');
    var days = $$('[data-day]', book), modes = $$('[data-mode]', book), box = book.closest('.md-form'), sum = $('[data-summary]');
    box.classList.add('is-ready');
    $('[data-modes]').hidden = false;
    $('[data-phrases]').hidden = false;

    var say = function () {
      var d = date.value ? new Date(date.value + 'T12:00:00') : null, f = function (o) { return d.toLocaleDateString('en-GB', o); };
      if (d) {
        $('[data-cal-month]').textContent = f({ month: 'long' });
        $('[data-cal-day]').textContent = f({ day: 'numeric' });
        $('[data-cal-week]').textContent = f({ weekday: 'long' }) + (time.value ? ', ' + time.value : '');
      }
      sum.textContent = d && time.value && mode.value
        ? book.dataset.with + ', ' + f({ weekday: 'long', day: 'numeric', month: 'long' }) + ' at ' + time.value + ', ' + (mode.value === 'en_ligne' ? 'online' : 'at the practice') : '';
    };
    days.forEach(function (b) {
      b.addEventListener('click', function () { date.value = b.dataset.day; date.dispatchEvent(new Event('change')); });
    });
    date.addEventListener('change', function () { press(days, days.filter(function (b) { return b.dataset.day === date.value; })[0]); say(); });
    modes.forEach(function (b) { b.addEventListener('click', function () { mode.value = b.dataset.mode; press(modes, b); $('#modeError').textContent = ''; say(); }); });
    slots.addEventListener('click', function () { $('#heureError').textContent = ''; setTimeout(say, 0); });
    time.addEventListener('change', say);
    // the time buttons replace the list only when they are really there
    new MutationObserver(function () { box.classList.toggle('has-slots', !!$('button', slots)); }).observe(slots, { childList: true });
    $$('[data-phrases] button').forEach(function (b) {
      b.addEventListener('click', function () {
        var t = (why.value.trim() + ' ' + b.textContent).trim();
        if (t.length <= why.maxLength) { why.value = t; b.disabled = true; }
      });
    });
    if (date.value) { document.addEventListener('DOMContentLoaded', function () { date.dispatchEvent(new Event('change')); }); }
  }

  /* ---- windows that open with a button ---- */
  $$('[data-open]').forEach(function (b) { b.addEventListener('click', function () { $('#' + b.dataset.open).showModal(); }); });

  /* ---- Circles: the rug unrolls, then each seat arrives in its own way, the free one last ---- */
  var rugs = $$('[data-rug]');
  if (rugs.length && 'IntersectionObserver' in window && rugs[0].animate && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var OUT = 'cubic-bezier(.22,.8,.3,1)', T = function (x, y, r, sx, sy) { return 'translate(' + x + '%,' + y + '%) rotate(' + (r || 0) + 'deg) scale(' + (sx || 1) + ',' + (sy || sx || 1) + ')'; };
    // d: the side the seat comes from (-1 left, 1 right)
    var ARRIVE = {
      // cushions are dropped and sink a little
      alcool: function () { return [560, [{ transform: T(0, -95, -7), opacity: 0, easing: 'cubic-bezier(.5,0,.9,.6)' }, { opacity: 1, offset: .3 }, { transform: T(0, 0, 0), offset: .55 }, { transform: T(0, 0, 0, 1.07, .84), offset: .7 }, { transform: T(0, 0, 0, .98, 1.04), offset: .86 }, { transform: T(0, 0) }]]; },
      // armchairs are heavy: they are pushed, and settle back
      rechute: function (d) { return [950, [{ transform: T(d * 85, 12), opacity: 0, easing: 'cubic-bezier(.2,.7,.3,1)' }, { opacity: 1, offset: .22 }, { transform: T(d * -4, -1, d * 1.6), offset: .76, easing: 'ease-in-out' }, { transform: T(0, 0) }]]; },
      // poufs are tossed in and bounce
      drogues: function (d) { return [820, [{ transform: T(d * 110, -40, d * 22), opacity: 0 }, { transform: T(d * 62, -78, d * 13), opacity: 1, offset: .26, easing: 'cubic-bezier(.5,0,.9,.7)' }, { transform: T(d * 20, 0, 0, 1.1, .82), offset: .52, easing: 'cubic-bezier(.1,.6,.5,1)' }, { transform: T(d * 8, -24, d * -4), offset: .7, easing: 'cubic-bezier(.5,0,.9,.7)' }, { transform: T(0, 0, 0, 1.05, .92), offset: .87 }, { transform: T(0, 0) }]]; },
      // benches are set down, one end after the other
      general: function (d) { return [700, [{ transform: T(d * 24, -48, d * 9), opacity: 0 }, { opacity: 1, offset: .3 }, { transform: T(0, -9, d * 7), offset: .58, easing: 'ease-in' }, { transform: T(0, 0), offset: .8 }, { transform: T(0, -2, d * -1), offset: .9 }, { transform: T(0, 0) }]]; }
    };
    var play = function (box) {
      var kind = box.dataset.rug, way = box.dataset.way.split(',').map(Number), round = box.dataset.round === '1', rug = $('.l-rug', box), roll = $('.l-roll', box);
      var h = box.clientHeight, top = rug.offsetTop / h, tall = rug.offsetHeight / h, open = [], turn = [];
      for (var i = 0; i <= 16; i++) {
        var t = i / 16, y = way[0] + (way[1] - way[0]) * t, wide = (way[3] + (way[4] - way[3]) * t) * (round ? Math.max(.16, Math.sqrt(1 - Math.pow(2 * t - 1, 2))) : 1);
        open.push({ clipPath: 'inset(0 -2% ' + Math.max(0, 100 - (y - top) / tall * 100) + '% -2%)' });
        turn.push({ transform: 'translateY(' + (y - way[2]) * h + 'px) scale(' + wide + ',' + (1.25 - .75 * t) + ')', opacity: t < .94 ? 1 : 0 });
      }
      open[16].clipPath = 'inset(0 -2% -2% -2%)';
      box.classList.remove('is-away');
      roll.style.visibility = 'visible'; roll.style.transformOrigin = '50% 85%';
      rug.animate(open, { duration: 1050, easing: 'cubic-bezier(.45,.05,.35,1)' });
      roll.animate(turn, { duration: 1050, easing: 'cubic-bezier(.45,.05,.35,1)', fill: 'forwards' }).onfinish = function () { roll.remove(); };
      var at = 620, last = 0;
      var enter = function (el, a, wait) { el.style.transformOrigin = '50% 92%'; last = Math.max(last, wait + a[0]); el.animate(a[1], { duration: a[0], delay: wait, easing: OUT, fill: 'backwards' }); };
      var mid = $('.l-mid', box), tree = $('.l-tree', box);
      if (mid) { enter(mid, [520, [{ transform: T(0, -26), opacity: 0 }, { opacity: 1, offset: .4 }, { transform: T(0, 0) }]], at); }
      if (tree) { enter(tree, [1500, [{ transform: T(0, 0, -5, .15, .04), opacity: 0 }, { opacity: 1, offset: .12 }, { transform: T(0, 0, 3, 1.03, 1.04), offset: .72 }, { transform: T(0, 0) }]], at + 380); }
      $$('img', box).filter(function (m) { return /^l-s/.test(m.className); }).forEach(function (m) { at += 150; enter(m, ARRIVE[kind](m.offsetLeft + m.offsetWidth / 2 < box.clientWidth / 2 ? -1 : 1), at); });
      enter($('.l-free', box), ARRIVE[kind](1), at + 480);
      setTimeout(function () { box.classList.add('is-in'); }, last);
    };
    var near = new IntersectionObserver(function (list) { list.forEach(function (n) { n.target.classList.toggle('is-near', n.isIntersecting); }); });
    var seen = new IntersectionObserver(function (list) {
      list.forEach(function (n) {
        if (!n.isIntersecting) { return; }
        seen.unobserve(n.target);
        var go = function () { play(n.target); };
        Promise.all($$('img', n.target).map(function (m) { return m.decode ? m.decode().catch(function () {}) : 0; })).then(go, go);
      });
    }, { threshold: .35 });
    rugs.forEach(function (r) { r.classList.add('is-away'); near.observe(r); seen.observe(r); });
  } else { rugs.forEach(function (r) { r.classList.add('is-in', 'is-near'); }); }

  /* ---- Family and loved ones: somebody sits alone, somebody comes close, and the evening turns warm ---- */
  var held = $('[data-held]');
  if (held && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (l) { held.classList.toggle('is-near', l[0].isIntersecting); }).observe(held);
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches && !(navigator.connection && navigator.connection.saveData)) {
      var FRAMES = 40, COLS = 8, ALONE = 900, GESTURE = 3400, moves = new Image(), stage = document.createElement('canvas'), ink = stage.getContext('2d');
      var tell = function () {
        var w = moves.naturalWidth / COLS, h = moves.naturalHeight / (FRAMES / COLS), from = 0, drawn = -1;
        stage.width = w; stage.height = h; held.insertBefore(stage, $('.h-glow', held));
        // two pictures of the gesture are mixed, so it stays soft with few of them
        var show = function (t) {
          var f = t * (FRAMES - 1), i = Math.min(Math.floor(f), FRAMES - 2), m = f - i; if (f === drawn) { return; } drawn = f;
          ink.clearRect(0, 0, w, h); ink.globalCompositeOperation = 'lighter';
          [[i, 1 - m], [i + 1, m]].forEach(function (p) { if (p[1] > 0) { ink.globalAlpha = p[1]; ink.drawImage(moves, (p[0] % COLS) * w, Math.floor(p[0] / COLS) * h, w, h, 0, 0, w, h); } });
          held.style.setProperty('--k', t.toFixed(3));
        };
        show(0); held.classList.add('is-moving'); held.classList.remove('is-away');
        requestAnimationFrame(function step(now) {
          from = from || now; var t = Math.max(0, Math.min(1, (now - from - ALONE) / GESTURE)); show(t);
          if (t < 1) { requestAnimationFrame(step); } else { held.classList.remove('is-moving'); stage.remove(); held.style.removeProperty('--k'); }
        });
      };
      var there = false, ready = false, go = function () { if (there && ready) { ready = false; tell(); } };
      held.classList.add('is-away');
      moves.onload = function () { (moves.decode ? moves.decode().catch(function () {}) : Promise.resolve()).then(function () { ready = true; go(); }); };
      moves.onerror = function () { held.classList.remove('is-away'); };
      var load = new IntersectionObserver(function (l) { if (l[0].isIntersecting) { load.disconnect(); moves.src = held.dataset.held; } }, { rootMargin: '900px' }); load.observe(held);
      var come = new IntersectionObserver(function (l) { if (l[0].isIntersecting) { come.disconnect(); there = true; go(); } }, { threshold: .45 }); come.observe(held);
    }
  }

  /* ---- Talking about alcohol: the big bubble waits with its three dots, moves aside, and the small one speaks (place-support.css) ---- */
  var talk = $('[data-talk]');
  if (talk && 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    talk.classList.add('is-waiting');
    var hear = new IntersectionObserver(function (l) {
      if (!l[0].isIntersecting) { return; }
      hear.disconnect(); talk.classList.add('is-asking');
      setTimeout(function () { talk.classList.remove('is-waiting', 'is-asking'); }, 2300);
    }, { threshold: .5 });
    hear.observe(talk);
  }

  // on a small screen, bring the open tab into view
  $$('.pp-tabs').forEach(function (t) { var a = $('[aria-current=page]', t); if (a) { var ra = a.getBoundingClientRect(), rt = t.getBoundingClientRect(); t.scrollLeft += document.documentElement.dir === 'rtl' ? ra.right - rt.right + 40 : ra.left - rt.left - 40; } });
})();

// The top bar leaves the page alone: it slides away when the visitor scrolls down or stays 30 seconds,
// and comes back when they scroll up, move the cursor to the top, or reach it with the keyboard.
(function () {
  'use strict';
  var bar = document.getElementById('hd');
  if (!bar) return;
  var STAY = 30000, LINGER = 2500, TOP = 90;   // TOP: how close to the top edge the cursor has to be
  var lastY = Math.max(0, scrollY), travel = 0, timer = 0, peek = false, mx = -1, my = -1, fingerY = 0;

  // never while it is being used: open menu, keyboard inside it, welcome tour pointing at it
  function busy() {
    return bar.classList.contains('open') || !!bar.querySelector('.nav-group.open') || !!bar.querySelector(':focus-visible') || !!document.querySelector('.kt-layer');
  }
  function later(ms) { clearTimeout(timer); timer = setTimeout(function () { hide() || later(LINGER); }, ms); }
  function hide() {
    if (busy()) return false;
    clearTimeout(timer);
    peek = false;
    bar.classList.add('is-away');
    return true;
  }
  function show() { bar.classList.remove('is-away'); later(STAY); }
  window.khotwaBar = { show: show };

  addEventListener('scroll', function () {
    var y = Math.max(0, Math.min(scrollY, document.documentElement.scrollHeight - innerHeight)), d = y - lastY;
    lastY = y;
    if (!d) return;
    travel = (d > 0) === (travel > 0) ? travel + d : d;
    if (travel > 10 && y > 20) hide();
    else if (travel < -10 || y <= 20) { peek = false; show(); }
  }, { passive: true });

  addEventListener('pointermove', function (e) {
    if (e.pointerType !== 'mouse' || (e.clientX === mx && e.clientY === my)) return;   // the page moved, not the mouse
    mx = e.clientX; my = e.clientY;
    if (my <= TOP) {
      if (bar.classList.contains('is-away')) { show(); peek = true; }
      if (peek) later(STAY);
    } else if (peek && !bar.contains(e.target)) { peek = false; later(LINGER); }
  }, { passive: true });

  // phones: a pull down brings it back even when the page is already at its top, and so does a tap up there
  addEventListener('touchstart', function (e) { fingerY = e.touches[0].clientY; if (fingerY <= TOP && bar.classList.contains('is-away')) show(); }, { passive: true });
  addEventListener('touchmove', function (e) { if (lastY <= 20 && e.touches[0].clientY - fingerY > 24 && bar.classList.contains('is-away')) show(); }, { passive: true });

  bar.addEventListener('focusin', function () { if (bar.querySelector(':focus-visible')) show(); });
  later(STAY);
})();

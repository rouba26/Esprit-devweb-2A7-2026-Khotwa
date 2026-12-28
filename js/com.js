/* M6 · Awareness & Community: live countdown on the event page (CSP: external file). */
(function () {
  'use strict';
  var box = document.querySelector('[data-countdown]');
  if (!box) { return; }
  var target = new Date(box.getAttribute('data-countdown')).getTime();
  if (isNaN(target)) { return; }
  var parts = {};
  ['d', 'h', 'm', 's'].forEach(function (k) { parts[k] = box.querySelector('[data-cd="' + k + '"]'); });
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var timer;
  function tick() {
    var left = Math.max(0, Math.floor((target - Date.now()) / 1000));
    parts.d.textContent = Math.floor(left / 86400);
    parts.h.textContent = pad(Math.floor(left % 86400 / 3600));
    parts.m.textContent = pad(Math.floor(left % 3600 / 60));
    parts.s.textContent = pad(left % 60);
    if (left === 0) {
      clearInterval(timer);
      box.classList.add('is-now');
      box.querySelector('p').textContent = 'Happening now';
    }
  }
  tick();
  timer = setInterval(tick, 1000);
})();

/* ---------- share and print ---------- */
(function () {
  'use strict';
  document.querySelectorAll('[data-share]').forEach(function (b) {
    if (!navigator.share && !navigator.clipboard) { return; }
    b.hidden = false; var label = b.textContent;
    b.addEventListener('click', function () {
      if (navigator.share) { navigator.share({ title: b.dataset.share, url: location.href }).catch(function () { /* closed by the visitor */ }); return; }
      navigator.clipboard.writeText(location.href).then(function () { b.textContent = 'Link copied'; setTimeout(function () { b.textContent = label; }, 2500); });
    });
  });
  document.querySelectorAll('[data-print-ticket]').forEach(function (b) { b.hidden = false; b.addEventListener('click', function () { window.print(); }); });
})();

// Smart Orientation: pencil circles, the turning page, objects that wake up when they are seen
(function () {
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // a circle drawn by hand around each answer, at its real size
  function ring(span) {
    var w = span.offsetWidth, h = span.offsetHeight, old = span.querySelector('.or-ring');
    if (!w) { return; }
    var x = w / 2, y = h / 2, a = x + 5, b = y + 4, k = 0.56, ns = 'http://www.w3.org/2000/svg';
    var d = 'M' + (x - a * 0.72) + ' ' + (y - b * 0.78) +
      'C' + (x - a * 0.1) + ' ' + (y - b * 1.28) + ' ' + (x + a) + ' ' + (y - b * 1.05) + ' ' + (x + a) + ' ' + (y + 1) +
      'S' + (x + a * k) + ' ' + (y + b * 1.08) + ' ' + (x - 4) + ' ' + (y + b) +
      'S' + (x - a * 1.02) + ' ' + (y + b * 0.75) + ' ' + (x - a) + ' ' + (y - 2) +
      'S' + (x - a * 0.3) + ' ' + (y - b * 1.12) + ' ' + (x + a * 0.25) + ' ' + (y - b * 1.02);
    var svg = document.createElementNS(ns, 'svg'), path = document.createElementNS(ns, 'path');
    svg.setAttribute('class', 'or-ring');
    svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    svg.setAttribute('aria-hidden', 'true');
    path.setAttribute('d', d);
    path.setAttribute('pathLength', '1');
    svg.appendChild(path);
    if (old) { old.remove(); }
    span.appendChild(svg);
  }
  function rings() { document.querySelectorAll('.or-opt span, .or-pick').forEach(ring); }
  rings();
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(rings); }
  addEventListener('resize', rings);

  // the page turns after an answer, and turns back with "Previous"
  var quiz = document.querySelector('.or-quiz'), KEY = 'khotwa_page';
  if (quiz) {
    var turn = null;
    try { turn = sessionStorage.getItem(KEY); sessionStorage.removeItem(KEY); } catch (e) { /* private window */ }
    if (turn && !calm) {
      quiz.classList.add('is-turning');
      if (turn === 'back') { quiz.classList.add('is-back'); }
      setTimeout(function () { quiz.classList.remove('is-turning', 'is-back'); }, 740);
    }
    addEventListener('pagehide', function () {
      try { sessionStorage.setItem(KEY, quiz.dataset.back ? 'back' : 'next'); } catch (e) { /* private window */ }
    });
    var back = document.getElementById('so-back');
    if (back) { back.addEventListener('submit', function () { quiz.dataset.back = '1'; }); }
  } else {
    try { sessionStorage.removeItem(KEY); } catch (e) { /* private window */ }
  }

  // doors, needles and circles start when they come into view
  var watched = document.querySelectorAll('[data-see], .or-live');
  function wake(el) { el.classList.add(el.matches('.or-live') ? 'is-on' : 'is-seen'); }
  if (!('IntersectionObserver' in window)) { watched.forEach(wake); return; }
  var eye = new IntersectionObserver(function (list) {
    list.forEach(function (x) { if (x.isIntersecting) { wake(x.target); eye.unobserve(x.target); } });
  }, { threshold: 0.35 });
  watched.forEach(function (el) { eye.observe(el); });
})();

/* M5 · Prevention & Education: reading bar on lessons and the "x of y answered" counter on quizzes (CSP: external file). */
(function () {
  'use strict';
  var bar = document.querySelector('[data-readbar]');
  var article = document.querySelector('.edu-article');
  if (bar && article) {
    var update = function () {
      var r = article.getBoundingClientRect();
      var total = r.height - window.innerHeight * 0.6;
      var done = Math.min(1, Math.max(0, -r.top / Math.max(1, total)));
      bar.style.transform = 'scaleX(' + done + ')';
    };
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  }

  var quiz = document.querySelector('form[data-quiz]');
  if (quiz) {
    var count = document.querySelector('[data-quiz-count]');
    var qbar = document.querySelector('[data-quiz-bar]');
    var total = parseInt(count.getAttribute('data-total'), 10) || 1;
    var refresh = function () {
      var n = quiz.querySelectorAll('fieldset input[type=radio]:checked').length;
      count.textContent = n + ' of ' + total + ' answered';
      qbar.style.transform = 'scaleX(' + (n / total) + ')';
      quiz.querySelectorAll('fieldset').forEach(function (f) { f.classList.toggle('is-answered', !!f.querySelector('input:checked')); });
    };
    quiz.addEventListener('change', refresh);
    refresh();
  }
})();

/* ---------- reader: listen, bigger text, print ---------- */
(function () {
  'use strict';
  var box = document.querySelector('[data-reader]'), text = document.querySelector('[data-read]');
  if (!box || !text) { return; }
  box.hidden = false;
  var big = box.querySelector('[data-bigger]'), hear = box.querySelector('[data-listen]'), KEY = 'khotwa_big_text';
  var size = function (on) { text.classList.toggle('is-big', on); big.setAttribute('aria-pressed', String(on)); };
  try { size(localStorage.getItem(KEY) === '1'); } catch (e) { /* private window */ }
  big.addEventListener('click', function () { var on = !text.classList.contains('is-big'); size(on); try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) { /* private window */ } });
  box.querySelector('[data-print]').addEventListener('click', function () { window.print(); });

  if (!('speechSynthesis' in window)) { hear.hidden = true; return; }
  var paras = Array.prototype.slice.call(text.querySelectorAll('p')), at = -1, run = 0;
  var fr = (text.textContent.match(/\b(les|des|une|est|pour|avec|dans)\b/gi) || []).length > (text.textContent.match(/\b(the|and|you|with|for|is)\b/gi) || []).length;
  var hush = function (s) { window.dispatchEvent(new CustomEvent('khotwa:hush', { detail: s })); };   // the music of the site steps back while the lesson is read
  var stop = function () { hush(0); run++; at = -1; speechSynthesis.cancel(); paras.forEach(function (p) { p.classList.remove('is-heard'); }); hear.textContent = 'Listen'; hear.setAttribute('aria-pressed', 'false'); };
  var next = function (me) {
    if (me !== run) { return; }
    if (at >= 0) { paras[at].classList.remove('is-heard'); }
    if (++at >= paras.length) { stop(); return; }
    var u = new SpeechSynthesisUtterance(paras[at].textContent);
    u.lang = fr ? 'fr-FR' : 'en-GB'; u.rate = .95; u.onend = function () { next(me); }; u.onerror = function () { if (me === run) { stop(); } };
    paras[at].classList.add('is-heard'); speechSynthesis.speak(u);
  };
  hear.addEventListener('click', function () { if (at >= 0) { stop(); return; } speechSynthesis.cancel(); hush(7200); hear.textContent = 'Stop'; hear.setAttribute('aria-pressed', 'true'); next(run); });
  window.addEventListener('pagehide', function () { speechSynthesis.cancel(); });
})();

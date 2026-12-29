/* The window of the help. The answers and the part that understands questions are only loaded when it is opened. */
(function () {
  'use strict';
  var open = document.getElementById('kc-open'), box = document.getElementById('kc'); if (!open || !box) return;
  var log = document.getElementById('kc-log'), form = document.getElementById('kc-f'), input = document.getElementById('kc-q'), page = (document.documentElement.lang || 'en').slice(0, 2), help = null, wait = null, data = null;
  log.setAttribute('translate', 'no');

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  function load() {
    if (wait) return wait;
    wait = Promise.all([fetch(box.dataset.answers).then(function (r) { if (!r.ok) throw 0; return r.json(); }), new Promise(function (ok, no) { var s = el('script'); s.src = box.dataset.brain; s.onload = ok; s.onerror = no; document.head.append(s); })])
      .then(function (r) { data = r[0]; help = new window.KhotwaHelp(data); return help; }).catch(function (e) { wait = null; throw e; }); return wait;
  }
  function subjects(list, lang) {
    var old = log.querySelector('.kc-more'); if (old) old.remove(); if (!list.length) return;
    var m = el('div', 'kc-more'); m.lang = lang; m.dir = lang === 'ar' ? 'rtl' : 'ltr';
    list.slice(0, 5).forEach(function (x) { var b = el('button', '', x.text); b.type = 'button'; b.addEventListener('click', function () { say(x.text, help.show(x.id, lang)); input.focus({ preventScroll: true }); }); m.append(b); }); log.append(m);
  }
  function answer(a) {
    var d = el('div', 'kc-a' + (a.id === 'danger' || a.id === 'worry' ? ' is-sos' : '')); d.lang = a.lang; d.dir = a.lang === 'ar' ? 'rtl' : 'ltr'; d.append(el('p', '', a.say));
    if (a.go.length) { var g = el('p', 'kc-go'); a.go.forEach(function (x) { var l = el('a', '', x.name); l.href = x.to.indexOf('tel:') ? 'index.php?action=' + x.to : x.to; g.append(l); }); d.append(g); }
    if (!('in' in box.dataset) && a.go.some(function (x) { return x.account; })) d.append(el('p', 'kc-note', data.ui.login[a.lang]));
    if (a.care && a.say.indexOf('190') < 0) { var c = el('p', 'kc-note', data.ui.care[a.lang] + ' '), t = el('a', '', data.pages.call[a.lang]); t.href = 'tel:190'; c.append(t); d.append(c); }
    log.append(d);
  }
  function say(text, a) {
    var q = el('p', 'kc-q', text); q.dir = 'auto'; log.append(q); answer(a); subjects(a.more, a.lang);
    log.scrollTop += q.getBoundingClientRect().top - log.getBoundingClientRect().top - 22; // the question stays at the top, its answer below
  }
  function sorry() { log.replaceChildren(el('p', '', { fr: "Les réponses n'ont pas pu se charger. Vérifie ta connexion et réessaie.", ar: 'تعذّر تحميل الإجابات. تحقق من الاتصال ثم حاول مرة أخرى.' }[page] || 'The answers could not load. Check your connection and try again.')); }
  function start() { if (log.children.length && help) return; load().then(function () { if (log.querySelector('.kc-a')) return; log.replaceChildren(); subjects(help.start(page), page); }, sorry); }
  function toggle(on) { box.hidden = !on; open.hidden = on; open.setAttribute('aria-expanded', String(on)); if (on) { start(); if (matchMedia('(hover:hover)').matches) input.focus(); else box.querySelector('.kc-x').focus(); } else open.focus({ preventScroll: true }); }

  // "Need help?" is asked once: about twelve seconds on the first visit, then only the light stays
  var ASKED = 'khotwa_help_asked', asked = false, bubble = open.querySelector('span'), secs = 0, clock;
  try { asked = !!localStorage.getItem(ASKED); } catch (e) { asked = true; }
  function quiet() { clearInterval(clock); open.classList.remove('is-asking'); try { localStorage.setItem(ASKED, '1'); } catch (e) { /* private mode */ } }
  if (!asked) {
    open.classList.add('is-asking');
    clock = setInterval(function () {
      if (document.hidden || document.documentElement.classList.contains('tour-on') || getComputedStyle(bubble).visibility !== 'visible') return;
      secs++; if (secs === 2) { try { localStorage.setItem(ASKED, '1'); } catch (e) { /* private mode */ } } if (secs >= 12) quiet();
    }, 1000);
  }
  open.addEventListener('click', function () { quiet(); toggle(true); });
  box.querySelector('.kc-x').addEventListener('click', function () { toggle(false); });
  box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); toggle(false); } });
  form.addEventListener('submit', function (e) { e.preventDefault(); var q = input.value.trim(); if (!q) { input.focus(); return; } load().then(function () { input.value = ''; say(q, help.answer(q, page)); }, sorry); });

  // big scenes keep their own buttons in this corner: the light hides on the island, and stands higher during the opening ("Skip intro")
  function during(scene, cls) {
    var el = document.querySelector(scene); if (!el || !('IntersectionObserver' in window)) return;
    open.classList.add(cls);
    new IntersectionObserver(function (l) { open.classList.toggle(cls, l[l.length - 1].isIntersecting); }, { rootMargin: '-50% 0px -49% 0px' }).observe(el); // is the scene in the middle of the screen?
  }
  during('.jw-stage', 'is-aside'); during('#hero', 'is-high');
  function small() { open.classList.toggle('is-small', scrollY > 80); } addEventListener('scroll', small, { passive: true }); small(); open.hidden = false;
})();

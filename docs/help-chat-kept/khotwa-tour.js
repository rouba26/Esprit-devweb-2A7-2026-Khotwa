// KHOTWA · first-visit welcome tour
// Only on the first visit to the site: a cookie (khotwa_tour=seen, one year) remembers it, whatever the account. The button at the bottom
// of every page ("Show the welcome tour again") deletes it, so the tour plays on the next visit.
// Loaded with defer from views/frontoffice/includes/public_footer.php (no inline script: CSP).
(function () {
  'use strict';
  var COOKIE = 'khotwa_tour';
  var doc = document.documentElement;
  var $ = function (s, c) { return (c || document).querySelector(s); };

  var foot = $('[data-mark]'), ME = foot ? foot.dataset.mark : 'seen';
  function marks(name) {
    var c = document.cookie.split('; ').filter(function (c) { return c.indexOf(name + '=') === 0; })[0];
    return c ? c.slice(name.length + 1).split('.').filter(Boolean) : [];
  }
  function write(name, list) {
    document.cookie = name + '=' + list.slice(-20).join('.') + '; Max-Age=' + (list.length ? 31536000 : 0) + '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function seen() { return marks(COOKIE).length > 0; }
  function remember() {
    write(COOKIE, ['seen']);
  }
  function forget() {
    try { localStorage.removeItem('khotwa_rate_hide' + (ME === 'seen' ? '' : '_' + ME)); } catch (e) { /* private mode */ } // the rating card may come back too
    try { localStorage.removeItem('khotwa_help_asked'); } catch (e) { /* private mode */ } // and the light may ask "Need help?" once more
    write(COOKIE, []);
    write('khotwa_world', marks('khotwa_world').filter(function (m) { return m !== ME; })); // the guide of My world, for this account
  }

  // ---------- footer: replay on next visit ----------
  var resetBtn = $('[data-tour-reset]');
  var toast = $('.f-toast');
  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      forget();
      if (toast) {
        toast.hidden = false;
        toast.textContent = 'Done. The welcome tour will play the next time you open KHOTWA.';
      }
    });
  }

  // ---------- when to show it ----------
  // not on a page opened to sign in or straight into a dialog, and never twice
  if (seen() || /[?&]signin=1/.test(location.search) || doc.classList.contains('modal-on')) return;

  var visible = function (el) { if (!el) return null; var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0 ? el : null; };
  var navTarget = function () { return visible($('.header .nav-links')) && innerWidth > 1060 ? $('.header .nav-links') : visible($('.header .burger')); };
  var accountTarget = function () { return visible($('.header .nav-cta')) || visible($('.header .burger')); };
  var helpTarget = function () { var b = visible($('.kc-open')); return b && getComputedStyle(b).visibility === 'visible' ? b : null; };

  var steps = [
    { title: 'Welcome to KHOTWA.', text: 'A quiet place to understand addiction and find help, at your own pace. Here is a short look around: five steps, under a minute.', mark: true },
    { title: 'Six spaces, one menu.', text: 'Smart Orientation, your recovery journey, support, learning, the medical network and the community. They are all up here.', target: navTarget },
    ME === 'seen'
      ? { title: 'Look around without an account.', text: 'Reading and exploring are open to everyone. Create an account when you want to save your progress or book a visit.', target: accountTarget }
      : { title: 'Your space is here.', text: 'Find what you saved, your appointments and your profile here whenever you come back.', target: accountTarget },
    { title: 'Meet the chatbot.', text: 'This little light answers questions about KHOTWA and shows you the right page, at any hour. Its answers were written in advance: it is not a doctor, or a person.', target: helpTarget },
    { title: 'If it can\u2019t wait.', text: 'KHOTWA is not an emergency service. If you or someone near you is in danger, call 190 (SAMU). The number is at the bottom of every page.' },
    { title: 'Your first step is yours.', text: 'Start wherever feels right. You can play this tour again from the link at the bottom of any page.', last: true }
  ];

  var layer, spot, card, index = 0, lastFocus;

  function build() {
    layer = document.createElement('div');
    layer.className = 'kt-layer';
    layer.innerHTML =
      '<div class="kt-dim"></div><div class="kt-spot"></div>' +
      '<div class="kt-card" role="dialog" aria-modal="true" aria-labelledby="kt-t" aria-describedby="kt-p">' +
      '<div class="kt-count" aria-hidden="true">' + steps.map(function () { return '<i></i>'; }).join('') + '</div>' +
      '<svg class="kt-mark" aria-hidden="true" focusable="false"><use href="#kh-mark"/></svg>' +
      '<h2 id="kt-t"></h2><p id="kt-p"></p>' +
      '<div class="kt-actions"><button type="button" class="kt-skip">Skip the tour</button>' +
      '<button type="button" class="kt-btn kt-back">Back</button>' +
      '<button type="button" class="kt-btn kt-next"></button></div></div>';
    document.body.appendChild(layer);
    spot = $('.kt-spot', layer);
    card = $('.kt-card', layer);
    $('.kt-skip', layer).addEventListener('click', close);
    $('.kt-back', layer).addEventListener('click', function () { go(index - 1); });
    $('.kt-next', layer).addEventListener('click', function () { if (index === steps.length - 1) close(); else go(index + 1); });
    $('.kt-dim', layer).addEventListener('click', close);
    layer.addEventListener('keydown', onKey);
    // keep the tour's clicks to itself (the page opens the sign-in window on any .btn for visitors)
    layer.addEventListener('click', function (e) { e.stopPropagation(); });
    window.addEventListener('resize', place);
  }

  function onKey(e) {
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (e.key === 'ArrowRight' && index < steps.length - 1) go(index + 1);
    if (e.key === 'ArrowLeft' && index > 0) go(index - 1);
    if (e.key !== 'Tab') return;
    // keep the keyboard inside the card
    var f = Array.prototype.filter.call(card.querySelectorAll('button'), function (b) { return b.offsetParent !== null; });
    var first = f[0], end = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); end.focus(); }
    else if (!e.shiftKey && document.activeElement === end) { e.preventDefault(); first.focus(); }
  }

  function go(i) {
    index = Math.max(0, Math.min(steps.length - 1, i));
    var s = steps[index];
    $('#kt-t', layer).textContent = s.title;
    $('#kt-p', layer).textContent = s.text;
    $('.kt-mark', layer).style.display = s.mark ? '' : 'none';
    $('.kt-back', layer).style.display = index ? '' : 'none';
    $('.kt-next', layer).textContent = s.last ? 'Start exploring' : (index ? 'Next' : 'Show me around');
    Array.prototype.forEach.call(layer.querySelectorAll('.kt-count i'), function (dot, k) { dot.classList.toggle('on', k <= index); });
    place();
    $('.kt-next', layer).focus();
  }

  function place() {
    var s = steps[index];
    var t = s.target ? s.target() : null;
    var narrow = innerWidth <= 600;
    layer.classList.toggle('is-up', !!t && t.getBoundingClientRect().top > innerHeight / 2); // the card goes above what it shows
    if (t) {
      var r = t.getBoundingClientRect(), pad = 8;
      layer.classList.add('has-spot');
      spot.style.top = (r.top - pad) + 'px';
      spot.style.left = (r.left - pad) + 'px';
      spot.style.width = (r.width + pad * 2) + 'px';
      spot.style.height = (r.height + pad * 2) + 'px';
      if (!narrow) {
        var w = card.offsetWidth;
        card.style.top = (r.top > innerHeight / 2 ? Math.max(16, r.top - card.offsetHeight - 26) : Math.min(innerHeight - card.offsetHeight - 16, r.bottom + 18)) + 'px';
        card.style.left = Math.max(16, Math.min(innerWidth - w - 16, r.left + r.width / 2 - w / 2)) + 'px';
      }
    } else {
      layer.classList.remove('has-spot');
      if (!narrow) {
        card.style.top = Math.max(16, (innerHeight - card.offsetHeight) / 2) + 'px';
        card.style.left = Math.max(16, (innerWidth - card.offsetWidth) / 2) + 'px';
      }
    }
  }

  function open() {
    remember(); // shown once: a reload in the middle does not start it again
    lastFocus = document.activeElement;
    build();
    doc.classList.add('tour-on');
    go(0);
    setTimeout(function () { if (layer) layer.classList.add('on'); }, 30);
  }

  function close() {
    if (!layer) return;
    layer.classList.remove('on');
    doc.classList.remove('tour-on');
    window.removeEventListener('resize', place);
    var l = layer; layer = null;
    setTimeout(function () { l.remove(); }, 450);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  // give the page a moment to settle (fonts, the opening of the home page) before speaking
  // wait for the home page's opening shot to finish
  var tries = 0;
  var start = function () {
    setTimeout(function wait() {
      if (document.querySelector('.kh-hero.is-loading') && tries++ < 20) return setTimeout(wait, 300);
      if (!doc.classList.contains('modal-on')) open();
    }, 1400);
  };
  if (document.readyState === 'complete') start(); else window.addEventListener('load', start, { once: true });
})();

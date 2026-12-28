// KHOTWA · rating card at the end of the page
// Visitors choose a step, log in, and the choice is then saved on its own. Closing the card keeps it away for 7 days, for that account only.
// A link ending in #rate opens it at any time.
(function () {
  'use strict';
  var card = document.getElementById('rate');
  if (!card) return;
  var steps = card.querySelector('.kr-steps'), buttons = [].slice.call(steps.querySelectorAll('button'));
  var word = card.querySelector('.kr-word'), token = card.dataset.token, rated = +card.dataset.rated;
  var foot = document.querySelector('[data-mark]'), me = foot ? foot.dataset.mark : 'seen';
  var HIDE = 'khotwa_rate_hide' + (me === 'seen' ? '' : '_' + me), WAIT = 'khotwa_rate_wait', chosen = 0, sent = false, off = false, said = word.textContent, leave = 0, busy = false;
  var title = card.querySelector('h2'), question = title.textContent, again = card.querySelector('.kr-again');
  card.hidden = false;

  function drop() { try { sessionStorage.removeItem(WAIT); } catch (e) { /* private mode */ } }
  function waiting() { // a choice made before logging in is good for 30 minutes
    try { var p = (sessionStorage.getItem(WAIT) || '').split('|'); return Date.now() - p[1] < 18e5 ? +p[0] : 0; } catch (e) { return 0; }
  }

  function say(text) { said = word.textContent = text; }
  function show(on) { card.classList.toggle('on', on); }
  function paint(n) { buttons.forEach(function (b, i) { b.classList.toggle('up', i < n); }); }
  function choose(n) {
    chosen = n; paint(n);
    buttons.forEach(function (b, i) { b.setAttribute('aria-pressed', i === n - 1 ? 'true' : 'false'); });
    steps.classList.toggle('set', n > 0);
    if (!n) return;
    var b = buttons[n - 1], flag = card.querySelector('.kr-flag');
    flag.style.setProperty('--x', b.offsetLeft + b.offsetWidth / 2 - 5 + 'px');
    flag.style.setProperty('--y', -b.firstElementChild.offsetHeight + 'px');
  }

  function askLogin(n, button) {
    try { sessionStorage.setItem(WAIT, n + '|' + Date.now()); } catch (e) { /* private mode: rate again after the login */ }
    var signin = document.getElementById('signin');
    if (!signin || typeof openModal !== 'function') { location.href = 'index.php?action=home&signin=1'; return; }
    var lead = signin.querySelector('.signin-lead'), before = lead.textContent;
    lead.textContent = 'Log in to send your rating. We keep your choice while you do.';
    new MutationObserver(function (list, watch) {
      if (signin.classList.contains('open')) return;
      watch.disconnect(); lead.textContent = before; say('Log in to send your rating');
    }).observe(signin, { attributes: true, attributeFilter: ['class'] });
    signin.querySelector('input[name=next]').value = 'index.php' + (/[?&]action=/.test(location.search) && !/signin=/.test(location.search) ? location.search : '?action=home');
    openModal(signin, button);
  }

  // saved: the whole card says so, then leaves on its own
  function thank(n) {
    card.classList.add('is-done'); title.textContent = 'Thank you, your rating is saved'; say('You gave ' + n + ' out of 5'); choose(n);
    clearTimeout(leave);
    leave = setTimeout(function go() {
      if (again.matches(':hover') || card.querySelector(':focus-visible')) { leave = setTimeout(go, 2000); return; }
      off = true; show(false);
    }, 6000);
  }
  function ask() { clearTimeout(leave); card.classList.remove('is-done'); title.textContent = question; say('Pick a step'); choose(0); }
  again.addEventListener('click', function () { ask(); buttons[0].focus({ preventScroll: true }); });

  function send(n) {
    var body = new FormData(); body.append('score', n); body.append('csrf_token', token);
    busy = true; say('Saving…');
    fetch('index.php?action=rate', { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) {
      if (r.redirected) { askLogin(n, null); throw 0; } // the session ended meanwhile
      return r.json();
    }).then(function (a) {
      if (!a.ok) throw 1;
      sent = true; drop(); thank(n);
    }).catch(function (e) { if (e !== 0) say('Not saved. Reload the page and try again.'); })
      .then(function () { busy = false; });
  }

  buttons.forEach(function (b, i) {
    b.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse' && !busy) { paint(i + 1); word.textContent = b.dataset.word; } });
    b.addEventListener('click', function () { if (busy) return; choose(i + 1); if (token) send(i + 1); else askLogin(i + 1, b); });
  });
  steps.addEventListener('pointerleave', function () { if (busy) return; paint(chosen); word.textContent = said; });

  function hidden() { try { return Date.now() - localStorage.getItem(HIDE) < 7 * 864e5; } catch (e) { return false; } }
  function close() {
    off = true; show(false); drop();
    if (!sent) try { localStorage.setItem(HIDE, Date.now()); } catch (e) { /* private mode */ }
  }
  card.querySelector('.kr-x').addEventListener('click', close);
  card.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  // back from the login with a choice made before it
  var kept = waiting();
  if (token && kept) { show(true); choose(kept); send(kept); return; }
  if (!('here' in card.dataset)) return;

  var byLink = function () {
    if (location.hash !== '#rate') return;
    try { localStorage.removeItem(HIDE); } catch (e) { /* private mode */ }
    off = true; ask(); show(true);
  };
  addEventListener('popstate', byLink); byLink(); // popstate: also when the same link is opened twice
  if (off || rated || hidden()) return;

  // the end of the page, reached by scrolling; it steps aside when the reader goes back up
  var ticking = false;
  addEventListener('scroll', function () {
    if (ticking || off) return;
    ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      var left = document.documentElement.scrollHeight - innerHeight - scrollY;
      if (left < 120 && scrollY > 200 && !document.querySelector('.kt-layer,.modal.open')) show(true);
      else if (left > 700) show(false);
    });
  }, { passive: true });
})();

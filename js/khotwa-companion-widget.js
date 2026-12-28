(function () {
  var root = document.getElementById('kcw-root');
  if (!root) return;

  var toggle = document.getElementById('kcw-toggle');
  var panel = document.getElementById('kcw-panel');
  var closeBtn = document.getElementById('kcw-close');
  var sizeBtn = document.getElementById('kcw-size');
  var resetBtn = document.getElementById('kcw-reset');
  var log = document.getElementById('kcw-messages');
  var form = document.getElementById('kcw-form');
  var input = document.getElementById('kcw-input');
  var sendBtn = document.getElementById('kcw-send');
  var chips = document.getElementById('kcw-chips');

  var uid = root.getAttribute('data-uid') || '0';
  var csrf = root.getAttribute('data-csrf') || '';
  var greeting = root.getAttribute('data-greeting') || '';
  var endpoint = root.getAttribute('data-endpoint') || 'index.php?action=so_companion_api';
  var clearUrl = root.getAttribute('data-clear') || 'index.php?action=so_companion_api_clear';

  var STORE_KEY = 'khotwa_kcw_state_v1';
  var busy = false;
  var state = { uid: uid, open: false, expanded: false, messages: [] };

  function loadState() {
    try {
      var raw = sessionStorage.getItem(STORE_KEY);
      if (raw) {
        var parsed = JSON.parse(raw);
        // Confidentiality: if the logged-in user changed, wipe the cached transcript immediately.
        if (parsed && parsed.uid === uid && Array.isArray(parsed.messages)) {
          state = parsed;
        }
      }
    } catch (e) {}
  }

  function saveState() {
    try {
      sessionStorage.setItem(STORE_KEY, JSON.stringify({
        uid: uid,
        open: !!state.open,
        expanded: !!state.expanded,
        messages: state.messages.slice(-30)
      }));
    } catch (e) {}
  }

  function scrollBottom() {
    log.scrollTop = log.scrollHeight;
  }

  function appendBubble(kind, text) {
    var div = document.createElement('div');
    div.className = 'kcw-msg kcw-msg-' + kind;
    div.textContent = text;
    log.appendChild(div);
    scrollBottom();
    return div;
  }

  function ensureGreeting() {
    if (!state.messages.length && greeting) {
      state.messages.push({ kind: 'bot', text: greeting });
      saveState();
    }
  }

  function renderAll() {
    log.innerHTML = '';
    state.messages.forEach(function (m) {
      appendBubble(m.kind, m.text);
    });
  }

  function setOpen(open) {
    state.open = !!open;
    root.classList.toggle('is-open', state.open);
    panel.hidden = !state.open;
    toggle.setAttribute('aria-expanded', state.open ? 'true' : 'false');
    if (state.open) {
      ensureGreeting();
      renderAll();
      setTimeout(function () { input.focus(); }, 60);
    }
    saveState();
  }

  function setExpanded(expanded) {
    state.expanded = !!expanded;
    root.classList.toggle('is-expanded', state.expanded);
    sizeBtn.setAttribute('title', state.expanded ? 'Normal size' : 'Expand chat');
    sizeBtn.setAttribute('aria-label', state.expanded ? 'Normal size' : 'Expand chat');
    saveState();
  }

  function sendMessage(text) {
    var clean = (text || '').trim();
    if (!clean || busy) return;

    busy = true;
    sendBtn.disabled = true;
    input.value = '';
    input.style.height = 'auto';

    state.messages.push({ kind: 'user', text: clean });
    appendBubble('user', clean);
    saveState();

    var typing = document.createElement('div');
    typing.className = 'kcw-msg kcw-msg-bot kcw-typing';
    typing.setAttribute('aria-label', 'Thinking');
    typing.innerHTML = '<span></span><span></span><span></span>';
    log.appendChild(typing);
    scrollBottom();

    var body = new URLSearchParams();
    body.set('csrf_token', csrf);
    body.set('message', clean);

    fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-CSRF-Token': csrf
      },
      body: body.toString(),
      credentials: 'same-origin'
    })
      .then(function (res) {
        return res.json().then(function (data) { return { status: res.status, data: data }; });
      })
      .then(function (res) {
        typing.remove();
        var data = res.data || {};
        var reply = data.reply || 'The AI assistant could not answer right now. Please try again shortly.';
        var kind = data.crisis ? 'crisis' : (data.ok ? 'bot' : 'error');
        state.messages.push({ kind: kind, text: reply });
        appendBubble(kind, reply);
        saveState();
      })
      .catch(function () {
        typing.remove();
        var msg = 'Connection problem. Please check that the AI service is running and try again.';
        state.messages.push({ kind: 'error', text: msg });
        appendBubble('error', msg);
        saveState();
      })
      .finally(function () {
        busy = false;
        sendBtn.disabled = false;
        input.focus();
      });
  }

  loadState();
  setExpanded(!!state.expanded);
  if (state.open) {
    setOpen(true);
  }

  toggle.addEventListener('click', function () { setOpen(true); });
  closeBtn.addEventListener('click', function () { setOpen(false); });
  sizeBtn.addEventListener('click', function () { setExpanded(!state.expanded); });

  resetBtn.addEventListener('click', function () {
    if (busy) return;
    var body = new URLSearchParams();
    body.set('csrf_token', csrf);
    fetch(clearUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-CSRF-Token': csrf
      },
      body: body.toString(),
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        greeting = (data && data.greeting) ? data.greeting : greeting;
      })
      .catch(function () {})
      .finally(function () {
        state.messages = [];
        ensureGreeting();
        renderAll();
        saveState();
        input.focus();
      });
  });

  if (chips) {
    chips.addEventListener('click', function (ev) {
      var btn = ev.target.closest('button[data-prompt]');
      if (!btn) return;
      sendMessage(btn.getAttribute('data-prompt'));
    });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    sendMessage(input.value);
  });

  input.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && !ev.shiftKey) {
      ev.preventDefault();
      sendMessage(input.value);
    }
  });

  input.addEventListener('input', function () {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 110) + 'px';
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && state.open) {
      setOpen(false);
    }
  });

  // Hide the floating bubble during the home intro (#hero) and island scene (.jw-stage)
  var asideScenes = {};
  function updateAside() {
    var hide = Object.keys(asideScenes).some(function (k) { return asideScenes[k]; });
    root.classList.toggle('is-aside', hide && !state.open);
  }
  function watchScene(selector) {
    var el = document.querySelector(selector);
    if (!el || !('IntersectionObserver' in window)) return;
    asideScenes[selector] = true;
    updateAside();
    new IntersectionObserver(function (entries) {
      asideScenes[selector] = entries[entries.length - 1].isIntersecting;
      updateAside();
    }, { rootMargin: '-50% 0px -49% 0px' }).observe(el);
  }
  watchScene('#hero');
  watchScene('.jw-stage');
})();

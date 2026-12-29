/* Support companion guide widget */
(function () {
  'use strict';

  var root = document.querySelector('[data-sg]');
  if (!root) return;

  var fab = root.querySelector('[data-sg-toggle]');
  var panel = root.querySelector('[data-sg-panel]');
  var closeBtn = root.querySelector('[data-sg-close]');
  var body = root.querySelector('[data-sg-body]');
  var form = root.querySelector('[data-sg-form]');
  var input = root.querySelector('[data-sg-input]');
  var sendBtn = root.querySelector('[data-sg-send]');
  var chipsBox = root.querySelector('[data-sg-chips]');

  var endpoint = root.getAttribute('data-url') || 'index.php?action=support_guide_chat';
  var tab = root.getAttribute('data-tab') || 'space';
  var csrf = root.getAttribute('data-csrf') || '';

  var history = [];
  var busy = false;

  function scrollBottom() {
    if (body) body.scrollTop = body.scrollHeight;
  }

  function addMessage(role, text, extra) {
    var box = document.createElement('div');
    box.className = 'sg-msg ' + (extra && extra.distress ? 'is-sos' : (role === 'user' ? 'is-user' : 'is-bot'));

    var p = document.createElement('div');
    p.textContent = text || '';
    box.appendChild(p);

    if (extra && extra.distress) {
      var call = document.createElement('a');
      call.className = 'sg-action';
      call.href = 'tel:190';
      call.textContent = 'Call SAMU 190';
      box.appendChild(call);
    }

    if (extra && extra.action && extra.action.route && extra.action.label) {
      var link = document.createElement('a');
      link.className = 'sg-action';
      link.href = 'index.php?action=' + encodeURIComponent(extra.action.route);
      link.textContent = extra.action.label;
      if (extra.distress) {
        link.style.marginLeft = '6px';
        link.style.background = '#d96b27';
      }
      box.appendChild(link);
    }

    body.appendChild(box);
    scrollBottom();
    return box;
  }

  function openPanel() {
    panel.hidden = false;
    fab.setAttribute('aria-expanded', 'true');
    if (input) input.focus();
  }

  function closePanel() {
    panel.hidden = true;
    fab.setAttribute('aria-expanded', 'false');
    fab.focus();
  }

  fab.addEventListener('click', function () {
    if (panel.hidden) openPanel();
    else closePanel();
  });

  if (closeBtn) {
    closeBtn.addEventListener('click', closePanel);
  }

  function sendText(text) {
    text = text.trim();
    if (!text || busy) return;
    busy = true;
    if (sendBtn) sendBtn.disabled = true;
    if (chipsBox) chipsBox.hidden = true;

    addMessage('user', text);
    if (input) input.value = '';

    var thinking = addMessage('assistant', 'Thinking…');

    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('message', text);
    fd.append('tab', tab);
    fd.append('history', JSON.stringify(history.slice(-6)));

    fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (thinking && thinking.parentNode) thinking.parentNode.removeChild(thinking);
        if (!res || !res.ok) {
          addMessage('assistant', (res && res.message) || 'Could not answer right now. Please try again.');
          return;
        }
        addMessage('assistant', res.reply || '', {
          distress: !!res.distress,
          action: res.action || null
        });
        if (!res.distress) {
          history.push({ role: 'user', content: text });
          history.push({ role: 'assistant', content: res.reply || '' });
          if (history.length > 12) history = history.slice(-12);
        }
      })
      .catch(function () {
        if (thinking && thinking.parentNode) thinking.parentNode.removeChild(thinking);
        addMessage('assistant', 'Connection issue. Please try again in a moment.');
      })
      .finally(function () {
        busy = false;
        if (sendBtn) sendBtn.disabled = false;
      });
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (input) sendText(input.value);
    });
  }

  if (chipsBox) {
    chipsBox.querySelectorAll('[data-sg-chip]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        sendText(chip.textContent || '');
      });
    });
  }
})();

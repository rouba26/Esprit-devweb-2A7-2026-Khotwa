/* Les Echos matching */
(function () {
  'use strict';

  var panel = document.querySelector('[data-echoes]');
  if (!panel) return;

  var inputId = panel.getAttribute('data-input') || 'contenu';
  var input = document.getElementById(inputId);
  var list = panel.querySelector('[data-echoes-list]');
  var distressBox = panel.querySelector('[data-echoes-distress]');
  var matchUrl = panel.getAttribute('data-match-url');
  var helpfulUrl = panel.getAttribute('data-helpful-url');
  var theme = panel.getAttribute('data-theme') || '';
  var csrf = panel.getAttribute('data-csrf') || '';

  if (!input || !list || !matchUrl) return;

  var timer = null;
  var lastQuery = '';
  var seenIds = [];

  function clearList() {
    while (list.firstChild) list.removeChild(list.firstChild);
  }

  function renderEchoes(echoes, hasMore) {
    clearList();
    if (!echoes || !echoes.length) {
      if (distressBox && distressBox.hidden) panel.hidden = true;
      return;
    }
    echoes.forEach(function (item) {
      if (item.id && seenIds.indexOf(item.id) === -1) {
        seenIds.push(item.id);
      }
      var card = document.createElement('div');
      card.className = 'ec-card';

      if (item.score) {
        var meta = document.createElement('small');
        meta.textContent = item.score > 10 ? ('Similarity · ' + item.score + '%') : 'Another voice from the circle';
        meta.style.display = 'block';
        meta.style.opacity = '0.75';
        meta.style.marginBottom = '4px';
        card.appendChild(meta);
      }

      var text = document.createElement('p');
      text.textContent = item.body || '';
      card.appendChild(text);

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ec-help-btn';
      btn.textContent = item.helped
        ? ('This helped me (' + item.helpful + ')')
        : (item.helpful > 0 ? ('This helped me · ' + item.helpful) : 'This helped me');
      if (item.helped) btn.disabled = true;

      btn.addEventListener('click', function () {
        if (!helpfulUrl || btn.disabled) return;
        btn.disabled = true;
        var fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('id', String(item.id));
        fetch(helpfulUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.ok) {
              btn.textContent = 'This helped me (' + res.helpful + ')';
            } else {
              btn.disabled = false;
            }
          })
          .catch(function () { btn.disabled = false; });
      });

      card.appendChild(btn);
      list.appendChild(card);
    });
    if (hasMore) {
      var more = document.createElement('button');
      more.type = 'button';
      more.className = 'ec-help-btn';
      more.style.marginTop = '8px';
      more.textContent = 'Show other messages';
      more.addEventListener('click', function () {
        runMatch(true);
      });
      list.appendChild(more);
    }
    panel.hidden = false;
  }

  function runMatch(rotate) {
    var val = input.value.trim();
    if (val.length < 12) {
      if (distressBox) distressBox.hidden = true;
      clearList();
      panel.hidden = true;
      lastQuery = '';
      seenIds = [];
      return;
    }
    if (!rotate && val === lastQuery) return;
    if (!rotate && val !== lastQuery) {
      seenIds = [];
    }
    lastQuery = val;

    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('text', val);
    fd.append('theme', theme);
    if (rotate && seenIds.length) {
      fd.append('exclude', seenIds.join(','));
    }

    fetch(matchUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.distress) {
          clearList();
          if (distressBox) {
            distressBox.textContent = res.message || 'If you are in danger, call SAMU 190.';
            distressBox.hidden = false;
          }
          panel.hidden = false;
          return;
        }
        if (distressBox) distressBox.hidden = true;
        if (res && res.ok) {
          if (res.resetCycle) seenIds = [];
          renderEchoes(res.echoes || [], !!res.hasMore);
        } else {
          panel.hidden = true;
        }
      })
      .catch(function () {
        panel.hidden = true;
      });
  }

  input.addEventListener('input', function () {
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function () { runMatch(false); }, 600);
  });
})();

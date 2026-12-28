/* M4 : confort uniquement (la validation réelle est faite côté serveur, en PHP). CSP : script externe, pas d'inline. */
(function () {
  'use strict';
  document.querySelectorAll('textarea[data-count]').forEach(function (t) {
    var max = parseInt(t.getAttribute('maxlength') || '0', 10);
    var out = document.createElement('div');
    out.className = 'hint';
    t.insertAdjacentElement('afterend', out);
    var update = function () { out.textContent = t.value.length + (max ? ' / ' + max : ''); };
    t.addEventListener('input', update);
    update();
  });

  document.querySelectorAll('form[data-sp-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var t = form.querySelector('textarea[name=contenu], textarea[name=lettre]');
      if (!t) { return; }
      var old = form.querySelector('.field-error');
      if (old) { old.remove(); }
      if (t.value.trim().length < 5) {
        e.preventDefault();
        var d = document.createElement('div');
        d.className = 'field-error';
        d.textContent = 'Write at least 5 characters.';
        t.insertAdjacentElement('afterend', d);
        t.focus();
      }
    });
  });
})();

/* ---------- anonymous preview ---------- */
(function () {
  'use strict';

  // "You'll appear as …" follows the anonymous switch
  document.querySelectorAll('form[data-anon-form]').forEach(function (form) {
    var box = form.querySelector('[data-anon-toggle]');
    var out = form.querySelector('[data-anon-preview] strong');
    var pv = form.querySelector('[data-anon-preview]');
    var name = pv ? pv.getAttribute('data-name') : '';
    if (!box || !out) { return; }
    var sync = function () { out.textContent = box.checked ? 'Anonymous member' : name; };
    box.addEventListener('change', sync);
    sync();
  });
})();

/* ---------- ready words, quick dates, live staircase ---------- */
(function () {
  'use strict';
  document.querySelectorAll('[data-starts]').forEach(function (box) {
    var t = document.getElementById(box.dataset.starts); box.hidden = false;
    box.addEventListener('click', function (e) {
      if (e.target.tagName !== 'BUTTON') { return; }
      var v = (t.value.trim() ? t.value.trim() + ' ' : '') + e.target.textContent + ' ';
      if (v.length > t.maxLength) { return; }
      t.value = v; t.focus(); t.dispatchEvent(new Event('input'));
    });
  });
  document.querySelectorAll('[data-dates]').forEach(function (box) {
    var d = document.getElementById(box.dataset.dates); box.hidden = false;
    box.addEventListener('click', function (e) { if (e.target.dataset.date) { d.value = e.target.dataset.date; } });
  });

  // the stairs follow what is typed and ticked
  var st = document.querySelector('[data-stairs]');
  if (st) {
    var rows = Array.prototype.slice.call(document.querySelectorAll('.sup-step-row')), ol = st.querySelector('ol'), vis = document.getElementById('vision');
    document.querySelector('.sup-form').addEventListener('input', function () {
      var on = rows.map(function (r) { return { t: r.querySelector('[type=text]').value.trim(), d: r.querySelector('[type=checkbox]').checked }; }).filter(function (r) { return r.t; });
      while (on.length < 3) { on.push({ t: '', d: false }); }
      st.style.setProperty('--n', on.length); ol.textContent = '';
      on.forEach(function (r, i) { var li = document.createElement('li'), sp = document.createElement('span'); li.style.setProperty('--i', i + 1); sp.textContent = r.t; if (r.d) { li.className = 'on'; } li.appendChild(sp); ol.appendChild(li); });
      if (vis.value.trim()) { st.querySelector('.sup-vision').textContent = vis.value; }
    });
  }
})();

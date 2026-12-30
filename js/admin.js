// KHOTWA back office: menu on phones, questions before deletions, small helpers for lists and forms.
(function () {
  'use strict';
  var d = document, $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };

  // menu on small screens
  var btn = d.querySelector('[data-menu]'), side = d.getElementById('side'), root = d.documentElement;
  function menu(on) { root.classList.toggle('menu-on', on); btn.setAttribute('aria-expanded', on); if (on) { side.querySelector('a').focus(); } else { btn.focus(); } }
  if (btn) {
    btn.addEventListener('click', function () { menu(!root.classList.contains('menu-on')); });
    d.querySelector('[data-menu-close]').addEventListener('click', function () { menu(false); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('menu-on')) { menu(false); } });
  }
  var tab = d.querySelector('.tabs [aria-current]'); if (tab) { var ta = tab.getBoundingClientRect(), tb = tab.parentNode.getBoundingClientRect(); tab.parentNode.scrollLeft += root.dir === 'rtl' ? ta.right - tb.right + 40 : ta.left - tb.left - 40; }

  // on phones each cell shows the name of its column
  $$('.tw').forEach(function (w) {
    var names = $$('thead th', w).map(function (h) { return h.textContent.trim(); }); if (!names.length) { return; }
    $$('tbody tr', w).forEach(function (r) { $$('td', r).forEach(function (c, i) { if (i && names[i] && !c.classList.contains('acts') && !c.hasAttribute('colspan')) { c.setAttribute('data-l', names[i]); } }); });
    w.classList.add('is-named');
  });
  $$('.cols').forEach(function (c) { if (c.children.length > 8) { c.classList.add('is-many'); } });

  // a question before anything that cannot be undone
  var box, yes, text, next;
  function ask(message, label, go) {
    if (!box) {
      box = d.createElement('dialog'); box.className = 'ask'; box.innerHTML = '<p id="ask-t"></p><div><button type="button" class="btn">Keep it</button><button type="button" class="btn btn-no"></button></div>';
      box.setAttribute('aria-labelledby', 'ask-t'); d.body.appendChild(box); text = box.querySelector('p'); yes = box.querySelector('.btn-no');
      box.querySelector('.btn').addEventListener('click', function () { box.close(); });
      box.addEventListener('click', function (e) { if (e.target === box) { box.close(); } });
      box.addEventListener('close', function () { next = null; });
      yes.addEventListener('click', function () { var f = next; box.close(); if (f) { f(); } });
    }
    text.textContent = message; yes.textContent = label; next = go; box.showModal();
  }
  d.addEventListener('submit', function (e) {
    var f = e.target, b = e.submitter, m = (b && b.getAttribute('data-confirm')) || f.getAttribute('data-confirm');
    if (m && f.dataset.sure !== '1') {
      e.preventDefault();
      var name = b ? (b.firstChild ? b.firstChild.textContent : b.textContent).trim() : 'Yes';
      ask(m, name, function () { f.dataset.sure = '1'; if (b) { f.requestSubmit(b); } else { f.requestSubmit(); } });
      return;
    }
    if (e.defaultPrevented) { delete f.dataset.sure; return; }
    if (f.method === 'post') { if (f.dataset.sent) { e.preventDefault(); return; } f.dataset.sent = '1'; setTimeout(function () { delete f.dataset.sent; }, 4000); } // no double click
  });

  // filters apply as soon as a choice is made
  $$('select[data-go]').forEach(function (s) { s.addEventListener('change', function () { s.form.requestSubmit(); }); });
  // a change of role is confirmed, then saved
  $$('select[data-ask]').forEach(function (s) {
    var old = s.value;
    s.addEventListener('change', function () {
      var v = s.value, t = s.options[s.selectedIndex].text; s.value = old;
      ask(s.getAttribute('data-ask').replace('%s', t), 'Change it', function () { s.value = v; s.form.requestSubmit(); });
    });
  });
  // fields that only make sense for one choice: data-if="field=value|value"
  $$('[data-if]').forEach(function (z) {
    var p = z.getAttribute('data-if').split('='), f = d.querySelector('[name="' + p[0] + '"]'); if (!f) { return; }
    function show() { z.hidden = p[1].split('|').indexOf(f.value) < 0; }
    f.addEventListener('change', show); show();
  });
  // unsaved text is not lost by a wrong click
  var dirty = false;
  $$('form[data-keep]').forEach(function (f) { f.addEventListener('input', function () { dirty = true; }); f.addEventListener('submit', function () { dirty = false; }); });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); } });
}());

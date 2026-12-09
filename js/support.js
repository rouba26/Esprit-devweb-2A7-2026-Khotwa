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
        d.textContent = 'Écris au moins 5 caractères.';
        t.insertAdjacentElement('afterend', d);
        t.focus();
      }
    });
  });
})();

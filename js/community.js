/* M6 : validation de confort côté navigateur (la vraie validation reste côté PHP). */
(function () {
  'use strict';
  var form = document.querySelector('form[data-m6]');
  if (!form) { return; }
  var isFr = document.documentElement.lang === 'fr';
  function t(en, fr) { return isFr ? fr : en; }

  function setError(el, msg) {
    var next = el.nextElementSibling;
    if (next && next.classList.contains('field-error')) { next.remove(); }
    el.classList.toggle('invalid', !!msg);
    if (msg) {
      var d = document.createElement('div');
      d.className = 'field-error';
      d.textContent = msg;
      el.insertAdjacentElement('afterend', d);
    }
    return !msg;
  }

  function check(el) {
    var n = el.name, v = el.value.trim(), m = '';
    if (n === 'titre') { if (v.length < 3 || v.length > 150) { m = t('3 to 150 characters.', '3 à 150 caractères.'); } }
    else if (n === 'description') { if (v.length > 2000) { m = t('2000 characters maximum.', '2000 caractères maximum.'); } }
    else if (n === 'campaign_id') { if (v === '') { m = t('Choose a campaign.', 'Choisissez une campagne.'); } }
    else if (n === 'date_event' || n === 'date_debut' || n === 'date_fin') { if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) { m = t('Choose a date.', 'Date obligatoire.'); } }
    else if (n === 'heure') { if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(v)) { m = t('Use the HH:MM format.', 'Format HH:MM.'); } }
    else if (n === 'lieu') { if (v.length < 2 || v.length > 150) { m = t('2 to 150 characters.', '2 à 150 caractères.'); } }
    else if (n === 'ville') { if (v.length > 100) { m = t('100 characters maximum.', '100 caractères maximum.'); } }
    else if (n === 'capacite') { if (!/^\d+$/.test(v) || +v < 1 || +v > 10000) { m = t('A whole number between 1 and 10,000.', 'Nombre entier entre 1 et 10 000.'); } }
    else if (n === 'support_goal') { if (!/^\d+$/.test(v) || +v < 1 || +v > 100000) { m = t('A whole number between 1 and 100,000.', 'Nombre entier entre 1 et 100 000.'); } }
    else if (n === 'image' && el.files && el.files.length) {
      var f = el.files[0];
      if (f.size > 2 * 1024 * 1024 || ['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) < 0) { m = t('JPG, PNG or WEBP image, 2 MB maximum.', 'Image JPG, PNG ou WEBP, 2 Mo maximum.'); }
    }
    return setError(el, m);
  }

  var fields = Array.prototype.slice.call(form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea'));
  fields.forEach(function (el) { el.addEventListener('blur', function () { check(el); }); });
  form.addEventListener('submit', function (e) {
    var ok = true, first = null;
    fields.forEach(function (el) { if (!check(el)) { ok = false; first = first || el; } });
    var a = form.querySelector('[name=date_debut]'), b = form.querySelector('[name=date_fin]');
    if (ok && a && b && b.value < a.value) { setError(b, t('The end must be after the start.', 'La fin doit être après le début.')); ok = false; first = b; }
    if (!ok) { e.preventDefault(); if (first) { first.focus(); } }
  });
})();

// Contact page: letters left, and no double sending
(function () {
  var form = document.querySelector('.pc-form');
  if (!form) return;
  var area = form.message, left = form.querySelector('[data-left]'), send = form.querySelector('.btn');
  var count = function () { var n = area.maxLength - area.value.length; left.hidden = n > 300; left.textContent = n + ' characters left'; };
  area.addEventListener('input', count); count();
  form.addEventListener('submit', function () { send.disabled = true; send.textContent = 'Sending…'; });
  addEventListener('pageshow', function (e) { if (e.persisted) { send.disabled = false; send.textContent = 'Send'; } });
})();

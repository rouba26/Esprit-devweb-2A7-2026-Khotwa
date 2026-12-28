// While the model writes: show a short notice and prevent a second send.
(function () {
  var form = document.querySelector('form[data-wait]');
  if (!form) { return; }
  form.addEventListener('submit', function () {
    var note = document.querySelector('.tk-wait'), button = form.querySelector('button[type=submit]');
    if (note) { note.hidden = false; }
    setTimeout(function () { button.disabled = true; }, 0);
  });
}());

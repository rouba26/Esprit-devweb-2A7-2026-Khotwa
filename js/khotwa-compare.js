// Slider between two pictures (public Recovery Journey page)
document.querySelectorAll('[data-compare]').forEach(function (box) {
  var input = box.querySelector('input'), set = function () { box.style.setProperty('--at', input.value + '%'); };
  input.addEventListener('input', set); set();
});

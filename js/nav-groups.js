// Menu entries that open a small list of links ("Medical network", "Awareness & Community")
(function () {
  var groups = Array.prototype.slice.call(document.querySelectorAll('[data-nav-group]'));
  if (!groups.length) return;
  var setOpen = function (group, open) {
    group.classList.toggle('open', open);
    group.querySelector('.nav-group-btn').setAttribute('aria-expanded', open ? 'true' : 'false');
  };
  var closeAll = function (except) {
    groups.forEach(function (g) { if (g !== except) setOpen(g, false); });
  };
  groups.forEach(function (group) {
    var button = group.querySelector('.nav-group-btn');
    button.addEventListener('click', function () {
      // in the ☰ menu (phones, small screens) the links are always shown under the title
      if (getComputedStyle(group.querySelector('.nav-menu')).position === 'static') return;
      var open = !group.classList.contains('open');
      closeAll(group);
      setOpen(group, open);
      if (open) group.querySelector('.nav-menu a').focus({ preventScroll: true });
    });
    group.addEventListener('mouseleave', function () { setOpen(group, false); });
    group.addEventListener('focusout', function (event) {
      if (!group.contains(event.relatedTarget)) setOpen(group, false);
    });
  });
  document.addEventListener('click', function (event) {
    if (!event.target.closest('[data-nav-group]')) closeAll(null);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var open = groups.filter(function (g) { return g.classList.contains('open') || g.contains(document.activeElement); })[0];
    closeAll(null);
    if (open) open.querySelector('.nav-group-btn').focus({ preventScroll: true });
  });
})();

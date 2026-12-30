// KHOTWA: decide once how much motion this device can afford.
// tier-high: full 3D + smooth scroll · tier-low: lighter 3D, no blur · tier-flat: no 3D, no smooth scroll.
// Loaded in <head> (no inline scripts: the CSP only allows 'self').
(function () {
  var d = document.documentElement, n = navigator;
  var cores = n.hardwareConcurrency || 4;
  var mem = n.deviceMemory || 4;                       // Chromium only; others assume 4 GB
  var saveData = !!(n.connection && n.connection.saveData);
  var slowNet = !!(n.connection && /(^|-)2g$/.test(n.connection.effectiveType || ''));
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var small = Math.min(screen.width, screen.height) < 500;
  var tier = 'high';
  if (reduce || saveData || slowNet || cores <= 2 || mem <= 2) tier = 'flat';
  else if (cores <= 4 || mem <= 4 || small) tier = 'low';
  d.classList.add('tier-' + tier);
  d.setAttribute('data-tier', tier);
  window.KH_TIER = tier;
  if (tier !== 'flat' && window.WebGL2RenderingContext) d.classList.add('kh-3d'); // room for the 3D opening
})();

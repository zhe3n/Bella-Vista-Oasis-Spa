(function () {
  'use strict';
  var header = document.getElementById('bvh');
  var toggle = header && header.querySelector('.bvh-toggle');
  var panel = document.getElementById('bvhNav');
  if (!toggle || !panel) return;

  function set(open) {
    panel.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  }
  toggle.addEventListener('click', function () { set(!panel.classList.contains('open')); });
  panel.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
  document.addEventListener('click', function (e) { if (!header.contains(e.target)) set(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 1180) set(false); });
})();
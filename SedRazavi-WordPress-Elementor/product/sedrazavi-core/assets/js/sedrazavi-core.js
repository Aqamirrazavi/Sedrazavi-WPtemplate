(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('sedr-js');
  if (reduce) document.documentElement.classList.add('sedr-reduced-motion');
  document.addEventListener('click', function (event) {
    var trigger = event.target.closest('[data-sedr-menu-trigger]');
    if (!trigger) return;
    var targetId = trigger.getAttribute('aria-controls');
    var panel = targetId ? document.getElementById(targetId) : null;
    if (!panel) return;
    var open = trigger.getAttribute('aria-expanded') === 'true';
    trigger.setAttribute('aria-expanded', String(!open));
    panel.hidden = open;
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-sedr-menu-trigger][aria-expanded="true"]').forEach(function (trigger) {
      trigger.setAttribute('aria-expanded', 'false');
      var id = trigger.getAttribute('aria-controls');
      var panel = id ? document.getElementById(id) : null;
      if (panel) panel.hidden = true;
      trigger.focus();
    });
  });
})();

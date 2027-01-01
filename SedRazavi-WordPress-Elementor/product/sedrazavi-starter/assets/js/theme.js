(function () {
  'use strict';
  var trigger = document.querySelector('[data-sedr-menu-trigger]');
  if (!trigger) return;
  var panel = document.getElementById(trigger.getAttribute('aria-controls'));
  if (!panel) return;
  function closeMenu(returnFocus) {
    trigger.setAttribute('aria-expanded', 'false');
    panel.hidden = true;
    if (returnFocus) trigger.focus();
  }
  trigger.addEventListener('click', function () {
    var open = trigger.getAttribute('aria-expanded') === 'true';
    trigger.setAttribute('aria-expanded', String(!open));
    panel.hidden = open;
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') closeMenu(true);
  });
  document.addEventListener('click', function (event) {
    if (trigger.getAttribute('aria-expanded') !== 'true') return;
    if (!panel.contains(event.target) && !trigger.contains(event.target)) closeMenu(false);
  });
  window.addEventListener('resize', function () {
    if (window.innerWidth > 800) closeMenu(false);
  });
})();

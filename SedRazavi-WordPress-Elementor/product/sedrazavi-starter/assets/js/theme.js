(function () {
  'use strict';
  var trigger = document.querySelector('[data-sedr-menu-trigger]');
  var panel = trigger ? document.getElementById(trigger.getAttribute('aria-controls')) : null;
  function closeMenu(returnFocus) {
    if (!trigger || !panel) return;
    trigger.setAttribute('aria-expanded', 'false');
    panel.hidden = true;
    if (returnFocus) trigger.focus();
  }
  if (trigger && panel) {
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
    window.addEventListener('resize', function () { if (window.innerWidth > 800) closeMenu(false); });
  }
  var themeButton = document.querySelector('[data-sedr-theme-toggle]');
  var root = document.documentElement;
  function setTheme(theme) {
    root.setAttribute('data-sedr-theme', theme);
    if (themeButton) {
      themeButton.setAttribute('aria-pressed', String(theme === 'light'));
      themeButton.setAttribute('aria-label', theme === 'light' ? 'فعال‌کردن حالت تاریک' : 'فعال‌کردن حالت روشن');
    }
  }
  var saved = null;
  try { saved = window.localStorage.getItem('sedrazavi-theme'); } catch (error) {}
  setTheme(saved === 'light' ? 'light' : 'dark');
  if (themeButton) themeButton.addEventListener('click', function () {
    var next = root.getAttribute('data-sedr-theme') === 'light' ? 'dark' : 'light';
    setTheme(next);
    try { window.localStorage.setItem('sedrazavi-theme', next); } catch (error) {}
  });
})();

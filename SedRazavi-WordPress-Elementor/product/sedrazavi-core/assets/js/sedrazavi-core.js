(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('sedr-js');
  if (reduce) document.documentElement.classList.add('sedr-reduced-motion');
})();

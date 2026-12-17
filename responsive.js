// Mobile menu helpers: the menu itself is a native <details>, this only tidies its state.
(function () {
  function close() { document.querySelectorAll('details.mnav[open]').forEach(function (d) { d.open = false; }); }
  window.addEventListener('pageshow', function (e) { if (e.persisted) close(); });
  window.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  var wide = window.matchMedia('(min-width:1024px)');
  (wide.addEventListener ? wide.addEventListener.bind(wide, 'change') : wide.addListener.bind(wide))(function (e) { if (e.matches) close(); });
})();

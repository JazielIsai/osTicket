/*
 * Sidebar navigation for the agent panel (include/staff/header.inc.php).
 * Collapse to icons on desktop (remembered), slide-in drawer on mobile.
 * Handlers are delegated because pjax replaces the sidebar on navigation.
 */
(function () {
  var KEY = 'ap-sidebar', root = document.documentElement;

  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target : null;
    if (!t) return;
    if (t.closest('.ap-sb-collapse')) {
      if (window.matchMedia('(max-width: 900px)').matches) {
        root.classList.remove('ap-sb-open');
        return;
      }
      var collapsed = root.classList.toggle('ap-sb-collapsed');
      try { localStorage.setItem(KEY, collapsed ? 'collapsed' : 'expanded'); } catch (err) {}
    } else if (t.closest('.ap-sb-open')) {
      root.classList.add('ap-sb-open');
    } else if (t.closest('.ap-sb-scrim') || (t.closest('#ap-sidebar a[href]') && !t.closest('a[href="#"]'))) {
      root.classList.remove('ap-sb-open');
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') root.classList.remove('ap-sb-open');
  });

  // Queue counts load on the first hover in scp.js; the list is always
  // visible here, so ask for them as soon as the page is ready.
  function loadCounts() {
    var $ = window.jQuery;
    if ($) $('#ap-sidebar #customQ_nav li.item').first().trigger('mouseenter');
  }
  window.addEventListener('load', function () { setTimeout(loadCounts, 200); });
  document.addEventListener('pjax:end', function () { setTimeout(loadCounts, 200); });

})();

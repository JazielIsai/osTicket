/*
 * Light / dark appearance for the Apple theme.
 * The inline snippet in include/apple-theme.inc.php applies the saved
 * choice before first paint; this file adds the toggle button and keeps
 * following the system appearance while no choice is saved.
 */
(function () {
  var KEY = 'ap-theme', root = document.documentElement,
      media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function saved() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function current() { return saved() || (media && media.matches ? 'dark' : 'light'); }
  function apply(theme) {
    root.setAttribute('data-theme', theme);
    var btns = document.querySelectorAll('.ap-theme-toggle');
    for (var i = 0; i < btns.length; i++) {
      var dark = theme === 'dark';
      btns[i].setAttribute('aria-pressed', dark ? 'true' : 'false');
      btns[i].title = dark ? btns[i].dataset.light : btns[i].dataset.dark;
      btns[i].setAttribute('aria-label', btns[i].title);
      btns[i].firstChild.className = dark ? 'icon-sun' : 'icon-moon';
    }
  }

  if (media) {
    var onChange = function () { if (!saved()) apply(current()); };
    media.addEventListener ? media.addEventListener('change', onChange) : media.addListener(onChange);
  }
  // Pages in other tabs or in the inbox preview follow along.
  window.addEventListener('storage', function (e) { if (e.key === KEY) apply(current()); });

  function addToggle() {
    var host = document.querySelector('#header p#info')
      || document.querySelector('.ap-account')
      || document.querySelector('#loginBody #brickwall, #loginBox');
    if (!host || host.querySelector('.ap-theme-toggle')) return;
    var lang = (root.lang || '').slice(0, 2), es = lang === 'es';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'ap-theme-toggle no-pjax';
    btn.dataset.dark = es ? 'Usar modo oscuro' : 'Use dark mode';
    btn.dataset.light = es ? 'Usar modo claro' : 'Use light mode';
    btn.appendChild(document.createElement('i'));
    btn.addEventListener('click', function () {
      var next = current() === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem(KEY, next); } catch (e) {}
      apply(next);
    });
    host.insertBefore(btn, host.firstChild);
    apply(current());
  }

  if (document.readyState === 'loading')
    document.addEventListener('DOMContentLoaded', addToggle);
  else
    addToggle();
  // The agent panel swaps #header content on PJAX navigation.
  document.addEventListener('pjax:end', addToggle);
})();

/*
 * Accessible names for controls that only show an icon or sit next to a
 * text cell instead of a <label>. Screen readers otherwise announce them
 * as a bare "link", "checkbox" or "combo box".
 */
(function () {
  function text(el) { return (el && el.textContent || '').replace(/\s+/g, ' ').replace(/[:*]\s*$/, '').trim(); }
  function label() {
    var es = (document.documentElement.lang || '').toLowerCase().indexOf('es') === 0;
    document.querySelectorAll('a, button').forEach(function (el) {
      if (el.getAttribute('aria-label') || text(el)) return;
      var t = el.getAttribute('data-original-title') || el.getAttribute('title') || el.getAttribute('data-title');
      if (t) el.setAttribute('aria-label', t);
    });
    document.querySelectorAll('input:not([type=hidden]), select, textarea').forEach(function (el) {
      if (el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.closest('label')) return;
      if (el.id && document.querySelector('label[for="' + el.id + '"]')) return;
      var t = '';
      if (el.name === 'tids[]') {
        var row = el.closest('tr'), num = row && row.querySelector('a.preview');
        t = (es ? 'Seleccionar ticket ' : 'Select ticket ') + (num ? '#' + text(num) : '');
      } else if (el.type === 'checkbox' && el.closest('tr')) {
        t = es ? 'Seleccionar fila' : 'Select row';
      } else {
        var td = el.closest('td'), prev = td && td.previousElementSibling;
        t = text(prev) || el.getAttribute('placeholder') || el.getAttribute('data-placeholder') || '';
        if (!t && el.name === 'query') t = es ? 'Buscar' : 'Search';
      }
      if (t) el.setAttribute('aria-label', t);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { setTimeout(label, 0); });
  else setTimeout(label, 0);
  document.addEventListener('pjax:end', function () { setTimeout(label, 0); });
})();

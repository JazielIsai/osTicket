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

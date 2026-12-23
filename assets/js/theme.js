(function () {
  var STORAGE_KEY = 'nero-theme';

  function currentMode() {
    return document.documentElement.getAttribute('data-theme-mode') === 'dark' ? 'dark' : 'light';
  }

  function applyMode(mode, persist) {
    var dark = mode === 'dark';
    if (dark) {
      document.documentElement.setAttribute('data-theme-mode', 'dark');
    } else {
      document.documentElement.removeAttribute('data-theme-mode');
    }

    if (persist) {
      try {
        localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light');
      } catch (e) {}
    }

    document.querySelectorAll('[data-theme-toggle]').forEach(function (tombol) {
      var ikon = tombol.querySelector('i');
      if (ikon) {
        ikon.className = dark ? 'bx bx-sun bx-sm' : 'bx bx-moon bx-sm';
      }
      tombol.setAttribute('title', dark ? 'Mode terang' : 'Mode gelap');
      tombol.setAttribute('aria-label', dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
    });

    document.dispatchEvent(new CustomEvent('nero-theme-change', { detail: dark ? 'dark' : 'light' }));
  }

  function init() {
    applyMode(currentMode(), false);
    document.querySelectorAll('[data-theme-toggle]').forEach(function (tombol) {
      tombol.addEventListener('click', function () {
        applyMode(currentMode() === 'dark' ? 'light' : 'dark', true);
      });
    });
  }

  window.neroTheme = {
    current: currentMode,
    apply: applyMode
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

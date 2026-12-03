(function initDesign() {
  const themes = ['simple', 'cool', 'pop'];
  const labels = { simple: 'シンプル', cool: 'クールブラック', pop: 'ポップ' };
  const options = document.querySelectorAll('[data-theme-option]');
  const applyBtn = document.querySelector('[data-theme-apply]');
  const statusEl = document.querySelector('[data-theme-status]');
  let chosen = 'simple';
  try {
    const stored = localStorage.getItem('quiz-theme');
    if (themes.includes(stored)) chosen = stored;
  } catch (e) {}

  function render() {
    options.forEach(function (btn) {
      const on = btn.dataset.themeOption === chosen;
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-checked', on ? 'true' : 'false');
      btn.tabIndex = on ? 0 : -1;
    });
  }

  function choose(theme, focus) {
    chosen = theme;
    if (statusEl) statusEl.textContent = '';
    render();
    if (focus) {
      const btn = document.querySelector('[data-theme-option="' + theme + '"]');
      if (btn) btn.focus();
    }
  }

  options.forEach(function (btn, i) {
    btn.addEventListener('click', function () {
      choose(btn.dataset.themeOption, false);
    });
    btn.addEventListener('keydown', function (event) {
      const step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[event.key];
      if (!step) return;
      event.preventDefault();
      const next = options[(i + step + options.length) % options.length];
      choose(next.dataset.themeOption, true);
    });
  });

  if (applyBtn) {
    applyBtn.addEventListener('click', function () {
      try {
        localStorage.setItem('quiz-theme', chosen);
      } catch (e) {}
      document.documentElement.setAttribute('data-theme', chosen);
      document.body.setAttribute('data-theme', chosen);
      render();
      if (statusEl) statusEl.textContent = '「' + labels[chosen] + '」を適用しました。';
    });
  }

  render();
})();

(function () {
  const toc = document.querySelector('[data-guide-toc]');
  if (toc) {
    const wide = window.matchMedia('(min-width: 900px)');
    const syncToc = () => {
      toc.open = wide.matches;
    };
    syncToc();
    wide.addEventListener('change', syncToc);

    toc.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        if (!wide.matches) toc.open = false;
      });
    });

    const links = new Map();
    toc.querySelectorAll('a[href^="#"]').forEach((link) => {
      links.set(link.getAttribute('href').slice(1), link);
    });
    const sections = [...links.keys()]
      .map((id) => document.getElementById(id))
      .filter(Boolean);

    const markCurrent = () => {
      const offset = (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--it1-header-h'), 10) || 64) + 40;
      let current = sections[0];
      sections.forEach((section) => {
        if (section.getBoundingClientRect().top <= offset) current = section;
      });
      links.forEach((link, id) => {
        const on = current && current.id === id;
        link.classList.toggle('is-current', on);
        if (on) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      });
    };
    let ticking = false;
    window.addEventListener('scroll', () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => {
        markCurrent();
        ticking = false;
      });
    }, { passive: true });
    markCurrent();
  }

  document.querySelectorAll('[data-guide-predict]').forEach((button) => {
    const scope = button.closest('[data-guide-examples]');
    if (!scope) return;
    button.addEventListener('click', () => {
      const hide = button.getAttribute('aria-pressed') !== 'true';
      scope.classList.toggle('is-predict', hide);
      button.setAttribute('aria-pressed', String(hide));
      button.textContent = hide ? '出力を表示する' : '出力を隠して予想する';
    });
  });
})();

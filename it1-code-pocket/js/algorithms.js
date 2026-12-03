(function () {
  const filter = document.querySelector('[data-algo-filter]');
  const grid = document.querySelector('[data-algo-grid]');
  if (!filter || !grid) return;
  const buttons = filter.querySelectorAll('button[data-cat]');
  const cards = grid.querySelectorAll('[data-cat]');

  function apply(cat) {
    buttons.forEach(function (btn) {
      const on = btn.dataset.cat === cat;
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    cards.forEach(function (card) {
      card.hidden = cat !== 'all' && card.dataset.cat !== cat;
    });
  }

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      apply(btn.dataset.cat);
    });
  });
})();

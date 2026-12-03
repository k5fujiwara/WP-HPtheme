function applySavedTheme() {
  const savedTheme = localStorage.getItem('quiz-theme');
  if (['simple', 'cool', 'pop'].includes(savedTheme)) {
    document.documentElement.setAttribute('data-theme', savedTheme);
    document.body.setAttribute('data-theme', savedTheme);
  }
}

function it1HomeUrl() {
  if (window.IT1_HP && window.IT1_HP.quizHome) return window.IT1_HP.quizHome;
  const match = window.location.pathname.match(/^(.*?\/it1-code-pocket)(?:\/|$)/);
  return window.location.origin + (match ? match[1] : '/it1-code-pocket') + '/';
}

function renderSiteFooter() {
  const mount = document.getElementById('site-footer');
  if (!mount) return;

  const home = it1HomeUrl();
  const hp = window.IT1_HP || {};
  const siteName = hp.siteName || document.title || 'IT1-CODE-POCKET';
  const year = hp.year || String(new Date().getFullYear());
  const copyright = `© ${year} ${siteName}`;

  const examples = hp.examples || (home + 'question-examples/');
  const guide = hp.guide || (home + 'study-guide/');
  const privacy = hp.privacy || '/privacy-policy/';
  const terms = hp.disclaimer || '/disclaimer/';

  mount.innerHTML = `
    <footer class="site-footer">
      <div class="site-footer-inner">
        <p class="site-footer-copy">${copyright}</p>
        <nav class="site-footer-links" aria-label="サイト情報">
          <a href="${examples}">問題例と解き方</a>
          <a href="${guide}">学習ガイド</a>
          <a href="${privacy}">プライバシーポリシー</a>
          <a href="${terms}">免責事項 / 広告表記</a>
        </nav>
      </div>
    </footer>
  `;
}

document.addEventListener('DOMContentLoaded', () => {
  applySavedTheme();
  renderSiteFooter();
});

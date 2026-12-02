(function () {
  'use strict';

  var form = document.querySelector('[data-contact-form]');
  if (!form || !window.fetch || !window.URLSearchParams) return;

  var submitBtn = form.querySelector('[data-contact-submit]');
  var statusEl = form.querySelector('[data-contact-status]');
  var doneEl = document.querySelector('[data-contact-done]');
  var honeypot = form.querySelector('[data-contact-hp]');
  var startedAt = Date.now();
  var submitLabel = submitBtn ? submitBtn.innerHTML : '';
  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function messageFor(field) {
    var value = field.type === 'checkbox' ? field.checked : field.value.trim();
    if (field.id === 'contact-email') {
      if (!value) return 'メールアドレスを入力してください。';
      if (!EMAIL_RE.test(value)) return 'メールアドレスの形式をご確認ください。';
    }
    if (field.id === 'contact-type' && !value) return 'お問い合わせ種別を選択してください。';
    if (field.id === 'contact-detail' && !value) return 'お問い合わせ詳細を入力してください。';
    if (field.id === 'contact-consent' && !value) return '個人情報の取り扱いへの同意が必要です。';
    return '';
  }

  function showError(field, message) {
    var errorEl = document.getElementById(field.id + '-error');
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    if (!errorEl) return;
    errorEl.textContent = message;
    errorEl.hidden = !message;
  }

  function validate() {
    var firstInvalid = null;
    form.querySelectorAll('[required]').forEach(function (field) {
      var message = messageFor(field);
      showError(field, message);
      if (message && !firstInvalid) firstInvalid = field;
    });
    return firstInvalid;
  }

  function setStatus(message, isError) {
    if (!statusEl) return;
    statusEl.innerHTML = message;
    statusEl.hidden = !message;
    statusEl.classList.toggle('is-error', !!isError);
  }

  function setSending(sending) {
    if (!submitBtn) return;
    submitBtn.disabled = sending;
    submitBtn.innerHTML = sending ? '送信中…' : submitLabel;
  }

  function showDone() {
    form.hidden = true;
    if (!doneEl) return;
    doneEl.hidden = false;
    doneEl.focus({ preventScroll: true });
    var shell = document.querySelector('.site-header-shell');
    var offset = shell ? shell.getBoundingClientRect().bottom : 0;
    var top = doneEl.getBoundingClientRect().top + window.scrollY - offset - 16;
    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
  }

  form.querySelectorAll('[required]').forEach(function (field) {
    var eventName = field.type === 'checkbox' || field.tagName === 'SELECT' ? 'change' : 'blur';
    field.addEventListener(eventName, function () {
      showError(field, messageFor(field));
    });
    field.addEventListener('input', function () {
      if (field.getAttribute('aria-invalid') === 'true') showError(field, messageFor(field));
    });
  });

  form.addEventListener('reset', function () {
    form.querySelectorAll('[required]').forEach(function (field) {
      showError(field, '');
      field.removeAttribute('aria-invalid');
    });
    setStatus('', false);
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    setStatus('', false);

    var firstInvalid = validate();
    if (firstInvalid) {
      firstInvalid.focus();
      return;
    }

    // ボット対策：見えない欄が埋まっている、または表示から3秒未満の送信は送らずに完了扱い
    if ((honeypot && honeypot.value) || Date.now() - startedAt < 3000) {
      showDone();
      return;
    }

    var body = new URLSearchParams(new FormData(form));
    body.append('fvv', '1');
    setSending(true);

    // Google フォームは送信元へ結果を返さない（no-cors）ため、通信エラーがなければ完了とみなす
    fetch(form.action, { method: 'POST', mode: 'no-cors', body: body })
      .then(function () {
        form.reset();
        showDone();
      })
      .catch(function () {
        var fallback = document.querySelector('.contact-side__fallback-text a, .contact-side__fallback a');
        var link = fallback ? ' <a href="' + fallback.href + '" target="_blank" rel="noopener noreferrer external">Googleフォーム</a>から送信してください。' : '';
        setStatus('送信できませんでした。通信環境をご確認のうえ、もう一度お試しいただくか、' + link, true);
      })
      .then(function () {
        setSending(false);
      });
  });
})();

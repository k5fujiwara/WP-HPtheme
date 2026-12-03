/**
 * 動画で学ぶ：カードを押したときだけ YouTube 公式プレーヤーをモーダルに作る。
 * 自動再生はしない（再生は利用者がプレーヤー上で開始する）。閉じたら iframe を取り除いて再生を止める。
 */
(function () {
    'use strict';

    var modal = document.getElementById('k5v-modal');
    if (!modal) return;

    var dialog = modal.querySelector('.k5v-modal__dialog');
    var titleEl = modal.querySelector('#k5v-modal-title');
    var player = modal.querySelector('[data-k5v-player]');
    var youtubeLink = modal.querySelector('[data-k5v-youtube]');
    var VIDEO_ID = /^[A-Za-z0-9_-]{11}$/;
    var lastTrigger = null;
    var savedScrollY = 0;

    function sendEvent(name, params) {
        if (typeof window.gtag === 'function') {
            window.gtag('event', name, params);
        } else if (Array.isArray(window.dataLayer)) {
            window.dataLayer.push(Object.assign({ event: name }, params));
        }
    }

    function lockScroll() {
        savedScrollY = window.scrollY || window.pageYOffset || 0;
        var body = document.body;
        body.style.position = 'fixed';
        body.style.top = -savedScrollY + 'px';
        body.style.left = '0';
        body.style.right = '0';
        body.style.width = '100%';
    }

    function unlockScroll() {
        var body = document.body;
        body.style.position = '';
        body.style.top = '';
        body.style.left = '';
        body.style.right = '';
        body.style.width = '';
        var root = document.documentElement;
        var prevBehavior = root.style.scrollBehavior;
        root.style.scrollBehavior = 'auto';
        window.scrollTo(0, savedScrollY);
        root.style.scrollBehavior = prevBehavior;
    }

    function buildIframe(videoId, title) {
        var params = new URLSearchParams({ rel: '0', playsinline: '1', enablejsapi: '1' });
        if (window.location.origin && window.location.origin.indexOf('http') === 0) {
            params.set('origin', window.location.origin);
        }
        var iframe = document.createElement('iframe');
        iframe.src = 'https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?' + params.toString();
        iframe.title = 'YouTube動画プレーヤー：' + title;
        iframe.allow = 'accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        iframe.setAttribute('allowfullscreen', '');
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        return iframe;
    }

    function focusables() {
        return Array.prototype.filter.call(
            dialog.querySelectorAll('a[href], button:not([disabled]), iframe, [tabindex]:not([tabindex="-1"])'),
            function (el) { return el.offsetParent !== null || el.tagName === 'IFRAME'; }
        );
    }

    function open(trigger) {
        var videoId = trigger.getAttribute('data-video-id') || '';
        if (!VIDEO_ID.test(videoId)) return false;

        var title = trigger.getAttribute('data-video-title') || '';
        var isStandard = trigger.getAttribute('data-video-layout') === 'standard';

        player.textContent = '';
        player.appendChild(buildIframe(videoId, title));
        titleEl.textContent = title;
        youtubeLink.href = trigger.href;
        dialog.classList.toggle('is-standard', isStandard);

        lastTrigger = trigger;
        if (modal.hidden) lockScroll();
        modal.hidden = false;
        dialog.focus();

        sendEvent('video_card_click', {
            video_id: videoId,
            video_title: title,
            video_type: trigger.getAttribute('data-video-type') || 'unknown',
            placement: trigger.getAttribute('data-placement') || '',
            position: parseInt(trigger.getAttribute('data-position') || '0', 10) || 0
        });
        return true;
    }

    function close() {
        if (modal.hidden) return;
        player.textContent = '';
        modal.hidden = true;
        unlockScroll();
        if (lastTrigger && document.contains(lastTrigger)) {
            lastTrigger.focus({ preventScroll: true });
        }
        lastTrigger = null;
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var trigger = event.target.closest('[data-k5v-open]');
        if (trigger && open(trigger)) {
            event.preventDefault();
        }
    });

    modal.addEventListener('click', function (event) {
        if (event.target.closest('[data-k5v-close]')) close();
    });

    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (event.key !== 'Tab') return;

        var items = focusables();
        if (!items.length) return;
        var first = items[0];
        var last = items[items.length - 1];
        var active = document.activeElement;
        if (active === dialog || !dialog.contains(active)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        } else if (event.shiftKey && active === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && active === last) {
            event.preventDefault();
            first.focus();
        }
    });
})();

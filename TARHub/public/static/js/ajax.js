/* TARHub Zero-Refresh AJAX Navigation, Form & Live Chat Engine */
(() => {
    const parser = new DOMParser();
    let activeController = null;
    let chatPollTimer = null;

    const getBar = () => {
        let bar = document.getElementById('tarhub-progress');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'tarhub-progress';
            bar.className = 'ajax-progress';
            document.body.appendChild(bar);
        }
        return bar;
    };

    const setLoading = (loading) => {
        const bar = getBar();
        const main = document.querySelector('main.page-main');
        bar.classList.toggle('active', loading);
        main?.classList.toggle('is-loading', loading);
    };

    const shouldSkipUrl = (url) => {
        if (url.origin !== window.location.origin) return true;
        return /\/(export|receipts\/\d+|api\/)/.test(url.pathname);
    };

    const scrollChatBottom = () => {
        const list = document.querySelector('[data-chat-messages], .chat-shell section > div:nth-child(2)');
        if (list) list.scrollTop = list.scrollHeight;
    };

    const startChatPolling = () => {
        if (chatPollTimer) {
            clearInterval(chatPollTimer);
            chatPollTimer = null;
        }
        const hasChatBox = document.querySelector('[data-chat-messages]') !== null;
        if (!hasChatBox && !/^\/chat\/\d+/.test(window.location.pathname)) return;
        chatPollTimer = setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const doc = parser.parseFromString(await res.text(), 'text/html');
                const fresh = doc.querySelector('[data-chat-messages], .chat-shell section > div:nth-child(2)');
                const current = document.querySelector('[data-chat-messages], .chat-shell section > div:nth-child(2)');
                if (fresh && current && fresh.innerHTML !== current.innerHTML) {
                    current.innerHTML = fresh.innerHTML;
                    scrollChatBottom();
                }
            } catch (_) {
                // Silent poll retry
            }
        }, 5000);
    };

    const swapDocument = (html, finalUrl, pushHistory) => {
        const doc = parser.parseFromString(html, 'text/html');
        const nextMain = doc.querySelector('main.page-main');
        const curMain = document.querySelector('main.page-main');
        if (!nextMain || !curMain) {
            window.location.href = finalUrl;
            return;
        }

        const nextHeader = doc.querySelector('header.topbar');
        const curHeader = document.querySelector('header.topbar');
        const nextAuth = doc.querySelector('[data-avatar-trigger]') !== null;
        const curAuth = document.querySelector('[data-avatar-trigger]') !== null;
        const modeChanged = (nextHeader?.dataset.headerMode || '') !== (curHeader?.dataset.headerMode || '');
        if ((nextAuth !== curAuth || modeChanged) && nextHeader && curHeader) {
            curHeader.replaceWith(nextHeader);
            window.tarhubBindHeader?.();
        }
        const nextFooter = doc.querySelector('footer');
        const curFooter = document.querySelector('footer');
        if (modeChanged && nextFooter && curFooter) {
            curFooter.replaceWith(nextFooter);
        }

        curMain.innerHTML = nextMain.innerHTML;
        document.title = doc.title || document.title;

        const targetUrl = new URL(finalUrl, window.location.origin);
        if (pushHistory && targetUrl.href !== window.location.href) {
            history.pushState({ ajax: true }, '', targetUrl.pathname + targetUrl.search + targetUrl.hash);
        }

        if (targetUrl.pathname === '/events') {
            const qEl = document.querySelector('[data-query-input]');
            const locEl = document.querySelector('[data-loc-input]');
            if (qEl) qEl.value = targetUrl.searchParams.get('q') || '';
            if (locEl) locEl.value = targetUrl.searchParams.get('location') || 'TARUMT';
        }

        window.tarhubBindPage?.();
        window.tarhubBindPortal?.();
        window.tarhubSyncNav?.();
        scrollChatBottom();
        startChatPolling();

        if (!/^\/(chat|home|community)/.test(targetUrl.pathname) && !targetUrl.searchParams.has('tab')) {
            window.scrollTo({ top: 0, behavior: 'instant' });
        }
    };

    const navigate = async (url, options = {}, pushHistory = true) => {
        if (activeController) activeController.abort();
        activeController = new AbortController();
        setLoading(true);
        try {
            const res = await fetch(url, {
                ...options,
                headers: { 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) },
                credentials: 'same-origin',
                signal: activeController.signal,
            });
            const html = await res.text();
            swapDocument(html, res.url || url, pushHistory);
        } catch (err) {
            if (err.name !== 'AbortError') {
                window.location.href = url;
            }
        } finally {
            setLoading(false);
        }
    };

    window.tarhubAjaxNavigate = navigate;

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        const link = e.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-ajax')) return;
        const href = link.getAttribute('href') || '';
        if (href === '' || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('javascript:')) return;
        const url = new URL(link.href, window.location.origin);
        if (shouldSkipUrl(url)) return;
        e.preventDefault();
        navigate(url.href);
    });

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target.closest('form');
        if (!form || form.hasAttribute('data-no-ajax')) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const actionUrl = new URL(form.action || window.location.href, window.location.origin);
        if (shouldSkipUrl(actionUrl)) return;

        e.preventDefault();
        const confirmMsg = form.getAttribute('data-confirm');
        if (confirmMsg && !window.confirm(confirmMsg)) return;
        const formData = e.submitter ? new FormData(form, e.submitter) : new FormData(form);
        if (method === 'GET') {
            const params = new URLSearchParams(formData);
            navigate(`${actionUrl.pathname}?${params.toString()}`);
            return;
        }
        navigate(actionUrl.href, { method: 'POST', body: formData });
    });

    window.addEventListener('popstate', () => {
        navigate(window.location.href, {}, false);
    });

    document.addEventListener('DOMContentLoaded', () => {
        scrollChatBottom();
        startChatPolling();
    });
})();

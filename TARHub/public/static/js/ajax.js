/* Author: TARHub Team. Zero-refresh navigation and community chat polling. */
(() => {
    const parser = new DOMParser();
    let activeController = null;
    let chatPollTimer = null;
    let chatPollRequest = null;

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
        const list = document.querySelector('[data-chat-messages]');
        if (list) list.scrollTop = list.scrollHeight;
    };

    const startChatPolling = () => {
        chatPollRequest?.abort();
        chatPollRequest = null;
        if (chatPollTimer) {
            clearInterval(chatPollTimer);
            chatPollTimer = null;
        }
        const stream = document.querySelector('[data-chat-messages]');
        const endpoint = stream?.dataset.chatMessages;
        if (!endpoint) return;
        chatPollTimer = setInterval(async () => {
            if (document.hidden || chatPollRequest) return;
            const request = new AbortController();
            chatPollRequest = request;
            try {
                const res = await fetch(endpoint, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: request.signal,
                });
                if (res.redirected || res.status === 403) {
                    if (stream.isConnected) {
                        stream.textContent = 'You no longer have access to this group chat.';
                        clearInterval(chatPollTimer);
                    }
                    return;
                }
                if (!res.ok) return;
                const html = await res.text();
                if (stream.isConnected && html.trim() !== stream.innerHTML.trim()) {
                    const nearBottom = stream.scrollHeight - stream.scrollTop - stream.clientHeight < 40;
                    stream.innerHTML = html;
                    if (nearBottom) scrollChatBottom();
                }
            } catch (_) {
                // Silent poll retry
            } finally {
                if (chatPollRequest === request) chatPollRequest = null;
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

        const search = document.querySelector('[data-search-bar]');
        const nextSearch = doc.querySelector('[data-search-bar]');
        if (search && nextSearch) {
            search.action = nextSearch.getAttribute('action');
            for (const field of ['q', 'location', 'mode']) {
                search.elements.namedItem(field).value = nextSearch.elements.namedItem(field).value;
            }
            search.dispatchEvent(new Event('tarhub:searchupdated'));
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

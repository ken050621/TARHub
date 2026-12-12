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
            if (document.hidden || chatPollRequest || stream.dataset.chatSearchTerm) return;
            const request = new AbortController();
            chatPollRequest = request;
            try {
                const latest = stream.querySelector('[data-chat-message-id]:last-of-type');
                const latestId = latest?.dataset.chatMessageId || '0';
                const pollUrl = new URL(endpoint, window.location.origin);
                pollUrl.searchParams.set('after_id', latestId);
                const res = await fetch(pollUrl, {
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
                const responseDoc = parser.parseFromString(html, 'text/html');
                const newMessages = [...responseDoc.querySelectorAll('[data-chat-message-id]')];
                if (stream.isConnected && newMessages.length > 0) {
                    const nearBottom = stream.scrollHeight - stream.scrollTop - stream.clientHeight < 40;
                    const history = stream.querySelector('[data-chat-history]');
                    stream.querySelector('[data-chat-empty]')?.remove();
                    newMessages.forEach((message) => history?.appendChild(message));
                    if (nearBottom) scrollChatBottom();
                }
            } catch (_) {
                // Silent poll retry
            } finally {
                if (chatPollRequest === request) chatPollRequest = null;
            }
        }, 5000);
    };

    document.addEventListener('click', async (e) => {
        const button = e.target.closest('[data-chat-load-older]');
        if (!button || button.disabled) return;
        e.preventDefault();
        const stream = button.closest('[data-chat-messages]');
        const status = stream?.querySelector('[data-chat-history-status]');
        const history = stream?.querySelector('[data-chat-history]');
        if (!stream || !history) return;

        button.disabled = true;
        if (status) {
            status.hidden = true;
            status.textContent = '';
        }
        const showError = (message) => {
            button.disabled = false;
            if (status) {
                status.textContent = message;
                status.hidden = false;
            }
        };
        try {
            const res = await fetch(button.dataset.chatLoadOlder, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (res.redirected || res.status === 403) {
                stream.textContent = 'You no longer have access to this group chat.';
                return;
            }
            if (!res.ok) {
                showError('Unable to load older messages.');
                return;
            }

            const html = await res.text();
            const responseDoc = parser.parseFromString(html, 'text/html');
            const page = responseDoc.querySelector('[data-chat-page]');
            if (!page) {
                showError('The server returned an invalid message-history response.');
                return;
            }

            const existingIds = new Set(
                [...history.querySelectorAll('[data-chat-message-id]')].map((message) => message.dataset.chatMessageId)
            );
            const olderMessages = [...page.querySelectorAll('[data-chat-message-id]')]
                .filter((message) => !existingIds.has(message.dataset.chatMessageId));
            const previousHeight = stream.scrollHeight;
            const fragment = document.createDocumentFragment();
            olderMessages.forEach((message) => fragment.appendChild(message));
            history.insertBefore(fragment, history.firstChild);

            const nextButton = page.querySelector('[data-chat-load-older]');
            const currentButton = stream.querySelector('[data-chat-load-older]');
            if (nextButton) currentButton?.replaceWith(nextButton);
            else currentButton?.remove();
            stream.scrollTop += stream.scrollHeight - previousHeight;
        } catch (error) {
            showError(error.message || 'Unable to load older messages. Please try again.');
        }
    });

    const searchChat = async (form, searchTerm) => {
        const stream = document.querySelector('[data-chat-messages]');
        const endpoint = stream?.dataset.chatMessages;
        const history = stream?.querySelector('[data-chat-page]');
        const status = stream?.querySelector('[data-chat-history-status]');
        if (!stream || !endpoint || !history) return;

        const input = form.elements.namedItem('q');
        const clearButton = form.querySelector('[data-chat-search-clear]');
        const submitButton = form.querySelector('button[type="submit"]');
        const previousSearchTerm = stream.dataset.chatSearchTerm || '';
        stream.dataset.chatSearchTerm = searchTerm;
        chatPollRequest?.abort();
        if (submitButton) submitButton.disabled = true;
        if (clearButton) clearButton.disabled = true;
        if (status) {
            status.hidden = true;
            status.textContent = '';
        }
        const showError = (message) => {
            stream.dataset.chatSearchTerm = previousSearchTerm;
            if (status) {
                status.textContent = message;
                status.hidden = false;
            }
        };

        try {
            const url = new URL(endpoint, window.location.origin);
            if (searchTerm !== '') url.searchParams.set('q', searchTerm);
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (res.redirected || res.status === 403) {
                stream.textContent = 'You no longer have access to this group chat.';
                return;
            }
            if (!res.ok) {
                showError('Unable to search message history.');
                return;
            }

            const html = await res.text();
            const responseDoc = parser.parseFromString(html, 'text/html');
            const page = responseDoc.querySelector('[data-chat-page]');
            if (!page) {
                showError('The server returned an invalid message-history response.');
                return;
            }

            history.replaceWith(page);
            if (input) input.value = searchTerm;
            if (clearButton) clearButton.hidden = searchTerm === '';
            stream.scrollTop = stream.scrollHeight;
            const pageUrl = new URL(window.location.href);
            pageUrl.searchParams.set('tab', 'chat');
            if (searchTerm) pageUrl.searchParams.set('q', searchTerm);
            else pageUrl.searchParams.delete('q');
            window.history.replaceState(window.history.state, '', pageUrl.pathname + pageUrl.search + pageUrl.hash);
        } catch (error) {
            showError(error.message || 'Unable to search message history. Please try again.');
        } finally {
            if (submitButton) submitButton.disabled = false;
            if (clearButton) clearButton.disabled = false;
        }
    };

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('[data-chat-search]');
        if (!form) return;
        e.preventDefault();
        searchChat(form, form.elements.namedItem('q').value.trim());
    });

    document.addEventListener('click', (e) => {
        const clearButton = e.target.closest('[data-chat-search-clear]');
        if (!clearButton) return;
        const form = clearButton.closest('[data-chat-search]');
        if (form) searchChat(form, '');
    });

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

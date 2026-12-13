/* Author: TARHub Team. Zero-refresh navigation and community chat polling. */
(() => {
    const parser = new DOMParser();
    let activeController = null;
    let chatPollTimer = null;
    let chatPollRequest = null;
    let chatPollFailures = 0;
    let chatPollStopped = false;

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

    const setChatLiveStatus = (state, message, canRetry = false) => {
        const status = document.querySelector('[data-chat-live-status]');
        if (!status) return;
        const label = status.querySelector('[data-chat-live-label]');
        const retry = status.querySelector('[data-chat-retry]');
        status.dataset.state = state;
        if (label) label.textContent = message;
        if (retry) retry.hidden = !canRetry;
    };

    const pollChatMessages = async () => {
        const stream = document.querySelector('[data-chat-messages]');
        const endpoint = stream?.dataset.chatMessages;
        if (!stream || !endpoint || chatPollRequest || chatPollStopped || document.hidden) return;
        if (stream.dataset.chatSearchTerm) {
            setChatLiveStatus('paused', 'Live updates paused while searching message history.');
            return;
        }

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
            if (res.redirected || res.status === 401 || res.status === 403) {
                chatPollStopped = true;
                if (chatPollTimer) clearInterval(chatPollTimer);
                setChatLiveStatus(
                    'denied',
                    res.status === 403
                        ? 'You no longer have access to this group chat.'
                        : 'Your session has ended. Sign in again to continue.',
                );
                return;
            }
            if (!res.ok) {
                chatPollFailures++;
                setChatLiveStatus(
                    chatPollFailures >= 3 ? 'offline' : 'reconnecting',
                    chatPollFailures >= 3
                        ? 'Live updates are unavailable. Check your connection and retry.'
                        : 'Connection interrupted. Reconnecting…',
                    chatPollFailures >= 3,
                );
                return;
            }

            chatPollFailures = 0;
            setChatLiveStatus('connected', 'Live updates connected.');
            const html = await res.text();
            const responseDoc = parser.parseFromString(html, 'text/html');
            const newMessages = [...responseDoc.querySelectorAll('[data-chat-message-id]')];
            const history = stream.querySelector('[data-chat-history]');
            if (stream.isConnected && history && newMessages.length > 0) {
                const nearBottom = stream.scrollHeight - stream.scrollTop - stream.clientHeight < 40;
                stream.querySelector('[data-chat-empty]')?.remove();
                newMessages.forEach((message) => history.appendChild(message));
                if (nearBottom) scrollChatBottom();
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            chatPollFailures++;
            setChatLiveStatus(
                chatPollFailures >= 3 ? 'offline' : 'reconnecting',
                chatPollFailures >= 3
                    ? 'Live updates are unavailable. Check your connection and retry.'
                    : 'Connection interrupted. Reconnecting…',
                chatPollFailures >= 3,
            );
        } finally {
            if (chatPollRequest === request) chatPollRequest = null;
        }
    };

    const startChatPolling = () => {
        if (typeof window.tarhubBindCommunityChat === 'function') { window.tarhubBindCommunityChat(); return; }
        chatPollRequest?.abort();
        chatPollRequest = null;
        chatPollFailures = 0;
        chatPollStopped = false;
        if (chatPollTimer) {
            clearInterval(chatPollTimer);
            chatPollTimer = null;
        }
        const stream = document.querySelector('[data-chat-messages]');
        if (!stream?.dataset.chatMessages) return;
        pollChatMessages();
        chatPollTimer = setInterval(pollChatMessages, 5000);
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-chat-retry]')) return;
        chatPollStopped = false;
        chatPollFailures = 0;
        setChatLiveStatus('connecting', 'Checking live updates…');
        pollChatMessages();
    });

    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('[data-chat-send]');
        if (!form) return;
        e.preventDefault();
        if (form.dataset.sending === 'true') return;

        const input = form.elements.namedItem('body');
        const button = form.querySelector('button[type="submit"]');
        const status = form.querySelector('[data-chat-send-status]');
        const submittedText = input.value;
        const originalHtml = button.innerHTML;
        form.dataset.sending = 'true';
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        button.textContent = 'Sending…';
        status.hidden = false;
        status.dataset.state = 'sending';
        status.textContent = 'Sending message…';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
            });
            const result = await res.json();
            if (!res.ok || result.success !== true) {
                status.dataset.state = 'error';
                status.textContent = result.message || 'Message could not be sent. Please try again.';
                return;
            }

            if (input.value === submittedText) input.value = '';
            if (result.html) { document.dispatchEvent(new CustomEvent('tarhub:chat-sent', { detail: { html: result.html, messageId: result.messageId } })); status.hidden = true; } else { status.dataset.state = 'success'; status.textContent = result.message || 'Message sent.'; pollChatMessages(); }
        } catch (error) {
            status.dataset.state = 'error';
            status.textContent = error instanceof TypeError
                ? 'Could not reach TARHub. Check your connection; your message is still here to retry.'
                : 'The server returned an unexpected response. Your message is still here to retry.';
        } finally {
            form.dataset.sending = 'false';
            form.removeAttribute('aria-busy');
            button.disabled = false;
            button.innerHTML = originalHtml;
        }
    });

    document.addEventListener('click', async (e) => {
        const button = e.target.closest('[data-chat-load-older]');
        if (!button || button.disabled) return;
        e.preventDefault();
        const stream = button.closest('[data-chat-messages]');
        const status = stream?.parentElement?.querySelector('[data-chat-history-status]');
        const history = stream?.querySelector('[data-chat-history]');
        if (!stream || !history) return;

        const originalHtml = button.innerHTML;
        const request = new AbortController();
        const timeout = window.setTimeout(() => request.abort(), 30000);
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Loading older messages…';
        if (status) {
            status.dataset.state = 'loading';
            status.textContent = 'Loading older messages…';
            status.hidden = false;
        }
        const showError = (message) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.innerHTML = originalHtml;
            if (status) {
                status.dataset.state = 'error';
                status.textContent = message;
                status.hidden = false;
            }
        };
        try {
            const res = await fetch(button.dataset.chatLoadOlder, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: request.signal,
            });
            if (res.redirected || res.status === 401 || res.status === 403) {
                chatPollStopped = true;
                if (chatPollTimer) clearInterval(chatPollTimer);
                setChatLiveStatus('denied', 'You no longer have access to this group chat.');
                button.remove();
                if (status) {
                    status.textContent = '';
                    status.hidden = true;
                }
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
            if (nextButton) {
                currentButton?.replaceWith(nextButton);
                nextButton.focus({ preventScroll: true });
            } else {
                currentButton?.remove();
            }
            if (status) {
                const count = olderMessages.length;
                status.dataset.state = 'success';
                status.textContent = count === 0
                    ? 'No additional older messages were found.'
                    : `Loaded ${count} older message${count === 1 ? '' : 's'}.`;
                status.hidden = false;
                if (!nextButton) status.focus({ preventScroll: true });
            }
            stream.scrollTop += stream.scrollHeight - previousHeight;
        } catch (error) {
            showError(request.signal.aborted
                ? 'Loading took too long. Check your connection and try again.'
                : 'Unable to load older messages. Check your connection and try again.');
        } finally {
            window.clearTimeout(timeout);
        }
    });

    const searchChat = async (form, searchTerm) => {
        const stream = document.querySelector('[data-chat-messages]');
        const endpoint = stream?.dataset.chatMessages;
        const history = stream?.querySelector('[data-chat-page]');
        const status = stream?.parentElement?.querySelector('[data-chat-history-status]');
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
            if (res.redirected || res.status === 401 || res.status === 403) {
                chatPollStopped = true;
                if (chatPollTimer) clearInterval(chatPollTimer);
                setChatLiveStatus('denied', 'You no longer have access to this group chat.');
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
            pollChatMessages();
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
        const nextBell = nextHeader?.querySelector('[data-notification-bell]');
        const currentBell = document.querySelector('[data-notification-bell]');
        if (nextBell && currentBell && nextBell !== currentBell) currentBell.replaceWith(nextBell);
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

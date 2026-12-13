/* Author: TARHub Team — Real-Time SSE Group Chat, Optimistic Send & Community Filters */
(() => {
    const parser = new DOMParser();
    let sseSource = null;
    let fallbackTimer = null;

    const stopStream = () => {
        if (sseSource) {
            sseSource.close();
            sseSource = null;
        }
        if (fallbackTimer) {
            clearInterval(fallbackTimer);
            fallbackTimer = null;
        }
    };

    const setStatus = (state, label, showRetry = false) => {
        const el = document.querySelector('[data-chat-live-status]');
        if (!el) return;
        el.dataset.state = state;
        const lbl = el.querySelector('[data-chat-live-label]');
        if (lbl) lbl.textContent = label;
        const retry = document.querySelector('[data-chat-retry]');
        if (retry) retry.hidden = !showRetry;
    };

    const getLatestId = (stream) => {
        const nodes = stream.querySelectorAll('[data-chat-message-id]');
        let maxId = 0;
        nodes.forEach((n) => {
            const id = Number(n.getAttribute('data-chat-message-id') || 0);
            if (id > maxId) maxId = id;
        });
        return maxId;
    };

    const appendRenderedHtml = (stream, html, forceScroll = false) => {
        const history = stream.querySelector('[data-chat-history]');
        if (!history || !html) return 0;
        const nearBottom = forceScroll || (stream.scrollHeight - stream.scrollTop - stream.clientHeight < 64);
        const doc = parser.parseFromString(html, 'text/html');
        const incoming = Array.from(doc.body.children);
        const existingDays = new Set(Array.from(history.querySelectorAll('[data-chat-day]')).map((d) => d.getAttribute('data-chat-day')));
        let added = 0;

        incoming.forEach((node) => {
            if (node.hasAttribute('data-chat-day')) {
                const day = node.getAttribute('data-chat-day');
                if (existingDays.has(day)) return;
                existingDays.add(day);
                history.appendChild(node);
                return;
            }
            const mid = node.getAttribute('data-chat-message-id');
            if (mid && history.querySelector(`[data-chat-message-id="${mid}"]`)) return;
            stream.querySelector('[data-chat-empty]')?.remove();
            history.appendChild(node);
            added += 1;
        });

        if (added > 0) {
            if (nearBottom) {
                stream.scrollTop = stream.scrollHeight;
            } else {
                const jump = document.querySelector('[data-chat-jump-latest]');
                if (jump) jump.hidden = false;
            }
        }
        return added;
    };

    const connectSse = (stream) => {
        stopStream();
        const streamUrl = stream.dataset.chatStream;
        if (!streamUrl || stream.dataset.chatSearchTerm) {
            if (stream.dataset.chatSearchTerm) setStatus('paused', 'Search active');
            return;
        }
        if (typeof EventSource === 'undefined') return;

        const open = () => {
            if (!stream.isConnected || stream.dataset.chatSearchTerm) {
                stopStream();
                return;
            }
            const url = new URL(streamUrl, window.location.origin);
            url.searchParams.set('after_id', String(getLatestId(stream)));
            sseSource = new EventSource(url.toString(), { withCredentials: true });
            sseSource.onopen = () => setStatus('connected', 'Live');
            sseSource.addEventListener('message', (evt) => {
                setStatus('connected', 'Live');
                try {
                    const data = JSON.parse(evt.data || '{}');
                    if (data.html) appendRenderedHtml(stream, data.html, false);
                } catch (_) {
                    // Ignore malformed frame
                }
            });
            sseSource.onerror = () => {
                if (sseSource) {
                    sseSource.close();
                    sseSource = null;
                }
                if (!stream.isConnected) return;
                setStatus('reconnecting', 'Reconnecting…', true);
                setTimeout(open, 1600);
            };
        };

        setStatus('connecting', 'Connecting…');
        open();
    };

    const bindCommunityTabs = () => {
        // Events tab filter pills
        const evWrap = document.querySelector('[data-comm-events]');
        if (evWrap && evWrap.dataset.bound !== '1') {
            evWrap.dataset.bound = '1';
            const tabs = Array.from(evWrap.querySelectorAll('[data-ce-filter]'));
            const cards = Array.from(evWrap.querySelectorAll('[data-ce-card]'));
            const emptyEl = evWrap.querySelector('[data-ce-empty]');
            tabs.forEach((btn) => btn.addEventListener('click', () => {
                const f = btn.dataset.ceFilter || 'all';
                let vis = 0;
                cards.forEach((c) => {
                    const show = f === 'all' || c.dataset.access === f;
                    c.hidden = !show;
                    if (show) vis += 1;
                });
                tabs.forEach((t) => t.classList.toggle('active', t === btn));
                if (emptyEl) emptyEl.hidden = vis > 0 || cards.length === 0;
            }));
        }

        // Members tab role filter + search
        const memWrap = document.querySelector('[data-comm-members]');
        if (memWrap && memWrap.dataset.bound !== '1') {
            memWrap.dataset.bound = '1';
            const tabs = Array.from(memWrap.querySelectorAll('[data-cm-filter]'));
            const cards = Array.from(memWrap.querySelectorAll('[data-cm-card]'));
            const search = memWrap.querySelector('[data-cm-search]');
            const emptyEl = memWrap.querySelector('[data-cm-empty]');
            let role = 'all';
            const apply = () => {
                const q = (search?.value || '').trim().toLowerCase();
                let vis = 0;
                cards.forEach((c) => {
                    const show = (role === 'all' || c.dataset.role === role) && (q === '' || (c.dataset.search || '').includes(q));
                    c.hidden = !show;
                    if (show) vis += 1;
                });
                tabs.forEach((t) => t.classList.toggle('active', t.dataset.cmFilter === role));
                if (emptyEl) emptyEl.hidden = vis > 0 || cards.length === 0;
            };
            tabs.forEach((t) => t.addEventListener('click', () => { role = t.dataset.cmFilter || 'all'; apply(); }));
            search?.addEventListener('input', apply);
        }
    };

    const bindCommunityChat = () => {
        bindCommunityTabs();
        const stream = document.querySelector('[data-chat-messages]');
        if (!stream) {
            stopStream();
            return;
        }
        stream.scrollTop = stream.scrollHeight;
        connectSse(stream);

        if (stream.dataset.uiBound === '1') return;
        stream.dataset.uiBound = '1';

        const jumpBtn = document.querySelector('[data-chat-jump-latest]');
        stream.addEventListener('scroll', () => {
            if (jumpBtn && stream.scrollHeight - stream.scrollTop - stream.clientHeight < 48) {
                jumpBtn.hidden = true;
            }
        });
        jumpBtn?.addEventListener('click', () => {
            stream.scrollTo({ top: stream.scrollHeight, behavior: 'smooth' });
            jumpBtn.hidden = true;
        });

        const searchToggle = document.querySelector('[data-chat-search-toggle]');
        const searchForm = document.querySelector('[data-chat-search]');
        searchToggle?.addEventListener('click', () => {
            if (!searchForm) return;
            const opening = searchForm.hidden;
            searchForm.hidden = !opening;
            searchToggle.classList.toggle('is-open', opening);
            searchToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
            if (opening) searchForm.querySelector('input[name="q"]')?.focus();
        });
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-chat-retry]')) return;
        const stream = document.querySelector('[data-chat-messages]');
        if (stream) connectSse(stream);
    });

    document.addEventListener('tarhub:chat-sent', (e) => {
        const stream = document.querySelector('[data-chat-messages]');
        if (stream && e.detail?.html) appendRenderedHtml(stream, e.detail.html, true);
    });

    window.addEventListener('beforeunload', stopStream);
    window.tarhubBindCommunityChat = bindCommunityChat;
    window.tarhubStopCommunityChat = stopStream;
    document.addEventListener('DOMContentLoaded', bindCommunityChat);
})();

/* TARHub Notification Bell Hover Dropdown, Live Polling & Page Filter */
(() => {
    let pollPending = false;
    let lastLoaded = 0;

    const updateBadge = (count) => {
        const bell = document.querySelector('[data-notification-bell]');
        if (!bell || !Number.isInteger(count) || count < 0) return;
        const badge = bell.querySelector('.bell-count');
        if (badge) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count === 0;
        }
        bell.setAttribute('aria-label', count ? `Notifications, ${count} unread` : 'Notifications');
        const markBtn = document.querySelector('[data-notif-mark-all]');
        if (markBtn) markBtn.hidden = count === 0;
    };

    const renderItems = (listEl, items) => {
        listEl.innerHTML = '';
        if (!Array.isArray(items) || items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'notif-panel-empty';
            empty.textContent = 'No notifications yet — you are all caught up.';
            listEl.appendChild(empty);
            return;
        }
        items.forEach((it) => {
            const a = document.createElement('a');
            a.className = `notif-preview-item${it.isRead ? '' : ' is-unread'}`;
            a.href = it.link || '/notifications';
            const dot = document.createElement('span');
            dot.className = 'notif-preview-dot';
            const body = document.createElement('div');
            body.style.minWidth = '0';
            body.style.flex = '1';
            const title = document.createElement('div');
            title.className = 'notif-preview-title';
            title.textContent = it.title || 'Update';
            const msg = document.createElement('div');
            msg.className = 'notif-preview-msg';
            msg.textContent = it.message || '';
            const time = document.createElement('div');
            time.className = 'notif-preview-time';
            time.textContent = it.time || '';
            body.append(title, msg, time);
            a.append(dot, body);
            listEl.appendChild(a);
        });
    };

    const loadRecent = async (force = false) => {
        const listEl = document.querySelector('[data-notif-list]');
        if (!listEl) return;
        if (!force && Date.now() - lastLoaded < 15000) return;
        try {
            const res = await fetch('/notifications/recent', { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            lastLoaded = Date.now();
            updateBadge(data.unreadCount);
            renderItems(listEl, data.items);
        } catch {
            // Retain last preview state on transient error
        }
    };

    const refreshCount = async () => {
        const bell = document.querySelector('[data-notification-bell]');
        if (!bell || document.hidden || pollPending) return;
        pollPending = true;
        try {
            const res = await fetch('/notifications/unread-count', { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!res.ok || !res.headers.get('content-type')?.includes('application/json')) return;
            const { count } = await res.json();
            updateBadge(count);
        } catch {
            // Silent retry
        } finally {
            pollPending = false;
        }
    };

    const bindNotifications = () => {
        const menu = document.querySelector('[data-notif-menu]');
        const bell = menu?.querySelector('[data-notification-bell]');
        const panel = menu?.querySelector('[data-notif-panel]');
        if (menu && bell && panel && !menu.dataset.bound) {
            menu.dataset.bound = '1';
            let closeTimer = null;
            const setOpen = (open) => {
                clearTimeout(closeTimer);
                panel.classList.toggle('open', open);
                bell.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) loadRecent();
            };
            menu.addEventListener('mouseenter', () => setOpen(true));
            menu.addEventListener('mouseleave', () => {
                closeTimer = setTimeout(() => setOpen(false), 140);
            });
            panel.addEventListener('click', (e) => {
                if (e.target.closest('a')) setOpen(false);
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setOpen(false);
            });
            const markBtn = menu.querySelector('[data-notif-mark-all]');
            markBtn?.addEventListener('click', async (e) => {
                e.preventDefault();
                const body = new FormData();
                body.append('_csrf', menu.getAttribute('data-notif-csrf') || '');
                try {
                    const res = await fetch('/notifications/read-all', {
                        method: 'POST',
                        body,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (res.ok) {
                        updateBadge(0);
                        panel.querySelectorAll('.notif-preview-item.is-unread').forEach((el) => el.classList.remove('is-unread'));
                        lastLoaded = 0;
                    }
                } catch {
                    // Ignore transient failure
                }
            });
        }

        // /notifications page filter pills
        const page = document.querySelector('[data-notif-page]');
        if (page && !page.dataset.bound) {
            page.dataset.bound = '1';
            const btns = Array.from(page.querySelectorAll('[data-notif-filter]'));
            const rows = Array.from(page.querySelectorAll('[data-notif-row]'));
            btns.forEach((btn) => btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-notif-filter') || 'all';
                btns.forEach((b) => b.classList.toggle('active', b === btn));
                rows.forEach((r) => { r.hidden = mode === 'new' && r.getAttribute('data-notif-row') !== 'new'; });
            }));
        }
    };

    window.tarhubBindNotifications = bindNotifications;
    document.addEventListener('DOMContentLoaded', bindNotifications);
    window.setInterval(refreshCount, 30000);
    document.addEventListener('visibilitychange', refreshCount);
})();

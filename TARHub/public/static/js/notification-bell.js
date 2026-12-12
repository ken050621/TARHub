/* Refresh the signed-in user's bell while the tab is visible. */
(() => {
    let pending = false;
    async function refresh() {
        const bell = document.querySelector('[data-notification-bell]');
        if (!bell || document.hidden || pending) return;
        pending = true;
        try {
            const response = await fetch('/notifications/unread-count', { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            const { count } = await response.json();
            if (!bell.isConnected || !Number.isInteger(count) || count < 0) return;
            const badge = bell.querySelector('.bell-count');
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count === 0;
            bell.setAttribute('aria-label', count ? 'Notifications, ' + count + ' unread' : 'Notifications');
        } catch {
            // Keep the last known count until the next refresh.
        } finally {
            pending = false;
        }
    }
    window.setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', refresh);
})();

/* Shared feedback for full-page loads and AJAX navigation. */
(() => {
    const dismiss = (flash, button) => {
        const stack = flash.parentElement;
        const next = flash.nextElementSibling || flash.previousElementSibling;
        const hadFocus = document.activeElement === button;
        flash.remove();
        if (!stack.firstElementChild) stack.remove();
        if (hadFocus) {
            const target = next?.querySelector('[data-flash-dismiss]') || document.querySelector('main.page-main');
            target?.focus({ preventScroll: true });
        }
    };

    const announce = (region, messages) => {
        region.textContent = '';
        if (!messages.length) return;
        requestAnimationFrame(() => {
            region.textContent = messages
                .filter((flash) => flash.isConnected)
                .map((flash) => flash.querySelector('[data-flash-content]').textContent.trim())
                .join('\n');
        });
    };

    window.tarhubBindFlashes = () => {
        const flashes = [...document.querySelectorAll('[data-flash]:not([data-flash-bound])')];
        const alerts = [];
        const updates = [];
        flashes.forEach((flash) => {
            flash.dataset.flashBound = '1';
            const button = flash.querySelector('[data-flash-dismiss]');
            button.hidden = false;
            button.addEventListener('click', () => dismiss(flash, button));

            const messages = flash.dataset.flash === 'error' ? alerts : updates;
            messages.push(flash);
        });
        announce(document.querySelector('[data-flash-alert]'), alerts);
        announce(document.querySelector('[data-flash-status]'), updates);
    };
})();

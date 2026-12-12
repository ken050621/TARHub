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

    const bindDismissal = (flash) => {
        const button = flash.querySelector('[data-flash-dismiss]');
        const delay = 5000;
        let timer;
        const pause = () => clearTimeout(timer);
        const resume = () => {
            pause();
            if (flash.matches(':hover, :focus-within')) return;
            timer = setTimeout(() => {
                if (flash.isConnected) dismiss(flash, button);
            }, delay);
        };
        button.hidden = false;
        button.addEventListener('click', () => {
            pause();
            dismiss(flash, button);
        });
        flash.addEventListener('mouseenter', pause);
        flash.addEventListener('mouseleave', resume);
        button.addEventListener('focus', pause);
        button.addEventListener('blur', () => queueMicrotask(resume));
        resume();
    };

    let headerObserver;
    window.tarhubBindFlashes = () => {
        headerObserver?.disconnect();
        const header = document.querySelector('.topbar');
        const stack = document.querySelector('.flash-stack');
        if (header && stack) {
            const align = () => stack.style.setProperty('--flash-header-height', header.getBoundingClientRect().height + 'px');
            align();
            headerObserver = new ResizeObserver(align);
            headerObserver.observe(header);
        }
        const flashes = [...document.querySelectorAll('[data-flash]:not([data-flash-bound])')];
        const alerts = [];
        const updates = [];
        flashes.forEach((flash) => {
            flash.dataset.flashBound = '1';
            bindDismissal(flash);

            const messages = flash.dataset.flash === 'error' ? alerts : updates;
            messages.push(flash);
        });
        announce(document.querySelector('[data-flash-alert]'), alerts);
        announce(document.querySelector('[data-flash-status]'), updates);
    };
})();

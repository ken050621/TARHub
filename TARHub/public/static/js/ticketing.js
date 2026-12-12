/* Author: TARHub Team (Module 4 - Ticket QR Passes). */
(() => {
    const modal = () => document.querySelector('[data-qr-modal]');

    const closeQr = () => {
        const root = modal();
        if (!root) return;
        root.hidden = true;
        root.querySelector('[data-qr-image]')?.removeAttribute('src');
    };

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const trigger = target?.closest('[data-qr-open]');
        if (trigger) {
            const root = modal();
            const image = root?.querySelector('[data-qr-image]');
            if (!root || !image) return;
            image.src = trigger.dataset.qrSrc || '';
            root.hidden = false;
            root.querySelector('[data-qr-close]')?.focus();
            return;
        }
        if (target?.closest('[data-qr-close]')) closeQr();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal()?.hidden) closeQr();
    });
})();

/* Author: TARHub Team (Module 4 - Promo Studio & Ticket QR Passes). */
(() => {
    const modal = () => document.querySelector('[data-qr-modal]');

    const closeQr = () => {
        const root = modal();
        if (!root) return;
        root.hidden = true;
        root.querySelector('[data-qr-image]')?.removeAttribute('src');
    };

    const handleQrClick = (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const trigger = target?.closest('[data-qr-open]');
        if (trigger) {
            const root = modal();
            const image = root?.querySelector('[data-qr-image]');
            if (!root || !image) return;
            image.src = trigger.dataset.qrSrc || '';
            const titleEl = root.querySelector('[data-qr-title-el]');
            const metaEl = root.querySelector('[data-qr-meta-el]');
            const codeEl = root.querySelector('[data-qr-code-el]');
            const pillEl = root.querySelector('[data-qr-status-pill]');
            if (titleEl) titleEl.textContent = trigger.dataset.qrTitle || 'Event Pass';
            if (metaEl) {
                const parts = [trigger.dataset.qrDate, trigger.dataset.qrVenue].filter(Boolean);
                metaEl.textContent = parts.join(' · ');
            }
            if (codeEl) codeEl.textContent = trigger.dataset.qrCode || '';
            if (pillEl) {
                const checked = trigger.dataset.qrChecked === '1';
                pillEl.textContent = checked ? 'Checked In ✓' : (trigger.dataset.qrStatus || 'Verified Entry Pass');
                pillEl.classList.toggle('is-checked', checked);
            }
            root.hidden = false;
            root.querySelector('[data-qr-close]')?.focus();
            return;
        }
        if (target?.closest('[data-qr-close]')) closeQr();
    };

    document.addEventListener('click', handleQrClick);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal()?.hidden) closeQr();
    });

    const addHoursIso = (baseIso, hours) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(baseIso || '');
        if (!match) return '';
        const ms = Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]), Number(match[4]), Number(match[5]));
        const next = new Date(ms + hours * 3600000);
        const pad = (n) => String(n).padStart(2, '0');
        return `${next.getUTCFullYear()}-${pad(next.getUTCMonth() + 1)}-${pad(next.getUTCDate())}T${pad(next.getUTCHours())}:${pad(next.getUTCMinutes())}`;
    };

    const randomCode = (pct) => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let suffix = '';
        for (let i = 0; i < 4; i += 1) {
            suffix += chars[Math.floor(Math.random() * chars.length)];
        }
        const safePct = Math.min(90, Math.max(1, Number(pct) || 20));
        return `TAR${safePct}-${suffix}`;
    };

    const copyPromoCode = async (btn) => {
        const code = btn.dataset.promoCopy || '';
        if (!code) return;
        try {
            await navigator.clipboard.writeText(code);
            btn.textContent = 'Copied!';
            btn.classList.add('is-copied');
            setTimeout(() => {
                btn.textContent = 'Copy';
                btn.classList.remove('is-copied');
            }, 1400);
        } catch (_) {
            // Clipboard permission unavailable
        }
    };

    const bindCreateForm = (root) => {
        const basePrice = Number(root.dataset.basePrice || 0);
        const isPaid = root.dataset.isPaid === '1';
        const nowIso = root.dataset.nowIso || '';
        const eventStartIso = root.dataset.eventStart || '';

        const codeInput = root.querySelector('[data-promo-code-input]');
        const discountInput = root.querySelector('[data-promo-discount-input]');
        const expiryInput = root.querySelector('[data-promo-expiry-input]');
        const finalEl = root.querySelector('[data-preview-final]');
        const saveEl = root.querySelector('[data-preview-save]');
        const discountBtns = Array.from(root.querySelectorAll('[data-promo-discount-preset]'));
        const expiryBtns = Array.from(root.querySelectorAll('[data-promo-expiry-preset]'));

        const syncDiscountPreview = () => {
            const raw = Number(discountInput?.value || 0);
            const pct = Math.min(90, Math.max(0, Number.isFinite(raw) ? raw : 0));
            discountBtns.forEach((b) => b.classList.toggle('is-selected', Number(b.dataset.promoDiscountPreset) === pct));
            if (!isPaid || !finalEl || !saveEl) return;
            const discounted = (basePrice * (100 - pct)) / 100;
            const savings = Math.max(0, basePrice - discounted);
            finalEl.textContent = `RM ${discounted.toFixed(2)}`;
            saveEl.textContent = `Save RM ${savings.toFixed(2)}`;
        };

        codeInput?.addEventListener('input', () => {
            const pos = codeInput.selectionStart;
            codeInput.value = codeInput.value.toUpperCase();
            if (pos !== null) codeInput.setSelectionRange(pos, pos);
        });
        root.querySelector('[data-promo-generate]')?.addEventListener('click', () => {
            if (!codeInput) return;
            codeInput.value = randomCode(discountInput?.value);
            codeInput.focus();
        });
        discountInput?.addEventListener('input', syncDiscountPreview);
        discountBtns.forEach((btn) => btn.addEventListener('click', () => {
            if (!discountInput) return;
            discountInput.value = btn.dataset.promoDiscountPreset || '20';
            syncDiscountPreview();
        }));
        expiryBtns.forEach((btn) => btn.addEventListener('click', () => {
            if (!expiryInput) return;
            const mode = btn.dataset.promoExpiryPreset;
            const target = mode === '24h' ? addHoursIso(nowIso, 24)
                : mode === '7d' ? addHoursIso(nowIso, 24 * 7)
                : eventStartIso;
            if (target) expiryInput.value = target;
            expiryBtns.forEach((b) => b.classList.toggle('is-selected', b === btn));
        }));
        syncDiscountPreview();
    };

    const bindInventory = (root) => {
        const rows = Array.from(root.querySelectorAll('[data-promo-row]'));
        const filterBtns = Array.from(root.querySelectorAll('[data-promo-filter]'));
        const searchInput = root.querySelector('[data-promo-search]');
        const visibleCountEl = root.querySelector('[data-promo-visible-count]');
        const filterEmptyEl = root.querySelector('[data-promo-filter-empty]');
        let activeStatus = 'all';

        const applyFilter = () => {
            const term = (searchInput?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const show = (activeStatus === 'all' || row.dataset.status === activeStatus)
                    && (term === '' || (row.dataset.code || '').includes(term));
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCountEl) visibleCountEl.textContent = String(visible);
            if (filterEmptyEl) filterEmptyEl.hidden = visible > 0 || rows.length === 0;
        };

        filterBtns.forEach((btn) => btn.addEventListener('click', () => {
            activeStatus = btn.dataset.promoFilter || 'all';
            filterBtns.forEach((b) => b.classList.toggle('active', b === btn));
            applyFilter();
        }));
        searchInput?.addEventListener('input', applyFilter);
        root.querySelector('[data-promo-reset-filter]')?.addEventListener('click', () => {
            activeStatus = 'all';
            if (searchInput) searchInput.value = '';
            filterBtns.forEach((b) => b.classList.toggle('active', b.dataset.promoFilter === 'all'));
            applyFilter();
        });
        root.querySelectorAll('[data-promo-copy]').forEach((btn) => {
            btn.addEventListener('click', () => copyPromoCode(btn));
        });
    };

    const bindPromoStudio = () => {
        const root = document.querySelector('[data-promo-studio]');
        if (!root || root.dataset.bound === '1') return;
        root.dataset.bound = '1';
        bindCreateForm(root);
        bindInventory(root);
    };

    const bindTicketWallet = () => {
        const root = document.querySelector('[data-ticket-wallet]');
        if (!root || root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        const cards = Array.from(root.querySelectorAll('[data-tw-card]'));
        const tabs = Array.from(root.querySelectorAll('[data-tw-tab]'));
        const kpis = Array.from(root.querySelectorAll('[data-tw-filter]'));
        const search = root.querySelector('[data-tw-search]');
        const emptyEl = root.querySelector('[data-tw-empty]');
        let activeBucket = 'all';

        const applyWalletFilter = () => {
            const term = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            cards.forEach((card) => {
                const matchBucket = activeBucket === 'all' || card.dataset.bucket === activeBucket;
                const matchTerm = term === '' || (card.dataset.search || '').includes(term);
                const show = matchBucket && matchTerm;
                card.hidden = !show;
                if (show) visible += 1;
            });
            tabs.forEach((t) => t.classList.toggle('active', t.dataset.twTab === activeBucket));
            kpis.forEach((k) => k.classList.toggle('is-selected', k.dataset.twFilter === activeBucket));
            if (emptyEl) emptyEl.hidden = visible > 0 || cards.length === 0;
        };

        const selectBucket = (bucket) => {
            activeBucket = bucket || 'all';
            applyWalletFilter();
        };

        tabs.forEach((t) => t.addEventListener('click', () => selectBucket(t.dataset.twTab)));
        kpis.forEach((k) => k.addEventListener('click', () => selectBucket(k.dataset.twFilter)));
        search?.addEventListener('input', applyWalletFilter);
        root.querySelector('[data-tw-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            selectBucket('all');
        });
    };

    const bindAll = () => {
        bindPromoStudio();
        bindTicketWallet();
    };

    window.tarhubBindTicketing = bindAll;
    document.addEventListener('DOMContentLoaded', bindAll);
})();

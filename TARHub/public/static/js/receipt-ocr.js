/* Author: TARHub Team — Smart Receipt Upload (Drop, Ctrl+V Paste & Auto-Extract OCR/PDF) */
(() => {
    const ALLOWED = ['image/jpeg', 'image/png', 'application/pdf'];
    const MAX_BYTES = 5242880;

    const pulseField = (el) => {
        if (!el) return;
        el.classList.add('rc-autofilled');
        setTimeout(() => el.classList.remove('rc-autofilled'), 1400);
    };

    const normalizeReceiptFile = (raw) => {
        if (raw.name && raw.name !== 'image.png') return raw;
        const ext = (raw.type || 'image/png').split('/')[1]?.replace('jpeg', 'jpg') || 'png';
        return new File([raw], `pasted-receipt.${ext}`, { type: raw.type || 'image/png' });
    };

    const setReceiptStatus = (wrap, state, text) => {
        const box = wrap.querySelector('[data-rc-status]');
        if (!box) return;
        box.hidden = !text;
        box.dataset.state = state;
        box.textContent = text;
    };

    const updatePreview = (wrap, file) => {
        const preview = wrap.querySelector('[data-rc-preview]');
        const img = wrap.querySelector('[data-rc-img]');
        const pdf = wrap.querySelector('[data-rc-pdf]');
        const nameEl = wrap.querySelector('[data-rc-filename]');
        const clearBtn = wrap.querySelector('[data-rc-clear]');
        if (!preview || !nameEl) return;

        if (!file) {
            preview.hidden = true;
            if (img) { if (img.src.startsWith('blob:')) URL.revokeObjectURL(img.src); img.hidden = true; img.removeAttribute('src'); }
            if (pdf) pdf.hidden = true;
            nameEl.innerHTML = 'Drop receipt here, paste with <kbd>Ctrl+V</kbd>, or click to browse';
            if (clearBtn) clearBtn.hidden = true;
            return;
        }

        preview.hidden = false;
        nameEl.textContent = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
        if (clearBtn) clearBtn.hidden = false;
        if (file.type === 'application/pdf') {
            if (img) img.hidden = true;
            if (pdf) pdf.hidden = false;
        } else {
            if (pdf) pdf.hidden = true;
            if (img) {
                if (img.src.startsWith('blob:')) URL.revokeObjectURL(img.src);
                img.src = URL.createObjectURL(file);
                img.hidden = false;
            }
        }
    };

    const autoExtract = async (wrap, file) => {
        const form = wrap.closest('form');
        const parseUrl = wrap.dataset.parseUrl || '/claims/parse-receipt';
        const csrf = wrap.dataset.csrf || '';
        if (!form) return;

        setReceiptStatus(wrap, 'scanning', 'Scanning receipt to auto-fill details…');
        try {
            const fd = new FormData();
            fd.append('_csrf', csrf);
            fd.append('receipt', file);
            const res = await fetch(parseUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
                credentials: 'same-origin',
            });
            const json = await res.json();
            if (!res.ok || !json.ok || !json.extracted) {
                setReceiptStatus(wrap, 'warn', json.message || 'Receipt attached — please enter details manually.');
                return;
            }
            const ex = json.extracted;
            const filled = [];
            const amountIn = form.querySelector('input[name="amount"]');
            const catIn = form.querySelector('input[name="category_name"]');
            const descIn = form.querySelector('textarea[name="description"]');
            const bankIn = form.querySelector('input[name="payout_bank"]');

            if (ex.amount && amountIn) {
                amountIn.value = ex.amount;
                pulseField(amountIn);
                filled.push(`Amount (RM ${ex.amount})`);
            }
            if (ex.category && catIn) {
                catIn.value = ex.category;
                pulseField(catIn);
                filled.push('Category');
            }
            if (ex.description && descIn) {
                descIn.value = ex.description;
                pulseField(descIn);
                filled.push('Justification');
            }

            if (filled.length > 0) {
                setReceiptStatus(wrap, 'ok', `✓ Auto-filled ${filled.join(', ')}. Review/edit any field and enter your Payout Bank Account.`);
                if (bankIn && !bankIn.value.trim()) bankIn.focus();
            } else {
                setReceiptStatus(wrap, 'warn', 'Receipt attached — could not detect fields automatically, please fill in manually.');
            }
        } catch (_) {
            setReceiptStatus(wrap, 'warn', 'Receipt attached — auto-extract unavailable, please fill in manually.');
        }
    };

    const handleReceiptFile = (wrap, rawFile) => {
        const file = normalizeReceiptFile(rawFile);
        const input = wrap.querySelector('[data-rc-input]');
        if (!input) return;
        if (!ALLOWED.includes(file.type) || file.size > MAX_BYTES) {
            setReceiptStatus(wrap, 'warn', 'Unsupported file. Please upload a JPG, PNG, or PDF up to 5 MB.');
            return;
        }
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        updatePreview(wrap, file);
        autoExtract(wrap, file);
    };

    document.addEventListener('change', (e) => {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || !input.matches('[data-rc-input]')) return;
        const wrap = input.closest('[data-receipt-scanner]');
        const file = input.files?.[0];
        if (wrap && file) {
            updatePreview(wrap, file);
            autoExtract(wrap, file);
        }
    });

    document.addEventListener('click', (e) => {
        const clearBtn = e.target instanceof Element ? e.target.closest('[data-rc-clear]') : null;
        if (!clearBtn) return;
        e.preventDefault();
        e.stopPropagation();
        const wrap = clearBtn.closest('[data-receipt-scanner]');
        const input = wrap?.querySelector('[data-rc-input]');
        if (input) input.value = '';
        if (wrap) {
            updatePreview(wrap, null);
            setReceiptStatus(wrap, '', '');
        }
    });

    document.addEventListener('dragover', (e) => {
        const zone = e.target instanceof Element ? e.target.closest('[data-rc-dropzone]') : null;
        if (!zone) return;
        e.preventDefault();
        zone.classList.add('is-dragover');
    });

    document.addEventListener('dragleave', (e) => {
        const zone = e.target instanceof Element ? e.target.closest('[data-rc-dropzone]') : null;
        if (zone) zone.classList.remove('is-dragover');
    });

    document.addEventListener('drop', (e) => {
        const zone = e.target instanceof Element ? e.target.closest('[data-rc-dropzone]') : null;
        if (!zone) return;
        zone.classList.remove('is-dragover');
        const file = e.dataTransfer?.files?.[0];
        const wrap = zone.closest('[data-receipt-scanner]');
        if (wrap && file) {
            e.preventDefault();
            handleReceiptFile(wrap, file);
        }
    });

    document.addEventListener('paste', (e) => {
        const openModal = document.querySelector('.p-modal-backdrop:not([hidden])');
        const wrap = openModal?.querySelector('[data-receipt-scanner]');
        if (!wrap) return;
        const items = Array.from(e.clipboardData?.items || []);
        const fileItem = items.find((it) => it.kind === 'file' && ALLOWED.includes(it.type));
        const file = fileItem?.getAsFile() || Array.from(e.clipboardData?.files || []).find((f) => ALLOWED.includes(f.type));
        if (!file) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        handleReceiptFile(wrap, file);
    }, true);
})();

/* Author: TARHub Team — Universal Photo Upload (Click, Drag & Drop, and Clipboard Paste) */
(() => {
    const MAX_COVER_BYTES = 2097152;
    const COVER_TYPES = ['image/jpeg', 'image/png'];
    const MAX_MULTI_FILES = 12;
    let lastInteractedInput = null;
    const multiQueues = new WeakMap();

    const getMultiQueue = (form) => {
        if (!multiQueues.has(form)) multiQueues.set(form, []);
        return multiQueues.get(form);
    };

    const renderMultiQueue = (form) => {
        const queue = getMultiQueue(form);
        const input = form.querySelector('[data-multi-input]');
        const wrap = form.querySelector('[data-multi-queue-wrap]');
        const grid = form.querySelector('[data-multi-preview]');
        const countEl = form.querySelector('[data-multi-count]');
        const submitBtn = form.querySelector('[data-multi-submit]');
        if (!input || !wrap || !grid) return;

        const dt = new DataTransfer();
        queue.forEach((entry) => dt.items.add(entry.file));
        input.files = dt.files;

        wrap.hidden = queue.length === 0;
        if (countEl) countEl.textContent = `${queue.length} ${queue.length === 1 ? 'photo' : 'photos'} queued`;
        if (submitBtn) submitBtn.textContent = queue.length > 0 ? `+ Upload ${queue.length} ${queue.length === 1 ? 'Photo' : 'Photos'} to Album` : '+ Add Photos to Album';

        grid.innerHTML = '';
        queue.forEach((entry, idx) => {
            const tile = document.createElement('div');
            tile.className = 'ms-queue-item';
            tile.innerHTML = `<img src="${entry.url}" alt=""><button type="button" class="ms-queue-remove" data-multi-remove="${idx}" aria-label="Remove photo">&times;</button>`;
            grid.appendChild(tile);
        });
    };

    const appendMultiFiles = (form, fileList, sourceLabel) => {
        const queue = getMultiQueue(form);
        let added = 0;
        Array.from(fileList || []).forEach((raw) => {
            if (queue.length >= MAX_MULTI_FILES) return;
            const file = normalizeFile(raw);
            if (!COVER_TYPES.includes(file.type) || file.size > MAX_COVER_BYTES) return;
            queue.push({ file, url: URL.createObjectURL(file) });
            added += 1;
        });
        if (added > 0) {
            renderMultiQueue(form);
            showToast(`${sourceLabel}: +${added} ${added === 1 ? 'photo' : 'photos'} (${queue.length} queued)`);
        } else {
            showToast('Choose JPEG or PNG images up to 2 MB (max 12 per batch).');
        }
    };

    const showToast = (message) => {
        document.querySelector('.upload-paste-toast')?.remove();
        const toast = document.createElement('div');
        toast.className = 'upload-paste-toast';
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 2200);
    };

    const isVisible = (el) => {
        if (!el || el.disabled) return false;
        const host = el.closest('.cover-field, .admin-cat-card, .form-row, label') || el;
        if (host.closest('[hidden], .p-modal-backdrop[aria-hidden="true"]')) return false;
        const rect = host.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0;
    };

    const acceptsFile = (input, file) => {
        const accept = (input.getAttribute('accept') || '').trim().toLowerCase();
        if (!accept) return true;
        const mime = (file.type || '').toLowerCase();
        const ext = '.' + ((file.name || '').split('.').pop() || '').toLowerCase();
        return accept.split(',').some((rule) => {
            const r = rule.trim();
            if (!r) return false;
            if (r.endsWith('/*')) return mime.startsWith(r.slice(0, -1));
            if (r.startsWith('.')) return ext === r;
            return mime === r;
        });
    };

    const normalizeFile = (file) => {
        if (file.name && file.name !== 'image.png') return file;
        const ext = (file.type || 'image/png').split('/')[1]?.replace('jpeg', 'jpg') || 'png';
        return new File([file], `pasted-photo.${ext}`, { type: file.type || 'image/png' });
    };

    const assignFileToInput = (input, rawFile, sourceLabel) => {
        const file = normalizeFile(rawFile);
        if (!acceptsFile(input, file)) {
            showToast(`Unsupported file type (${file.type || file.name}).`);
            return false;
        }
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        lastInteractedInput = input;
        input.dispatchEvent(new Event('change', { bubbles: true }));

        const field = input.closest('.cover-field');
        if (field) {
            field.classList.add('is-pasted');
            setTimeout(() => field.classList.remove('is-pasted'), 900);
        }
        showToast(`${sourceLabel}: ${file.name}`);
        return true;
    };

    const updateCoverPreview = (input) => {
        const field = input.closest('.cover-field');
        const preview = field?.querySelector('img');
        const clearBtn = field?.querySelector('[data-cover-clear]');
        if (!preview) return;
        const file = input.files?.[0] || null;
        const invalid = file && (file.size > MAX_COVER_BYTES || !COVER_TYPES.includes(file.type));
        input.setCustomValidity(invalid ? 'Choose a JPEG or PNG up to 2 MB.' : '');
        if (invalid) input.reportValidity();
        if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
        preview.src = file && !invalid ? URL.createObjectURL(file) : preview.dataset.defaultCover;
        if (clearBtn) clearBtn.hidden = !file || Boolean(invalid);
    };

    const findInputFromTarget = (target) => {
        if (!(target instanceof Element)) return null;
        if (target.matches('input[type="file"]')) return target;
        const zone = target.closest('.cover-field, .admin-cat-card, [data-dropzone], .form-row, label');
        return zone?.querySelector('input[type="file"]') || null;
    };

    const resolvePasteTarget = (activeEl) => {
        const direct = findInputFromTarget(activeEl);
        if (direct && isVisible(direct)) return direct;

        const openModal = document.querySelector('.p-modal-backdrop:not([hidden])');
        if (openModal) {
            const modalInput = openModal.querySelector('input[type="file"]');
            if (modalInput && isVisible(modalInput)) return modalInput;
        }

        if (lastInteractedInput && document.contains(lastInteractedInput) && isVisible(lastInteractedInput)) {
            return lastInteractedInput;
        }

        const visibleInputs = Array.from(document.querySelectorAll('input[type="file"]')).filter(isVisible);
        const cover = visibleInputs.find((i) => i.matches('[data-cover-input]'));
        return cover || (visibleInputs.length === 1 ? visibleInputs[0] : visibleInputs[0] || null);
    };

    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
        if (input.matches('[data-multi-input]')) {
            const form = input.closest('[data-multi-photo-upload]');
            if (form && input.files?.length) appendMultiFiles(form, input.files, 'Added');
            return;
        }
        lastInteractedInput = input;
        if (input.matches('[data-cover-input]')) updateCoverPreview(input);
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;

        const lbOpen = target?.closest('[data-ms-lb-open]');
        if (lbOpen) {
            const lb = document.querySelector('[data-ms-lightbox]');
            const img = lb?.querySelector('[data-ms-lb-img]');
            const cap = lb?.querySelector('[data-ms-lb-caption]');
            if (lb && img) {
                img.src = lbOpen.getAttribute('data-lb-src') || '';
                if (cap) cap.textContent = lbOpen.getAttribute('data-lb-caption') || '';
                lb.hidden = false;
            }
            return;
        }
        if (target?.closest('[data-ms-lb-close]')) {
            const lb = document.querySelector('[data-ms-lightbox]');
            if (lb) lb.hidden = true;
            return;
        }

        const remBtn = target?.closest('[data-multi-remove]');
        if (remBtn) {
            const form = remBtn.closest('[data-multi-photo-upload]');
            if (form) {
                const idx = Number(remBtn.getAttribute('data-multi-remove'));
                const queue = getMultiQueue(form);
                if (queue[idx]) {
                    URL.revokeObjectURL(queue[idx].url);
                    queue.splice(idx, 1);
                    renderMultiQueue(form);
                }
            }
            return;
        }

        const clearAll = target?.closest('[data-multi-clear-all]');
        if (clearAll) {
            const form = clearAll.closest('[data-multi-photo-upload]');
            if (form) {
                const queue = getMultiQueue(form);
                queue.forEach((e) => URL.revokeObjectURL(e.url));
                queue.length = 0;
                renderMultiQueue(form);
            }
            return;
        }

        const clearBtn = target?.closest('[data-cover-clear]');
        if (clearBtn) {
            event.preventDefault();
            event.stopPropagation();
            const input = clearBtn.closest('.cover-field')?.querySelector('[data-cover-input]');
            if (input) {
                input.value = '';
                updateCoverPreview(input);
            }
            return;
        }
        const input = findInputFromTarget(target);
        if (input) lastInteractedInput = input;
    });

    const toggleDragVisual = (target, active) => {
        if (!(target instanceof Element)) return;
        const host = target.closest('.cover-field, .admin-cat-card, [data-dropzone], .form-row, label') || target;
        if (host.querySelector('input[type="file"]') || host.matches('input[type="file"]')) {
            host.classList.toggle('is-dragover', active);
        }
    };

    document.addEventListener('dragover', (event) => {
        const multiZone = event.target instanceof Element ? event.target.closest('[data-multi-dropzone]') : null;
        if (multiZone) {
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
            multiZone.classList.add('is-dragover');
            return;
        }
        const input = findInputFromTarget(event.target);
        if (!input) return;
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
        toggleDragVisual(event.target, true);
    });

    document.addEventListener('dragleave', (event) => {
        const multiZone = event.target instanceof Element ? event.target.closest('[data-multi-dropzone]') : null;
        if (multiZone) multiZone.classList.remove('is-dragover');
        toggleDragVisual(event.target, false);
    });

    document.addEventListener('drop', (event) => {
        const multiZone = event.target instanceof Element ? event.target.closest('[data-multi-dropzone]') : null;
        if (multiZone) {
            multiZone.classList.remove('is-dragover');
            const form = multiZone.closest('[data-multi-photo-upload]');
            if (form && event.dataTransfer?.files?.length) {
                event.preventDefault();
                appendMultiFiles(form, event.dataTransfer.files, 'Dropped');
            }
            return;
        }
        const input = findInputFromTarget(event.target);
        toggleDragVisual(event.target, false);
        if (!input) return;
        const file = event.dataTransfer?.files?.[0];
        if (!file) return;
        event.preventDefault();
        assignFileToInput(input, file, 'Dropped');
    });

    document.addEventListener('paste', (event) => {
        const items = Array.from(event.clipboardData?.items || []);
        const imageFiles = items
            .filter((it) => it.kind === 'file' && it.type.startsWith('image/'))
            .map((it) => it.getAsFile())
            .filter(Boolean);
        const fallback = imageFiles.length ? imageFiles : Array.from(event.clipboardData?.files || []).filter((f) => f.type.startsWith('image/'));
        if (!fallback.length) return;

        const openModal = document.querySelector('.p-modal-backdrop:not([hidden])');
        const multiForm = !openModal ? document.querySelector('[data-multi-photo-upload]') : null;
        if (multiForm && isVisible(multiForm.querySelector('[data-multi-dropzone]'))) {
            event.preventDefault();
            appendMultiFiles(multiForm, fallback, 'Pasted');
            return;
        }

        const targetInput = resolvePasteTarget(document.activeElement);
        if (!targetInput) return;
        event.preventDefault();
        assignFileToInput(targetInput, fallback[0], 'Pasted');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const lb = document.querySelector('[data-ms-lightbox]');
            if (lb && !lb.hidden) lb.hidden = true;
        }
    });
})();

/* Author: TARHub Team — Universal Photo Upload (Click, Drag & Drop, and Clipboard Paste) */
(() => {
    const MAX_COVER_BYTES = 2097152;
    const COVER_TYPES = ['image/jpeg', 'image/png'];
    let lastInteractedInput = null;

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
        lastInteractedInput = input;
        if (input.matches('[data-cover-input]')) updateCoverPreview(input);
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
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
        const input = findInputFromTarget(event.target);
        if (!input) return;
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
        toggleDragVisual(event.target, true);
    });

    document.addEventListener('dragleave', (event) => {
        toggleDragVisual(event.target, false);
    });

    document.addEventListener('drop', (event) => {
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
        const imageItem = items.find((it) => it.kind === 'file' && it.type.startsWith('image/'));
        const file = imageItem?.getAsFile() || event.clipboardData?.files?.[0] || null;
        if (!file) return;

        const targetInput = resolvePasteTarget(document.activeElement);
        if (!targetInput) return;
        event.preventDefault();
        assignFileToInput(targetInput, file, 'Pasted');
    });
})();

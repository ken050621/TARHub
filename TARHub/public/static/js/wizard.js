/* Author: TARHub Team (Module 1 - Interactive Society Wizard & Live Preview) */
(() => {
    const TIPS = {
        1: 'Choose an official, clear name — TAR UMT Admin reviews your proposal before publishing it on Discover.',
        2: 'Click any category chip or type your own topic. This determines which Discover category rail features your society.',
        3: 'Pick your primary TAR UMT campus branch or Online/Hybrid. You can host events at any venue once approved.',
        4: 'Describe your mission and regular meetups. Drag & drop or paste (Ctrl+V) a cover photo to make your society stand out.',
        5: 'Click Edit on any row to adjust details, save as a draft for later, or submit now for TAR UMT Admin review.',
    };

    const bindSocietyWizard = () => {
        const wiz = document.querySelector('[data-society-wizard]');
        if (!wiz || wiz.dataset.bound === '1') return;
        wiz.dataset.bound = '1';

        const steps = Array.from(wiz.querySelectorAll('[data-wiz-step]'));
        const segs = Array.from(wiz.querySelectorAll('[data-wizard-progress] [data-seg]'));
        const fillBar = wiz.querySelector('[data-wiz-fill]');
        const isEditing = wiz.dataset.editing === '1';

        const nameInput = wiz.querySelector('[data-wiz-name]');
        const catInput = wiz.querySelector('[data-wiz-category-input]');
        const locInput = wiz.querySelector('[data-wiz-location]');
        const descInput = wiz.querySelector('[data-wiz-desc]');
        const coverInput = wiz.querySelector('[data-cover-input]');
        const topicBtns = Array.from(wiz.querySelectorAll('[data-wiz-topic]'));
        const locBtns = Array.from(wiz.querySelectorAll('[data-wiz-loc-pick]'));

        const prevName = wiz.querySelector('[data-prev-name]');
        const prevCat = wiz.querySelector('[data-prev-cat]');
        const prevLoc = wiz.querySelector('[data-prev-loc]');
        const prevDesc = wiz.querySelector('[data-prev-desc]');
        const prevCover = wiz.querySelector('[data-prev-cover]');
        const tipEl = wiz.querySelector('[data-wiz-tip]');
        const charEl = wiz.querySelector('[data-wiz-char-count]');

        let current = 1;
        let maxReached = isEditing ? steps.length : 1;

        const clearErrors = () => {
            wiz.querySelectorAll('.auth-hint-err').forEach((el) => { el.textContent = ''; });
        };

        const validateStep = (stepNum) => {
            clearErrors();
            if (stepNum === 1 && !nameInput?.value.trim()) {
                const err = wiz.querySelector('[data-wiz-name-err]');
                if (err) err.textContent = 'Please enter a society name before continuing.';
                nameInput?.focus();
                return false;
            }
            if (stepNum === 2 && (!catInput || catInput.value.trim().length < 2)) {
                const err = wiz.querySelector('[data-wiz-cat-err]');
                if (err) err.textContent = 'Please select or enter a category (at least 2 characters).';
                catInput?.focus();
                return false;
            }
            if (stepNum === 3 && !locInput?.value.trim()) {
                const err = wiz.querySelector('[data-wiz-location-err]');
                if (err) err.textContent = 'Please enter your base campus or location.';
                locInput?.focus();
                return false;
            }
            if (stepNum === 4 && (!descInput || descInput.value.trim().length < 15)) {
                const err = wiz.querySelector('[data-wiz-desc-err]');
                if (err) err.textContent = 'Please write at least a short description (15+ characters).';
                descInput?.focus();
                return false;
            }
            return true;
        };

        const syncPreview = () => {
            const nameVal = nameInput?.value.trim() || '';
            const catVal = catInput?.value.trim() || '';
            const locVal = locInput?.value.trim() || '';
            const descVal = descInput?.value.trim() || '';

            if (prevName) prevName.textContent = nameVal || 'Your Society Name';
            if (prevCat) prevCat.textContent = catVal || 'Category';
            if (prevLoc) prevLoc.textContent = locVal || 'TARUMT Campus';
            if (prevDesc) prevDesc.textContent = descVal || 'Your society mission and regular campus activities will appear here.';
            if (charEl) charEl.textContent = `${descVal.length} chars`;
        };

        const syncCategoryChips = (filterMode = false) => {
            const raw = catInput?.value.trim() || '';
            const lower = raw.toLowerCase();
            let exactMatch = false;
            topicBtns.forEach((btn) => {
                const label = (btn.dataset.wizTopic || '').toLowerCase();
                const isMatch = lower !== '' && label === lower;
                if (isMatch) exactMatch = true;
                btn.classList.toggle('selected', isMatch);
                const mark = btn.querySelector('[data-topic-mark]');
                if (mark) mark.textContent = isMatch ? '✓' : '+';
            });
            topicBtns.forEach((btn) => {
                const label = (btn.dataset.wizTopic || '').toLowerCase();
                btn.hidden = filterMode && !exactMatch && lower !== '' && !label.includes(lower);
            });
            syncPreview();
        };

        const syncLocationPills = () => {
            const val = (locInput?.value.trim() || '').toLowerCase();
            locBtns.forEach((b) => {
                b.classList.toggle('selected', (b.dataset.wizLocPick || '').toLowerCase() === val);
            });
            syncPreview();
        };

        const syncCoverPreview = () => {
            const fieldImg = wiz.querySelector('.cover-field img');
            if (prevCover && fieldImg?.src) prevCover.src = fieldImg.src;
        };

        const goTo = (n) => {
            current = Math.max(1, Math.min(steps.length, n));
            maxReached = Math.max(maxReached, current);
            steps.forEach((s) => { s.hidden = Number(s.dataset.wizStep) !== current; });
            segs.forEach((seg) => {
                const sNum = Number(seg.dataset.seg);
                seg.classList.toggle('active', sNum === current);
                seg.classList.toggle('is-done', sNum < current);
                seg.classList.toggle('is-reachable', sNum <= maxReached);
            });
            if (fillBar && steps.length > 1) {
                fillBar.style.width = `${((current - 1) / (steps.length - 1)) * 100}%`;
            }
            if (tipEl) tipEl.textContent = TIPS[current] || '';
            if (current === 5) {
                const setTxt = (sel, val) => { const el = wiz.querySelector(sel); if (el) el.textContent = val || '—'; };
                setTxt('[data-rev-name]', nameInput?.value.trim());
                setTxt('[data-rev-category]', catInput?.value.trim());
                setTxt('[data-rev-location]', locInput?.value.trim());
                setTxt('[data-rev-desc]', descInput?.value.trim());
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        segs.forEach((seg) => {
            seg.addEventListener('click', () => {
                const target = Number(seg.dataset.seg);
                if (target === current) return;
                if (target > current && !validateStep(current)) return;
                if (target <= maxReached || isEditing || target === current + 1) goTo(target);
            });
        });

        wiz.querySelectorAll('[data-wiz-jump]').forEach((btn) => {
            btn.addEventListener('click', () => goTo(Number(btn.dataset.wizJump)));
        });

        wiz.querySelectorAll('[data-wiz-next]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (validateStep(current)) goTo(current + 1);
            });
        });

        wiz.querySelectorAll('[data-wiz-prev]').forEach((btn) => {
            btn.addEventListener('click', () => goTo(current - 1));
        });

        topicBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (catInput) catInput.value = btn.dataset.wizTopic || '';
                syncCategoryChips(false);
            });
        });

        wiz.querySelector('[data-wiz-cat-clear]')?.addEventListener('click', () => {
            if (!catInput) return;
            catInput.value = '';
            syncCategoryChips(false);
            catInput.focus();
        });

        locBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (locInput) locInput.value = btn.dataset.wizLocPick || '';
                syncLocationPills();
            });
        });

        wiz.querySelector('[data-wiz-autofill]')?.addEventListener('click', () => {
            const n = nameInput?.value.trim() || 'our TAR UMT society';
            const c = catInput?.value.trim() || 'student';
            const l = locInput?.value.trim() || 'TARUMT Setapak';
            if (descInput) {
                descInput.value = `Welcome to ${n}! We are a student-led ${c} community based at ${l}. Whether you are a beginner or experienced enthusiast, join us for hands-on workshops, friendly meetups, and collaborative campus projects throughout the semester.`;
                clearErrors();
                syncPreview();
            }
        });

        nameInput?.addEventListener('input', syncPreview);
        catInput?.addEventListener('input', () => syncCategoryChips(true));
        locInput?.addEventListener('input', syncLocationPills);
        descInput?.addEventListener('input', syncPreview);
        coverInput?.addEventListener('change', () => setTimeout(syncCoverPreview, 40));
        wiz.querySelector('[data-cover-clear]')?.addEventListener('click', () => setTimeout(syncCoverPreview, 40));

        syncCategoryChips(false);
        syncLocationPills();
        syncPreview();
        goTo(1);
    };

    window.tarhubBindWizard = bindSocietyWizard;
    document.addEventListener('DOMContentLoaded', bindSocietyWizard);
})();

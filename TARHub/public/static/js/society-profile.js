/* Author: TARHub Team — Society Details Interactive Controls (Share, Star Picker, Filters, Lightbox) */
(() => {
    const bindSocietyProfile = () => {
        const root = document.querySelector('[data-soc-profile]');
        if (!root || root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        // 1. Copy Share Link
        const copyBtn = root.querySelector('[data-soc-copy-link]');
        copyBtn?.addEventListener('click', async () => {
            const url = window.location.origin + window.location.pathname;
            const lbl = copyBtn.querySelector('[data-soc-copy-label]');
            try {
                await navigator.clipboard.writeText(url);
                copyBtn.classList.add('is-copied');
                if (lbl) lbl.textContent = 'Link copied!';
                setTimeout(() => {
                    copyBtn.classList.remove('is-copied');
                    if (lbl) lbl.textContent = 'Share society link';
                }, 1800);
            } catch (_) {
                // Clipboard unavailable
            }
        });

        // 2. Sync Save Society pill text when toggled by app.js
        const savePill = root.querySelector('.soc-save-pill[data-save-society]');
        if (savePill) {
            const obs = new MutationObserver(() => {
                const span = savePill.querySelector('span');
                if (span) span.textContent = savePill.classList.contains('is-saved') ? 'Saved' : 'Save';
            });
            obs.observe(savePill, { attributes: true, attributeFilter: ['class'] });
        }

        // 3. Interactive 5-Star Rating Picker
        const picker = root.querySelector('[data-star-picker]');
        const starInput = root.querySelector('[data-star-input]');
        const caption = root.querySelector('[data-star-caption]');
        if (picker && starInput) {
            const btns = Array.from(picker.querySelectorAll('[data-star-val]'));
            const paint = (val) => {
                btns.forEach((b) => b.classList.toggle('is-on', Number(b.dataset.starVal) <= val));
                const activeBtn = btns.find((b) => Number(b.dataset.starVal) === val);
                if (caption) caption.textContent = activeBtn ? `${val} / 5 · ${activeBtn.dataset.starLbl}` : '';
            };
            btns.forEach((btn) => {
                const val = Number(btn.dataset.starVal);
                btn.addEventListener('mouseenter', () => paint(val));
                btn.addEventListener('click', () => {
                    starInput.value = String(val);
                    paint(val);
                });
            });
            picker.addEventListener('mouseleave', () => paint(Number(starInput.value) || 5));
            paint(Number(starInput.value) || 5);
        }

        // 4. Events Tab Filter & Search
        const evWrap = root.querySelector('[data-soc-events]');
        if (evWrap) {
            const pills = Array.from(evWrap.querySelectorAll('[data-ev-filter]'));
            const items = Array.from(evWrap.querySelectorAll('[data-ev-item]'));
            const groups = Array.from(evWrap.querySelectorAll('[data-ev-group]'));
            const search = evWrap.querySelector('[data-ev-search]');
            const emptyEl = evWrap.querySelector('[data-ev-empty]');
            let filter = evWrap.dataset.initFilter || 'all';

            const applyEv = () => {
                const term = (search?.value || '').trim().toLowerCase();
                let visible = 0;
                groups.forEach((g) => {
                    const gKey = g.dataset.evGroup;
                    g.hidden = filter !== 'all' && filter !== gKey;
                });
                items.forEach((it) => {
                    const show = (filter === 'all' || it.dataset.bucket === filter)
                        && (term === '' || (it.dataset.search || '').includes(term));
                    it.hidden = !show;
                    if (show) visible += 1;
                });
                pills.forEach((p) => p.classList.toggle('active', p.dataset.evFilter === filter));
                if (emptyEl) emptyEl.hidden = visible > 0 || items.length === 0;
            };
            pills.forEach((p) => p.addEventListener('click', () => { filter = p.dataset.evFilter || 'all'; applyEv(); }));
            search?.addEventListener('input', applyEv);
        }

        // 5. Members Tab Filter & Search
        const memWrap = root.querySelector('[data-soc-members]');
        if (memWrap) {
            const pills = Array.from(memWrap.querySelectorAll('[data-mem-filter]'));
            const cards = Array.from(memWrap.querySelectorAll('[data-mem-card]'));
            const search = memWrap.querySelector('[data-mem-search]');
            const emptyEl = memWrap.querySelector('[data-mem-empty]');
            let role = 'all';

            const applyMem = () => {
                const term = (search?.value || '').trim().toLowerCase();
                let visible = 0;
                cards.forEach((c) => {
                    const show = (role === 'all' || c.dataset.role === role)
                        && (term === '' || (c.dataset.search || '').includes(term));
                    c.hidden = !show;
                    if (show) visible += 1;
                });
                pills.forEach((p) => p.classList.toggle('active', p.dataset.memFilter === role));
                if (emptyEl) emptyEl.hidden = visible > 0 || cards.length === 0;
            };
            pills.forEach((p) => p.addEventListener('click', () => { role = p.dataset.memFilter || 'all'; applyMem(); }));
            search?.addEventListener('input', applyMem);
        }

        // 6. Ratings Tab Star Filter & Sort
        const revWrap = root.querySelector('[data-soc-ratings]');
        if (revWrap) {
            const pills = Array.from(revWrap.querySelectorAll('[data-rev-filter]'));
            const list = revWrap.querySelector('[data-rev-list]');
            const sortSel = revWrap.querySelector('[data-rev-sort]');
            const emptyEl = revWrap.querySelector('[data-rev-empty]');
            let starFilter = 'all';

            const applyRev = () => {
                if (!list) return;
                const cards = Array.from(list.querySelectorAll('[data-rev-card]'));
                const mode = sortSel?.value || 'recent';
                cards.sort((a, b) => {
                    if (mode === 'highest') return Number(b.dataset.rating) - Number(a.dataset.rating) || Number(b.dataset.ts) - Number(a.dataset.ts);
                    if (mode === 'lowest') return Number(a.dataset.rating) - Number(b.dataset.rating) || Number(b.dataset.ts) - Number(a.dataset.ts);
                    return Number(b.dataset.ts) - Number(a.dataset.ts);
                });
                let visible = 0;
                cards.forEach((c) => {
                    list.appendChild(c);
                    const show = starFilter === 'all' || c.dataset.rating === starFilter;
                    c.hidden = !show;
                    if (show) visible += 1;
                });
                pills.forEach((p) => p.classList.toggle('active', p.dataset.revFilter === starFilter));
                if (emptyEl) emptyEl.hidden = visible > 0 || cards.length === 0;
            };
            pills.forEach((p) => p.addEventListener('click', () => { starFilter = p.dataset.revFilter || 'all'; applyRev(); }));
            sortSel?.addEventListener('change', applyRev);
        }

        // 7. Photo Lightbox
        const lb = document.querySelector('[data-soc-lightbox]');
        const lbImg = lb?.querySelector('[data-soc-lb-img]');
        const lbCap = lb?.querySelector('[data-soc-lb-caption]');
        const closeLb = () => { if (lb) lb.hidden = true; };
        root.querySelectorAll('[data-soc-lb-open]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!lb || !lbImg) return;
                lbImg.src = btn.dataset.lbSrc || '';
                if (lbCap) lbCap.textContent = btn.dataset.lbCaption || '';
                lb.hidden = false;
            });
        });
        lb?.querySelectorAll('[data-soc-lb-close]').forEach((el) => el.addEventListener('click', closeLb));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && lb && !lb.hidden) closeLb(); });
    };

    window.tarhubBindSocietyProfile = bindSocietyProfile;
    document.addEventListener('DOMContentLoaded', bindSocietyProfile);
})();

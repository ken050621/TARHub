/* Author: TARHub Team. Manage Society and Treasury Portal interactivity. */
(() => {
    const syncDigitsField = (el) => {
        const label = el.getAttribute('data-digits-only') || 'Bank account number';
        const val = el.value;
        const row = el.closest('.form-row') || el.parentElement;
        let errBox = row?.querySelector('[data-digits-error]');
        const hasNonDigits = val !== '' && !/^[0-9]+$/.test(val);
        const tooLong = val.length > 60;
        const msg = hasNonDigits
            ? `${label} must contain digits only (0-9). Letters, spaces, and punctuation are not allowed.`
            : (tooLong ? `${label} must not exceed 60 digits.` : '');
        el.setCustomValidity(msg);
        if (msg !== '') {
            if (!errBox && row) {
                errBox = document.createElement('div');
                errBox.setAttribute('data-digits-error', '1');
                errBox.style.cssText = 'color:var(--brand-primary);font-size:0.75rem;margin-top:4px;font-weight:600;';
                row.appendChild(errBox);
            }
            if (errBox) errBox.textContent = msg;
            return false;
        }
        if (errBox) errBox.remove();
        return !(el.hasAttribute('required') && val === '');
    };

    const bindPortal = () => {
        // 1. Portal Modals (Create Event, Budget Category Split, Sponsorship Vault, Submit Claim)
        if (!document.body.dataset.pModalBound) {
            document.body.dataset.pModalBound = '1';
            const closeModals = () => {
                document.querySelectorAll('.p-modal-backdrop:not([hidden])').forEach((m) => {
                    m.hidden = true;
                    m.setAttribute('aria-hidden', 'true');
                    m.querySelectorAll('[data-vault-output]').forEach((el) => {
                        el.innerHTML = '';
                        el.classList.remove('visible');
                    });
                });
                document.body.style.overflow = '';
            };

            document.addEventListener('click', (e) => {
                const openBtn = e.target.closest('[data-p-open]');
                if (openBtn) {
                    e.preventDefault();
                    const modal = document.getElementById(openBtn.getAttribute('data-p-open') || '');
                    if (modal) {
                        closeModals();
                        modal.hidden = false;
                        modal.setAttribute('aria-hidden', 'false');
                        document.body.style.overflow = 'hidden';
                    }
                    return;
                }
                if (e.target.closest('[data-p-close]') || e.target.classList.contains('p-modal-backdrop')) {
                    closeModals();
                }
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModals(); });
            document.addEventListener('submit', (e) => {
                const form = e.target.closest('form');
                if (form) {
                    const digitFields = Array.from(form.querySelectorAll('[data-digits-only]'));
                    for (const df of digitFields) {
                        if (!syncDigitsField(df)) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            df.reportValidity();
                            return;
                        }
                    }
                    const confirmMsg = form.getAttribute('data-portal-confirm');
                    if (confirmMsg && !window.confirm(confirmMsg)) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        return;
                    }
                }
                if (e.target.closest('.p-modal-backdrop')) closeModals();
            }, true);
        }

        document.querySelectorAll('[data-digits-only]').forEach((input) => {
            if (input.dataset.digitsBound) return;
            input.dataset.digitsBound = '1';
            input.addEventListener('input', () => syncDigitsField(input));
        });

        const mode = document.querySelector('#modal-create-event [name="mode"]');
        const venue = document.querySelector('#event-campus-venue');
        if (mode && venue && !mode.dataset.venueBound) {
            mode.dataset.venueBound = '1';
            const updateVenue = () => {
                const online = mode.value === 'online';
                venue.disabled = online;
                venue.required = !online;
                venue.closest('[data-event-venue-row]').hidden = online;
            };
            mode.addEventListener('change', updateVenue);
            updateVenue();
        }

        const preopenedModal = document.querySelector('.p-modal-backdrop:not([hidden])');
        if (preopenedModal) {
            document.body.style.overflow = 'hidden';
            preopenedModal.querySelector('input:not([type="hidden"]), textarea, select')?.focus({ preventScroll: true });
        }

        // 2. Society Switcher Dropdown in Sidebar
        document.querySelectorAll('[data-portal-switch]').forEach((sel) => {
            if (sel.dataset.bound) return;
            sel.dataset.bound = '1';
            sel.addEventListener('change', () => {
                if (!sel.value) return;
                if (window.tarhubAjaxNavigate) window.tarhubAjaxNavigate(sel.value);
                else window.location.href = sel.value;
            });
        });

        // 3. In-Memory AJAX Decryption inside Sponsorship / Claim Vaults
        document.querySelectorAll('[data-vault-decrypt]').forEach((btn) => {
            if (btn.dataset.bound) return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', async () => {
                const url = btn.getAttribute('data-vault-decrypt') || '';
                const csrf = btn.getAttribute('data-vault-csrf') || '';
                const targetId = btn.getAttribute('data-vault-target') || '';
                const out = targetId ? document.getElementById(targetId) : btn.parentElement?.querySelector('[data-vault-output]');
                if (!url || !out) return;
                btn.disabled = true;
                try {
                    const body = new FormData();
                    body.append('_csrf', csrf);
                    const res = await fetch(url, {
                        method: 'POST',
                        body,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const data = await res.json();
                    out.innerHTML = '';
                    out.classList.add('visible');
                    if (data.ok) {
                        const rows = [];
                        if (data.bankAccount) rows.push(`Bank Account: ${data.bankAccount}`);
                        if (data.email) rows.push(`Liaison Email: ${data.email}`);
                        if (data.payoutBank) rows.push(`Claimant Payout Bank: ${data.payoutBank}`);
                        rows.forEach((line) => {
                            const d = document.createElement('div');
                            d.className = 'mono';
                            d.style.fontWeight = '600';
                            d.textContent = line;
                            out.appendChild(d);
                        });
                    } else {
                        out.textContent = data.error || 'Society Owner privileges required.';
                        out.style.color = 'var(--brand-primary)';
                    }
                } catch (_) {
                    out.classList.add('visible');
                    out.textContent = 'Decryption request failed.';
                } finally {
                    btn.disabled = false;
                }
            });
        });

        // 4. 2-Pane Expense Claims Master-Detail Switcher & Live Filter
        const claimsRoot = document.querySelector('[data-claims-workspace]');
        if (claimsRoot && !claimsRoot.dataset.bound) {
            claimsRoot.dataset.bound = '1';
            const rows = Array.from(claimsRoot.querySelectorAll('[data-claim-row]'));
            const panes = Array.from(claimsRoot.querySelectorAll('[data-claim-detail]'));
            const searchEl = claimsRoot.querySelector('[data-claim-search]');
            const filterBtns = Array.from(claimsRoot.querySelectorAll('[data-claim-filter]'));
            let activeFilter = 'all';

            const selectClaim = (id) => {
                rows.forEach((r) => r.classList.toggle('active', r.getAttribute('data-claim-row') === id));
                panes.forEach((p) => { p.style.display = p.getAttribute('data-claim-detail') === id ? '' : 'none'; });
            };

            const matchesFilter = (st) => {
                if (activeFilter === 'all') return true;
                if (activeFilter === 'pending') return st === 'submitted' || st === 'amendment_requested';
                return st === activeFilter;
            };

            const applyFilter = () => {
                const q = (searchEl?.value || '').trim().toLowerCase();
                let firstVisible = null;
                rows.forEach((r) => {
                    const st = r.getAttribute('data-claim-status') || '';
                    const txt = r.getAttribute('data-claim-text') || r.textContent.toLowerCase();
                    const ok = matchesFilter(st) && (q === '' || txt.includes(q));
                    r.hidden = !ok;
                    if (ok && !firstVisible) firstVisible = r;
                });
                const cur = rows.find((r) => r.classList.contains('active') && !r.hidden);
                if (!cur && firstVisible) selectClaim(firstVisible.getAttribute('data-claim-row'));
            };

            rows.forEach((r) => r.addEventListener('click', () => selectClaim(r.getAttribute('data-claim-row'))));
            filterBtns.forEach((b) => b.addEventListener('click', () => {
                activeFilter = b.getAttribute('data-claim-filter') || 'all';
                filterBtns.forEach((x) => x.classList.toggle('active', x === b));
                applyFilter();
            }));
            searchEl?.addEventListener('input', applyFilter);
        }

        // 5. Receipt Preview Zoom Toggle
        document.querySelectorAll('[data-zoom-toggle]').forEach((btn) => {
            if (btn.dataset.bound) return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', () => {
                const box = document.getElementById(btn.getAttribute('data-zoom-toggle') || '');
                if (!box) return;
                const z = box.classList.toggle('zoomed');
                btn.textContent = z ? 'Reset Zoom' : 'Zoom 125%';
            });
        });

        // 6. Print / Save PDF
        document.querySelectorAll('[data-portal-print]').forEach((btn) => {
            if (btn.dataset.bound) return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', () => window.print());
        });

        // 7. Community Members Directory Live Search
        document.querySelectorAll('[data-member-search]').forEach((input) => {
            if (input.dataset.bound) return;
            input.dataset.bound = '1';
            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                document.querySelectorAll('[data-member-item]').forEach((card) => {
                    const txt = card.getAttribute('data-member-item') || '';
                    card.hidden = q !== '' && !txt.includes(q);
                });
            });
        });

        // 8. Profile Bio Live Character Counter
        const bioInput = document.querySelector('[data-bio-input]');
        const bioCounter = document.querySelector('[data-bio-counter]');
        if (bioInput && bioCounter && !bioInput.dataset.bound) {
            bioInput.dataset.bound = '1';
            bioInput.addEventListener('input', () => {
                bioCounter.textContent = `${bioInput.value.length} / 280`;
            });
        }

        // 9. Profile Interactive Interest Tag Picker
        const picker = document.querySelector('[data-interest-picker]');
        if (picker && !picker.dataset.bound) {
            picker.dataset.bound = '1';
            const hidden = picker.querySelector('[data-interest-hidden]');
            const chipsBox = picker.querySelector('[data-interest-chips]');
            const countEl = picker.querySelector('[data-interest-count]');
            const customIn = picker.querySelector('[data-interest-custom]');
            const addBtn = picker.querySelector('[data-interest-add]');

            const syncTags = () => {
                const selected = Array.from(chipsBox.querySelectorAll('.interest-chip.is-selected'))
                    .map((b) => (b.getAttribute('data-interest-chip') || '').trim())
                    .filter(Boolean);
                if (hidden) hidden.value = selected.join(', ');
                if (countEl) countEl.textContent = `${selected.length} selected`;
            };

            const bindChip = (btn) => {
                if (btn.dataset.bound) return;
                btn.dataset.bound = '1';
                btn.addEventListener('click', () => {
                    const next = !btn.classList.contains('is-selected');
                    if (next && chipsBox.querySelectorAll('.interest-chip.is-selected').length >= 15) return;
                    btn.classList.toggle('is-selected', next);
                    btn.setAttribute('aria-pressed', next ? 'true' : 'false');
                    syncTags();
                });
            };
            chipsBox.querySelectorAll('[data-interest-chip]').forEach(bindChip);

            const addCustom = () => {
                const val = (customIn?.value || '').trim();
                if (!val) return;
                const existing = Array.from(chipsBox.querySelectorAll('[data-interest-chip]'))
                    .find((b) => (b.getAttribute('data-interest-chip') || '').toLowerCase() === val.toLowerCase());
                if (existing) {
                    existing.classList.add('is-selected');
                    existing.setAttribute('aria-pressed', 'true');
                } else {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'interest-chip is-selected';
                    btn.setAttribute('data-interest-chip', val);
                    btn.setAttribute('aria-pressed', 'true');
                    btn.textContent = val;
                    chipsBox.appendChild(btn);
                    bindChip(btn);
                }
                if (customIn) customIn.value = '';
                syncTags();
            };
            addBtn?.addEventListener('click', addCustom);
            customIn?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); addCustom(); }
            });
        }
        // 10. Admin User Directory Live Search
        document.querySelectorAll('[data-admin-user-search]').forEach((input) => {
            if (input.dataset.bound) return;
            input.dataset.bound = '1';
            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                document.querySelectorAll('[data-admin-user-row]').forEach((row) => {
                    const txt = row.getAttribute('data-admin-user-row') || '';
                    row.hidden = q !== '' && !txt.includes(q);
                });
            });
        });
        // 11. Manage Society — Live Profile & Branding Editor
        const msEd = document.querySelector('[data-ms-profile-editor]');
        if (msEd && msEd.dataset.bound !== '1') {
            msEd.dataset.bound = '1';
            const nameIn = msEd.querySelector('[data-ms-name]');
            const catIn = msEd.querySelector('[data-ms-cat]');
            const locIn = msEd.querySelector('[data-ms-loc]');
            const descIn = msEd.querySelector('[data-ms-desc]');
            const coverIn = msEd.querySelector('[data-cover-input]');
            const charsEl = msEd.querySelector('[data-ms-chars]');
            const pName = msEd.querySelector('[data-ms-prev-name]');
            const pCat = msEd.querySelector('[data-ms-prev-cat]');
            const pLoc = msEd.querySelector('[data-ms-prev-loc]');
            const pDesc = msEd.querySelector('[data-ms-prev-desc]');
            const pCover = msEd.querySelector('[data-ms-prev-cover]');

            const sync = () => {
                if (pName) pName.textContent = nameIn?.value.trim() || 'Society Name';
                if (pCat) pCat.textContent = catIn?.value.trim() || 'Category';
                if (pLoc) pLoc.textContent = locIn?.value.trim() || 'TARUMT Campus';
                if (pDesc) pDesc.textContent = descIn?.value.trim() || '';
                if (charsEl) charsEl.textContent = `${(descIn?.value || '').length} chars`;
                const cLow = (catIn?.value.trim() || '').toLowerCase();
                msEd.querySelectorAll('[data-ms-cat-pick]').forEach((b) => b.classList.toggle('is-on', (b.dataset.msCatPick || '').toLowerCase() === cLow));
                const lLow = (locIn?.value.trim() || '').toLowerCase();
                msEd.querySelectorAll('[data-ms-loc-pick]').forEach((b) => b.classList.toggle('is-on', (b.dataset.msLocPick || '').toLowerCase() === lLow));
            };
            const syncCover = () => {
                const img = msEd.querySelector('.cover-field img');
                if (pCover && img?.src) pCover.src = img.src;
            };

            msEd.querySelectorAll('[data-ms-cat-pick]').forEach((b) => b.addEventListener('click', () => {
                if (catIn) { catIn.value = b.dataset.msCatPick || ''; catIn.focus(); }
                sync();
            }));
            msEd.querySelectorAll('[data-ms-loc-pick]').forEach((b) => b.addEventListener('click', () => {
                if (locIn) { locIn.value = b.dataset.msLocPick || ''; locIn.focus(); }
                sync();
            }));
            [nameIn, catIn, locIn, descIn].forEach((el) => el?.addEventListener('input', sync));
            coverIn?.addEventListener('change', () => setTimeout(syncCover, 40));
            msEd.querySelector('[data-cover-clear]')?.addEventListener('click', () => setTimeout(syncCover, 40));
            sync();
        }

        // 12. Manage Events — Instant Status Filter & Search
        const meWrap = document.querySelector('[data-me-workspace]');
        if (meWrap && meWrap.dataset.bound !== '1') {
            meWrap.dataset.bound = '1';
            const tabs = Array.from(meWrap.querySelectorAll('[data-me-filter]'));
            const rows = Array.from(meWrap.querySelectorAll('[data-me-row]'));
            const search = meWrap.querySelector('[data-me-search]');
            const emptyEl = meWrap.querySelector('[data-me-empty]');
            let st = 'all';
            const applyMe = () => {
                const q = (search?.value || '').trim().toLowerCase();
                let vis = 0;
                rows.forEach((r) => {
                    const ok = (st === 'all' || r.dataset.status === st) && (q === '' || (r.dataset.search || '').includes(q));
                    r.hidden = !ok;
                    if (ok) vis += 1;
                });
                tabs.forEach((t) => t.classList.toggle('active', t.dataset.meFilter === st));
                if (emptyEl) emptyEl.hidden = vis > 0 || rows.length === 0;
            };
            tabs.forEach((t) => t.addEventListener('click', () => { st = t.dataset.meFilter || 'all'; applyMe(); }));
            search?.addEventListener('input', applyMe);
        }
    };

    window.tarhubBindPortal = bindPortal;
    document.addEventListener('DOMContentLoaded', bindPortal);
})();

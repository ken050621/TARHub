/* Author: TARHub Team. TARHub Lightweight Progressive Enhancement */
const tarhubBindHeader = () => {
    const trigger = document.querySelector('[data-avatar-trigger]');
    const panel = document.querySelector('[data-avatar-panel]');
    const menu = trigger?.closest('.avatar-menu');
    if (trigger && panel && menu && !trigger.dataset.bound) {
        trigger.dataset.bound = '1';
        let closeTimer = null;
        const setOpen = (open) => {
            clearTimeout(closeTimer);
            panel.classList.toggle('open', open);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        menu.addEventListener('mouseenter', () => setOpen(true));
        menu.addEventListener('mouseleave', () => {
            closeTimer = setTimeout(() => setOpen(false), 140);
        });
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            setOpen(!panel.classList.contains('open'));
        });
        panel.addEventListener('click', (e) => {
            if (e.target.closest('a.dropdown-item')) setOpen(false);
        });
        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') setOpen(false);
        });
    }
    window.tarhubBindSearch?.();
};

const tarhubSetAdminTab = (selected, remember = false) => {
    const root = document.querySelector('[data-admin-console]');
    if (!root) return;

    const tabs = Array.from(root.querySelectorAll('[data-admin-tab]'));
    const sections = Array.from(root.querySelectorAll('[data-admin-section]'));
    const validTabs = new Set(['all', ...sections.map((section) => section.dataset.adminSection)]);
    const activeTab = validTabs.has(selected) ? selected : 'all';

    tabs.forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.adminTab === activeTab));
    });
    sections.forEach((section) => {
        section.hidden = activeTab !== 'all' && section.dataset.adminSection !== activeTab;
    });

    if (remember) {
        const url = new URL(window.location.href);
        url.hash = activeTab === 'all' ? '' : `tab:${activeTab}`;
        window.history.replaceState(null, '', url);
    }
};

const tarhubFilterAdminProposals = (filter = 'pending') => {
    const rows = Array.from(document.querySelectorAll('[data-proposal-row]'));
    const empty = document.querySelector('[data-proposal-empty]');
    const filters = Array.from(document.querySelectorAll('[data-proposal-filter]'));
    if (filters.length === 0) return;

    let visibleCount = 0;
    rows.forEach((row) => {
        const visible = filter === 'all' || ['pending', 'pending_approval'].includes(row.dataset.proposalStatus);
        row.hidden = !visible;
        row.style.display = visible ? '' : 'none';
        if (visible) visibleCount += 1;
    });
    if (empty) {
        empty.hidden = visibleCount > 0;
        empty.style.display = visibleCount > 0 ? 'none' : '';
    }
    filters.forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.proposalFilter === filter));
    });
};

if (!window.tarhubAdminInteractionsBound) {
    window.tarhubAdminInteractionsBound = true;
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const tab = target?.closest('[data-admin-tab]');
        if (tab && document.querySelector('[data-admin-console]')?.contains(tab)) {
            tarhubSetAdminTab(tab.dataset.adminTab || 'all', true);
            return;
        }
        const filter = target?.closest('[data-proposal-filter]');
        if (filter && document.querySelector('[data-admin-console]')?.contains(filter)) {
            tarhubFilterAdminProposals(filter.dataset.proposalFilter || 'pending');
        }
    });
    window.addEventListener('popstate', () => {
        const tab = window.location.hash.startsWith('#tab:') ? window.location.hash.slice(5) : 'all';
        tarhubSetAdminTab(tab);
    });
}

const tarhubBindAdminConsole = () => {
    if (!document.querySelector('[data-admin-console]')) return;
    const tab = window.location.hash.startsWith('#tab:') ? window.location.hash.slice(5) : 'all';
    tarhubSetAdminTab(tab);
    tarhubFilterAdminProposals('pending');
};

const tarhubBindPage = () => {
    window.tarhubBindFlashes?.();
    window.tarhubBindNotifications?.();
    tarhubBindAdminConsole();

    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        if (btn.dataset.bound) return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            if (emailInput && passInput) {
                emailInput.value = btn.getAttribute('data-demo-email') || '';
                passInput.value = 'password';
                emailInput.focus();
            }
        });
    });

    // Password show/hide toggles
    document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
        if (btn.dataset.bound) return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-toggle-pass') || '');
            if (!target) return;
            target.type = target.type === 'password' ? 'text' : 'password';
        });
    });

    // Live Register Email Uniqueness Check + Confirm Password Match
    const regForm = document.querySelector('[data-register-form]');
    if (regForm && !regForm.dataset.bound) {
        regForm.dataset.bound = '1';
        const emailInput = regForm.querySelector('[data-check-email]');
        const emailHint = regForm.querySelector('[data-email-hint]');
        const passInput = regForm.querySelector('[data-reg-pass]');
        const confirmInput = regForm.querySelector('[data-reg-confirm]');
        const confirmHint = regForm.querySelector('[data-confirm-hint]');
        const submitBtn = regForm.querySelector('[data-reg-submit]');

        let emailAvailable = true;
        let emailTimer = null;

        const syncSubmit = () => {
            const p1 = passInput?.value || '';
            const p2 = confirmInput?.value || '';
            const matchOk = p2 === '' || p1 === p2;
            if (confirmHint) {
                if (p2 === '') {
                    confirmHint.textContent = '';
                    confirmHint.className = 'auth-field-hint';
                } else if (matchOk) {
                    confirmHint.textContent = '✓ Passwords match';
                    confirmHint.className = 'auth-field-hint auth-hint-ok';
                } else {
                    confirmHint.textContent = 'Passwords do not match';
                    confirmHint.className = 'auth-field-hint auth-hint-err';
                }
            }
            if (submitBtn) {
                submitBtn.disabled = !emailAvailable || (p2 !== '' && p1 !== p2);
            }
        };

        emailInput?.addEventListener('input', () => {
            if (emailTimer) clearTimeout(emailTimer);
            const val = emailInput.value.trim();
            if (val === '' || !val.includes('@')) {
                emailAvailable = true;
                if (emailHint) { emailHint.textContent = ''; emailHint.className = 'auth-field-hint'; }
                syncSubmit();
                return;
            }
            if (emailHint) {
                emailHint.textContent = 'Checking email availability...';
                emailHint.className = 'auth-field-hint auth-hint-muted';
            }
            emailTimer = setTimeout(async () => {
                try {
                    const res = await fetch('/auth/check-email?email=' + encodeURIComponent(val));
                    const data = await res.json();
                    emailAvailable = Boolean(data.available);
                    if (emailHint) {
                        emailHint.textContent = emailAvailable ? '✓ ' + data.message : '✕ ' + data.message;
                        emailHint.className = 'auth-field-hint ' + (emailAvailable ? 'auth-hint-ok' : 'auth-hint-err');
                    }
                    syncSubmit();
                } catch (_) {
                    emailAvailable = true;
                    syncSubmit();
                }
            }, 300);
        });

        passInput?.addEventListener('input', syncSubmit);
        confirmInput?.addEventListener('input', syncSubmit);
    }

    // Discover auto-submit filter dropdowns + horizontal category rail arrows
    document.querySelectorAll('[data-auto-submit] select').forEach((sel) => {
        if (sel.dataset.bound) return;
        sel.dataset.bound = '1';
        sel.addEventListener('change', () => sel.form?.requestSubmit());
    });

    document.querySelectorAll('[data-cat-rail-wrap]').forEach((wrap) => {
        if (wrap.dataset.bound) return;
        wrap.dataset.bound = '1';
        const rail = wrap.querySelector('[data-cat-rail]');
        const prev = wrap.querySelector('[data-rail-prev]');
        const next = wrap.querySelector('[data-rail-next]');
        if (!rail) return;

        const syncArrows = () => {
            if (prev) prev.hidden = rail.scrollLeft <= 12;
            if (next) next.hidden = rail.scrollLeft + rail.clientWidth >= rail.scrollWidth - 12;
        };
        prev?.addEventListener('click', () => rail.scrollBy({ left: -340, behavior: 'smooth' }));
        next?.addEventListener('click', () => rail.scrollBy({ left: 340, behavior: 'smooth' }));
        rail.addEventListener('scroll', syncArrows, { passive: true });
        window.addEventListener('resize', syncArrows, { passive: true });
        syncArrows();
    });

    // 5-Step Meetup-Style Society Creation Wizard
    const wiz = document.querySelector('[data-society-wizard]');
    if (wiz && !wiz.dataset.bound) {
        wiz.dataset.bound = '1';
        const steps = Array.from(wiz.querySelectorAll('[data-wiz-step]'));
        const segs = Array.from(document.querySelectorAll('[data-wizard-progress] [data-seg]'));
        const catInput = wiz.querySelector('[data-wiz-category-input]');
        const locInput = wiz.querySelector('[data-wiz-location]');
        const nameInput = wiz.querySelector('[data-wiz-name]');
        const descInput = wiz.querySelector('[data-wiz-desc]');
        let current = 1;

        const goTo = (n) => {
            current = Math.max(1, Math.min(steps.length, n));
            steps.forEach((s) => { s.hidden = Number(s.getAttribute('data-wiz-step')) !== current; });
            segs.forEach((seg) => { seg.classList.toggle('active', Number(seg.getAttribute('data-seg')) <= current); });
            if (current === 5) {
                const setTxt = (sel, val) => { const el = wiz.querySelector(sel); if (el) el.textContent = val || '—'; };
                setTxt('[data-rev-name]', nameInput?.value.trim());
                setTxt('[data-rev-category]', catInput?.value.trim());
                setTxt('[data-rev-location]', locInput?.value.trim());
                setTxt('[data-rev-desc]', descInput?.value.trim());
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        wiz.querySelectorAll('[data-wiz-loc-pick]').forEach((btn) => {
            btn.addEventListener('click', () => {
                wiz.querySelectorAll('[data-wiz-loc-pick]').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                if (locInput) locInput.value = btn.getAttribute('data-wiz-loc-pick') || '';
            });
        });

        const topicFilter = wiz.querySelector('[data-wiz-topic-filter]');
        const topicBtns = Array.from(wiz.querySelectorAll('[data-wiz-topic]'));
        topicFilter?.addEventListener('input', () => {
            const q = topicFilter.value.trim().toLowerCase();
            topicBtns.forEach((b) => { b.hidden = q !== '' && !b.textContent.toLowerCase().includes(q); });
        });
        topicBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                topicBtns.forEach((b) => {
                    b.classList.remove('selected');
                    const m = b.querySelector('[data-topic-mark]');
                    if (m) m.textContent = '+';
                });
                btn.classList.add('selected');
                const m = btn.querySelector('[data-topic-mark]');
                if (m) m.textContent = '✓';
                if (catInput) catInput.value = btn.getAttribute('data-wiz-topic') || 'Technology';
            });
        });
        const syncCategorySelection = () => {
            const value = catInput?.value.trim().toLowerCase() || '';
            topicBtns.forEach((btn) => {
                const selected = value !== '' && (btn.getAttribute('data-wiz-topic') || '').trim().toLowerCase() === value;
                btn.classList.toggle('selected', selected);
                const mark = btn.querySelector('[data-topic-mark]');
                if (mark) mark.textContent = selected ? '✓' : '+';
            });
        };
        catInput?.addEventListener('input', syncCategorySelection);
        syncCategorySelection();

        wiz.querySelector('[data-wiz-autofill]')?.addEventListener('click', () => {
            const n = nameInput?.value.trim() || 'our TAR UMT society';
            const c = catInput?.value.trim() || 'Technology';
            const l = locInput?.value.trim() || 'TARUMT, Setapak';
            if (descInput) {
                descInput.value = `Welcome to ${n}! We are a student-led ${c} community based at ${l}. Whether you are a beginner or experienced enthusiast, join us for hands-on workshops, friendly meetups, and collaborative campus projects throughout the semester.`;
                const err = wiz.querySelector('[data-wiz-desc-err]');
                if (err) err.textContent = '';
            }
        });

        wiz.querySelectorAll('[data-wiz-next]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (current === 1 && (!nameInput || nameInput.value.trim() === '')) {
                    const err = wiz.querySelector('[data-wiz-name-err]');
                    if (err) err.textContent = 'Please enter a society name before continuing.';
                    nameInput?.focus();
                    return;
                }
                if (current === 3 && !locInput?.value.trim()) {
                    const err = wiz.querySelector('[data-wiz-location-err]');
                    if (err) err.textContent = 'Enter the base campus or location.';
                    locInput?.focus();
                    return;
                }
                if (current === 4 && (!descInput || descInput.value.trim().length < 15)) {
                    const err = wiz.querySelector('[data-wiz-desc-err]');
                    if (err) err.textContent = 'Please write at least a short description (15+ characters).';
                    descInput?.focus();
                    return;
                }
                const ne = wiz.querySelector('[data-wiz-name-err]');
                const de = wiz.querySelector('[data-wiz-desc-err]');
                if (ne) ne.textContent = '';
                if (de) de.textContent = '';
                const le = wiz.querySelector('[data-wiz-location-err]');
                if (le) le.textContent = '';
                goTo(current + 1);
            });
        });

        wiz.querySelectorAll('[data-wiz-prev]').forEach((btn) => {
            btn.addEventListener('click', () => goTo(current - 1));
        });
    }

    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        if (btn.dataset.bound) return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', async () => {
            const input = document.querySelector(btn.getAttribute('data-copy-target') || '');
            if (!input) return;
            try {
                await navigator.clipboard.writeText(input.value);
                const prev = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = prev; }, 1400);
            } catch (_) {
                input.select();
                document.execCommand('copy');
            }
        });
    });

    window.tarhubBindScanner?.();
    window.tarhubBindTicketing?.();
};

const tarhubSyncNav = () => {
    const path = window.location.pathname;
    document.querySelectorAll('[data-nav-prefix]').forEach((el) => {
        const prefix = el.getAttribute('data-nav-prefix') || '';
        const active = path === prefix || path.startsWith(prefix + '/');
        el.classList.toggle('is-active', active);
    });
    const panel = document.querySelector('[data-avatar-panel]');
    const trigger = document.querySelector('[data-avatar-trigger]');
    panel?.classList.remove('open');
    trigger?.setAttribute('aria-expanded', 'false');
};

window.tarhubBindHeader = tarhubBindHeader;
window.tarhubBindPage = tarhubBindPage;
window.tarhubSyncNav = tarhubSyncNav;

document.addEventListener('DOMContentLoaded', () => {
    tarhubBindHeader();
    tarhubBindPage();
    tarhubSyncNav();

    const syncScroll = () => {
        const topbar = document.querySelector('header.topbar');
        topbar?.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    window.addEventListener('scroll', syncScroll, { passive: true });
    syncScroll();
});

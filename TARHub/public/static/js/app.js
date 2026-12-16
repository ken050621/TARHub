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

    document.querySelectorAll('[data-card-slider-wrap]').forEach((wrap) => {
        if (wrap.dataset.bound) return;
        wrap.dataset.bound = '1';
        const track = wrap.querySelector('[data-card-slider]');
        const prev = wrap.querySelector('[data-slider-prev]');
        const next = wrap.querySelector('[data-slider-next]');
        if (!track) return;
        const step = () => Math.max(300, Math.round(track.clientWidth * 0.85));
        const sync = () => {
            if (prev) prev.disabled = track.scrollLeft <= 10;
            if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 10;
        };
        prev?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
        next?.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
        track.addEventListener('scroll', sync, { passive: true });
        window.addEventListener('resize', sync, { passive: true });
        sync();
    });

    document.querySelectorAll('[data-comm-sidebar]').forEach((box) => {
        const input = box.querySelector('[data-comm-filter]');
        if (!input || input.dataset.bound) return;
        input.dataset.bound = '1';
        const items = Array.from(box.querySelectorAll('[data-comm-item]'));
        const empty = box.querySelector('[data-comm-empty]');
        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            let shown = 0;
            items.forEach((el) => {
                const ok = term === '' || (el.dataset.commName || '').includes(term);
                el.hidden = !ok;
                if (ok) shown += 1;
            });
            if (empty) empty.hidden = shown > 0;
        });
    });

    document.querySelectorAll('[data-soc-switcher]').forEach((sw) => {
        if (sw.dataset.bound) return;
        sw.dataset.bound = '1';
        const btn = sw.querySelector('[data-sw-trigger]');
        const menu = sw.querySelector('[data-sw-menu]');
        const filter = sw.querySelector('[data-sw-filter]');
        const opts = Array.from(sw.querySelectorAll('[data-sw-opt]'));
        const empty = sw.querySelector('[data-sw-empty]');
        if (!btn || !menu) return;
        const setOpen = (open) => {
            sw.classList.toggle('is-open', open);
            menu.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && filter) { filter.value = ''; opts.forEach((o) => { o.hidden = false; }); if (empty) empty.hidden = true; setTimeout(() => filter.focus(), 20); }
        };
        btn.addEventListener('click', (e) => { e.stopPropagation(); setOpen(menu.hidden); });
        document.addEventListener('click', (e) => { if (!menu.hidden && !sw.contains(e.target)) setOpen(false); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) setOpen(false); });
        filter?.addEventListener('input', () => {
            const q = filter.value.trim().toLowerCase();
            let n = 0;
            opts.forEach((o) => { const ok = q === '' || (o.dataset.swName || '').includes(q); o.hidden = !ok; if (ok) n += 1; });
            if (empty) empty.hidden = n > 0;
        });
    });

    // Society Creation Wizard is initialized by wizard.js
    if (typeof window.tarhubBindWizard === 'function') {
        window.tarhubBindWizard();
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
    window.tarhubBindSocietyProfile?.();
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

// Direct 1-click AJAX Save / Bookmark on Event & Society Cards
document.addEventListener('click', async (event) => {
    const btn = event.target instanceof Element ? event.target.closest('[data-save-event], [data-save-society]') : null;
    if (!btn || btn.dataset.busy === '1') return;
    event.preventDefault();
    event.stopPropagation();

    const isSociety = btn.hasAttribute('data-save-society');
    const attr = isSociety ? 'data-save-society' : 'data-save-event';
    const itemId = btn.getAttribute(attr);
    const kind = isSociety ? 'society' : 'event';
    const endpoint = isSociety ? `/societies/${itemId}/bookmark` : `/events/${itemId}/bookmark`;
    const csrf = btn.dataset.csrf || '';
    const wasSaved = btn.classList.contains('is-saved');
    const applyState = (saved) => {
        document.querySelectorAll(`[${attr}="${itemId}"]`).forEach((el) => {
            el.classList.toggle('is-saved', saved);
            el.setAttribute('aria-pressed', saved ? 'true' : 'false');
            el.setAttribute('aria-label', saved ? `Remove from saved ${kind}s` : `Save ${kind}`);
            el.setAttribute('title', saved ? 'Saved' : `Save ${kind}`);
        });
    };

    btn.dataset.busy = '1';
    applyState(!wasSaved);
    try {
        const body = new URLSearchParams({ _csrf: csrf });
        const res = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
        });
        if (!res.ok) throw new Error('Save failed');
        const data = await res.json();
        applyState(Boolean(data.saved));
    } catch (_) {
        applyState(wasSaved);
    } finally {
        btn.dataset.busy = '0';
    }
});

// Event Q&A inline Reply toggle
document.addEventListener('click', (event) => {
    const toggle = event.target instanceof Element ? event.target.closest('[data-qa-reply-toggle]') : null;
    if (!toggle) return;
    const id = toggle.getAttribute('data-qa-reply-toggle');
    const form = document.querySelector(`[data-qa-reply-form="${id}"]`);
    if (!form) return;
    const opening = form.hidden;
    document.querySelectorAll('[data-qa-reply-form]').forEach((f) => { f.hidden = true; });
    form.hidden = !opening;
    if (opening) form.querySelector('input[name="body"]')?.focus();
});

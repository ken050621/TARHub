/* Author: TARHub Team (Module 2) */
(() => {
    const ICONS = {
        coral: '<svg class="icon icon-sm" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
        teal: '<svg class="icon icon-sm" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
        building: '<svg class="icon icon-sm" viewBox="0 0 24 24"><rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01"/></svg>',
        globe: '<svg class="icon icon-sm" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
        pin: '<svg class="icon icon-sm" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
    };

    const makeOptionBtn = (item, currentVal, onPick) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'suggest-item';
        btn.setAttribute('role', 'option');
        if (item.value.toLowerCase() === currentVal.toLowerCase()) {
            btn.classList.add('active');
        }
        btn.setAttribute('aria-selected', btn.classList.contains('active') ? 'true' : 'false');

        const iconWrap = document.createElement('span');
        iconWrap.className = 'suggest-icon' + (item.icon === 'coral' ? ' suggest-icon-coral' : item.icon === 'teal' ? ' suggest-icon-teal' : '');
        iconWrap.innerHTML = ICONS[item.icon] || ICONS.pin;

        const text = document.createElement('span');
        text.className = 'suggest-text';

        const title = document.createElement('span');
        title.className = 'suggest-title';
        title.textContent = item.label;

        if (item.badge) {
            const pill = document.createElement('span');
            pill.className = 'suggest-pill' + (item.badge === 'Virtual' ? ' suggest-pill-teal' : item.badge !== 'Default' ? ' suggest-pill-muted' : '');
            pill.textContent = item.badge;
            title.appendChild(pill);
        }

        const sub = document.createElement('span');
        sub.className = 'suggest-sub';
        sub.textContent = item.sub || '';

        text.appendChild(title);
        text.appendChild(sub);
        btn.appendChild(iconWrap);
        btn.appendChild(text);

        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => onPick(item));
        return btn;
    };

    const bindSearchBar = () => {
        const bar = document.querySelector('[data-search-bar]');
        if (!bar || bar.dataset.searchBound) return;
        bar.dataset.searchBound = '1';

        const qInput = bar.querySelector('[data-query-input]');
        const qClear = bar.querySelector('[data-clear-query]');
        const qKbd = bar.querySelector('[data-search-kbd]');
        const qPopover = bar.querySelector('[data-query-popover]');
        const qOptions = Array.from(bar.querySelectorAll('[data-query-option]'));

        const locInput = bar.querySelector('[data-loc-input]');
        const defaultLocation = locInput?.dataset.defaultLocation || '';
        const locClear = bar.querySelector('[data-clear-loc]');
        const locPopover = bar.querySelector('[data-loc-popover]');
        const locResults = bar.querySelector('[data-loc-results]');
        const locStatus = bar.querySelector('[data-loc-status]');
        const locAttribution = bar.querySelector('[data-loc-attribution]');
        const modeHidden = bar.querySelector('[data-search-mode]');

        let debounceTimer = null;
        let locAbort = null;

        const syncControls = () => {
            const hasQ = (qInput?.value || '').trim() !== '';
            if (qClear) qClear.hidden = !hasQ;
            if (qKbd) qKbd.hidden = hasQ;
            const location = locInput?.value.trim() || '';
            if (locClear) locClear.hidden = location === '' || location === defaultLocation;
        };

        const closeAll = () => {
            qPopover?.classList.remove('open');
            showLocationPopover(false);
        };

        const showLocationPopover = (open) => {
            locPopover?.classList.toggle('open', open);
            locInput?.setAttribute('aria-expanded', String(open));
            if (!open) locInput?.removeAttribute('aria-activedescendant');
        };

        const pickLocation = (item) => {
            if (locInput) locInput.value = item.value;
            if (modeHidden) modeHidden.value = item.mode || '';
            syncControls();
            closeAll();
            bar.requestSubmit();
        };

        const renderLocationSuggestions = (data, typed) => {
            if (!locResults) return;
            locResults.innerHTML = '';
            locInput?.removeAttribute('aria-activedescendant');
            locStatus.hidden = !data.unavailable;
            locStatus.textContent = data.unavailable ? 'Live suggestions are unavailable. You can still search your location.' : '';
            locAttribution.hidden = !data.geoapify;
            const currentVal = (locInput?.value || '').trim();
            const campuses = Array.isArray(data.campuses) ? data.campuses : [];
            const places = Array.isArray(data.places) ? data.places : [];

            if (campuses.length > 0) {
                const lbl = document.createElement('div');
                lbl.className = 'popover-label';
                lbl.textContent = 'TAR UMT Campuses & Virtual';
                locResults.appendChild(lbl);
                campuses.forEach((c) => locResults.appendChild(makeOptionBtn(c, currentVal, pickLocation)));
            }

            if (places.length > 0) {
                if (campuses.length > 0) {
                    const sep = document.createElement('div');
                    sep.className = 'popover-sep';
                    locResults.appendChild(sep);
                }
                const lbl = document.createElement('div');
                lbl.className = 'popover-label';
                lbl.textContent = typed.length >= 2 ? 'Cities & Other Places' : 'Popular Malaysia Locations';
                locResults.appendChild(lbl);
                places.forEach((p) => locResults.appendChild(makeOptionBtn(p, currentVal, pickLocation)));
            }

            const hasExact = [...campuses, ...places].some((x) => x.value.toLowerCase() === typed.toLowerCase());
            if (typed !== '' && !hasExact) {
                const sep = document.createElement('div');
                sep.className = 'popover-sep';
                locResults.appendChild(sep);
                locResults.appendChild(makeOptionBtn({
                    label: `Search in "${typed}"`,
                    sub: 'Use the location you entered',
                    value: typed,
                    mode: '',
                    badge: '',
                    icon: 'coral',
                }, '', pickLocation));
            }
            locResults.querySelectorAll('[role="option"]').forEach((option, index) => {
                option.id = `search-location-option-${index}`;
            });
        };

        const fetchLocations = (query, immediate = false) => {
            if (debounceTimer) clearTimeout(debounceTimer);
            locAbort?.abort();
            renderLocationSuggestions({}, query.trim());
            const run = async () => {
                const request = new AbortController();
                locAbort = request;
                if (query.length >= 3) {
                    locStatus.hidden = false;
                    locStatus.textContent = 'Searching places…';
                }
                try {
                    const res = await fetch('/locations/suggest?q=' + encodeURIComponent(query), { signal: request.signal });
                    if (!res.ok) throw new Error('Suggestions unavailable');
                    const data = await res.json();
                    if (!request.signal.aborted) renderLocationSuggestions(data, query.trim());
                } catch (_) {
                    if (!request.signal.aborted) renderLocationSuggestions({ unavailable: true }, query.trim());
                }
            };
            if (immediate) {
                run();
            } else {
                debounceTimer = setTimeout(run, 260);
            }
        };

        const filterQueryOptions = () => {
            const term = (qInput?.value || '').trim().toLowerCase();
            let shown = 0;
            qOptions.forEach((btn) => {
                const ok = term === '' || btn.textContent.toLowerCase().includes(term);
                btn.hidden = !ok;
                if (ok) shown++;
            });
            qPopover?.classList.toggle('open', shown > 0 && document.activeElement === qInput);
        };

        const bindKeys = (input, popover) => {
            input?.addEventListener('keydown', (e) => {
                if (!popover?.classList.contains('open')) return;
                if (e.key === 'Escape') {
                    closeAll();
                    return;
                }
                const items = Array.from(popover.querySelectorAll('.suggest-item:not([hidden])'));
                if (items.length === 0) return;
                const idx = items.findIndex((el) => el.classList.contains('active'));
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const next = e.key === 'ArrowDown' ? (idx + 1) % items.length : (idx < 0 ? items.length - 1 : (idx - 1 + items.length) % items.length);
                    items.forEach((el, index) => {
                        el.classList.toggle('active', index === next);
                        el.setAttribute('aria-selected', String(index === next));
                    });
                    if (items[next].id) input.setAttribute('aria-activedescendant', items[next].id);
                } else if (e.key === 'Enter' && idx >= 0) {
                    e.preventDefault();
                    items[idx].click();
                }
            });
        };

        qInput?.addEventListener('focus', () => {
            showLocationPopover(false);
            filterQueryOptions();
            qPopover?.classList.add('open');
        });
        qInput?.addEventListener('input', () => { syncControls(); filterQueryOptions(); });
        qClear?.addEventListener('click', () => {
            if (!qInput) return;
            qInput.value = '';
            syncControls();
            qInput.focus();
            filterQueryOptions();
        });
        qOptions.forEach((btn) => {
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => {
                if (qInput) qInput.value = btn.getAttribute('data-query-option') || '';
                syncControls();
                closeAll();
                bar.requestSubmit();
            });
        });

        locInput?.addEventListener('focus', () => {
            qPopover?.classList.remove('open');
            showLocationPopover(true);
            locInput.select();
            fetchLocations(locInput.value.trim(), true);
        });
        locInput?.addEventListener('input', () => {
            if (modeHidden) modeHidden.value = '';
            syncControls();
            showLocationPopover(true);
            fetchLocations(locInput.value.trim(), false);
        });
        locClear?.addEventListener('click', () => {
            if (!locInput) return;
            locInput.value = '';
            if (modeHidden) modeHidden.value = '';
            syncControls();
            locInput.focus();
            showLocationPopover(true);
            fetchLocations('', true);
        });

        bar.addEventListener('submit', () => {
            if (locInput && locInput.value.trim() === '') {
                locInput.value = defaultLocation;
            }
            closeAll();
        });
        bar.addEventListener('focusout', (event) => {
            if (!bar.contains(event.relatedTarget)) closeAll();
        });
        bar.addEventListener('tarhub:searchupdated', () => {
            syncControls();
            closeAll();
        });

        bindKeys(qInput, qPopover);
        bindKeys(locInput, locPopover);
        document.addEventListener('click', (e) => { if (!bar.contains(e.target)) closeAll(); });
        syncControls();
    };

    // Global "/" keyboard shortcut to focus search bar
    document.addEventListener('keydown', (e) => {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        const tag = (e.target?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) return;
        const qInput = document.querySelector('[data-query-input]');
        if (qInput) {
            e.preventDefault();
            qInput.focus();
        }
    });

    window.tarhubBindSearch = bindSearchBar;
    document.addEventListener('DOMContentLoaded', bindSearchBar);
})();

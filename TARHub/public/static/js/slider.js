/**
 * TARHub Smooth Editorial Card Slider
 * Supports header pill prev/next controls, live progress bar, dynamic edge fades,
 * and momentum-friendly click-and-drag scrolling without breaking card links.
 */
(() => {
    const bindSliders = () => {
        document.querySelectorAll('[data-card-slider-wrap]').forEach((wrap) => {
            if (wrap.dataset.sliderBound) return;
            wrap.dataset.sliderBound = '1';

            const stage = wrap.querySelector('[data-slider-stage]');
            const track = wrap.querySelector('[data-card-slider]');
            const prev = wrap.querySelector('[data-slider-prev]');
            const next = wrap.querySelector('[data-slider-next]');
            const bar = wrap.querySelector('[data-slider-bar]');
            const fill = wrap.querySelector('[data-slider-fill]');
            if (!track) return;

            const step = () => Math.max(300, Math.round(track.clientWidth * 0.88));

            const sync = () => {
                const max = Math.max(0, track.scrollWidth - track.clientWidth);
                const left = track.scrollLeft;
                const hasLeft = left > 8;
                const hasRight = left < max - 8;

                if (prev) prev.disabled = !hasLeft;
                if (next) next.disabled = !hasRight;
                if (stage) {
                    stage.classList.toggle('has-left', hasLeft);
                    stage.classList.toggle('has-right', hasRight);
                }
                if (bar && fill) {
                    bar.hidden = max <= 8;
                    const ratio = track.scrollWidth > 0 ? track.clientWidth / track.scrollWidth : 1;
                    const widthPct = Math.max(18, Math.min(100, ratio * 100));
                    const progress = max > 0 ? left / max : 0;
                    const offsetPct = progress * (100 - widthPct);
                    fill.style.width = `${widthPct.toFixed(2)}%`;
                    fill.style.transform = `translateX(${(offsetPct / widthPct) * 100}%)`;
                }
            };

            prev?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
            next?.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));

            // Clickable progress track to jump directly
            bar?.addEventListener('click', (e) => {
                const rect = bar.getBoundingClientRect();
                const pct = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                const max = Math.max(0, track.scrollWidth - track.clientWidth);
                track.scrollTo({ left: pct * max, behavior: 'smooth' });
            });

            // Smooth mouse drag-to-scroll (preserves normal clicks on links/buttons)
            let isDown = false;
            let dragged = false;
            let startX = 0;
            let startLeft = 0;

            track.addEventListener('pointerdown', (e) => {
                if (e.pointerType !== 'mouse' || e.button !== 0) return;
                if (e.target.closest('button, input')) return;
                isDown = true;
                dragged = false;
                startX = e.clientX;
                startLeft = track.scrollLeft;
                track.classList.add('is-dragging');
            });

            window.addEventListener('pointermove', (e) => {
                if (!isDown) return;
                const dx = e.clientX - startX;
                if (Math.abs(dx) > 6) dragged = true;
                if (dragged) {
                    track.scrollLeft = startLeft - dx;
                }
            });

            const endDrag = () => {
                if (!isDown) return;
                isDown = false;
                track.classList.remove('is-dragging');
                if (dragged) {
                    setTimeout(() => { dragged = false; }, 40);
                }
            };
            window.addEventListener('pointerup', endDrag);
            window.addEventListener('pointercancel', endDrag);
            track.addEventListener('click', (e) => {
                if (dragged) { e.preventDefault(); e.stopPropagation(); }
            }, true);

            track.addEventListener('scroll', sync, { passive: true });
            window.addEventListener('resize', sync, { passive: true });
            requestAnimationFrame(sync);
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindSliders);
    } else {
        bindSliders();
    }
    document.addEventListener('tarhub:page-loaded', bindSliders);
})();

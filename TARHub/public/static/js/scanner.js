/* Author: TARHub Team (Module 4 — Camera QR Door Scanner) */
(() => {
    let activeStream = null;
    let scanTimer = null;
    let detectorPromise = null;
    let paused = false;
    let inFlight = false;
    let lastToken = '';
    let lastTokenAt = 0;
    let soundEnabled = true;

    const stopCamera = () => {
        if (scanTimer) {
            clearTimeout(scanTimer);
            scanTimer = null;
        }
        if (activeStream) {
            activeStream.getTracks().forEach((t) => t.stop());
            activeStream = null;
        }
    };

    const playTone = (type) => {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!soundEnabled || !AudioCtx) return;
        try {
            const ctx = new AudioCtx();
            const beep = (freq, start, dur) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = type === 'success' ? 'sine' : 'triangle';
                osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
                gain.gain.setValueAtTime(0.08, ctx.currentTime + start);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + dur);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + start);
                osc.stop(ctx.currentTime + start + dur);
            };
            if (type === 'success') { beep(880, 0, 0.09); beep(1174.66, 0.09, 0.14); }
            else { beep(310, 0, 0.14); beep(240, 0.15, 0.16); }
            setTimeout(() => ctx.close().catch(() => {}), 500);
        } catch (_) {}
    };

    const getDetector = () => {
        if (detectorPromise) return detectorPromise;
        if (!('BarcodeDetector' in window)) {
            detectorPromise = Promise.resolve(null);
            return detectorPromise;
        }
        detectorPromise = (async () => {
            try {
                if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
                    const formats = await window.BarcodeDetector.getSupportedFormats();
                    if (!formats.includes('qr_code')) return null;
                }
                return new window.BarcodeDetector({ formats: ['qr_code'] });
            } catch (_) {
                return null;
            }
        })();
        return detectorPromise;
    };

    const decodeSource = async (source, width, height, canvas) => {
        const detector = await getDetector();
        if (detector) {
            try {
                const codes = await detector.detect(source);
                if (codes?.[0]?.rawValue) return codes[0].rawValue.trim();
            } catch (_) {}
        }
        if (typeof window.jsQR !== 'function' || !width || !height) return null;
        const scale = Math.min(1, 720 / Math.max(width, height));
        const w = Math.max(1, Math.round(width * scale));
        const h = Math.max(1, Math.round(height * scale));
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        if (!ctx) return null;
        ctx.drawImage(source, 0, 0, w, h);
        const img = ctx.getImageData(0, 0, w, h);
        const res = window.jsQR(img.data, w, h, { inversionAttempts: 'attemptBoth' });
        return res?.data ? res.data.trim() : null;
    };

    const formatCameraError = (err) => {
        if (!window.isSecureContext) {
            return ['HTTPS or Localhost Required', 'Camera permission requires localhost, 127.0.0.1, or HTTPS. Use image upload or manual paste below.'];
        }
        const map = {
            NotAllowedError: ['Camera Permission Blocked', 'Allow camera access in your browser address bar, then click Enable Camera & Scan.'],
            PermissionDeniedError: ['Camera Permission Blocked', 'Allow camera access in your browser address bar, then click Enable Camera & Scan.'],
            NotFoundError: ['No Camera Detected', 'Connect a webcam or switch to mobile, or use image upload / manual paste below.'],
            DevicesNotFoundError: ['No Camera Detected', 'Connect a webcam or switch to mobile, or use image upload / manual paste below.'],
            NotReadableError: ['Camera Busy', 'Another application or browser tab is using the camera. Close it and retry.'],
            TrackStartError: ['Camera Busy', 'Another application or browser tab is using the camera. Close it and retry.'],
        };
        return map[err?.name || ''] || ['Unable to Start Camera', err?.message || 'Camera failed to initialize. Use image upload or manual paste below.'];
    };

    const prependLogRow = (tbody, att, applyFilter) => {
        if (!tbody || !att) return;
        tbody.querySelector('[data-log-empty]')?.remove();
        const tr = document.createElement('tr');
        tr.setAttribute('data-log-row', '');
        tr.setAttribute('data-search', `${att.name} ${att.studentId} #${att.ticketId}`.toLowerCase());
        tr.className = 'scanner-row-fresh';

        const tdId = document.createElement('td');
        tdId.className = 'mono';
        tdId.textContent = `#${att.ticketId}`;

        const tdName = document.createElement('td');
        const strong = document.createElement('strong');
        strong.textContent = att.name;
        const sub = document.createElement('div');
        sub.className = 'muted mono';
        sub.style.fontSize = '0.74rem';
        sub.textContent = att.studentId;
        tdName.append(strong, sub);

        const tdTime = document.createElement('td');
        tdTime.className = 'mono tabular';
        tdTime.style.textAlign = 'right';
        tdTime.style.fontSize = '0.78rem';
        const parts = String(att.checkedInAt || '').split(' ');
        tdTime.textContent = parts[1] || att.checkedInAt || '';
        const subDate = document.createElement('div');
        subDate.className = 'muted';
        subDate.style.fontSize = '0.7rem';
        subDate.textContent = parts[0] || 'Today';
        tdTime.append(subDate);

        tr.append(tdId, tdName, tdTime);
        tbody.prepend(tr);
        applyFilter();
    };

    const populateCameras = async (camSelect, currentId = '') => {
        if (!camSelect || !navigator.mediaDevices?.enumerateDevices) return;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cams = devices.filter((d) => d.kind === 'videoinput');
            camSelect.innerHTML = '';
            cams.forEach((c, i) => {
                const opt = new Option(c.label || `Camera ${i + 1}`, c.deviceId);
                if (currentId && c.deviceId === currentId) opt.selected = true;
                camSelect.append(opt);
            });
            camSelect.hidden = cams.length <= 1;
        } catch (_) {
            camSelect.hidden = true;
        }
    };

    const bindScanner = () => {
        const root = document.querySelector('[data-qr-scanner]');
        if (!root) { stopCamera(); return; }
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        const q = (sel) => root.querySelector(sel);
        const scanUrl = root.getAttribute('data-scan-url') || '';
        const csrf = root.getAttribute('data-csrf') || '';
        let confirmedCount = Number(root.getAttribute('data-confirmed-count') || 0);

        const video = q('[data-cam-video]');
        const canvas = q('[data-cam-canvas]');
        const stage = q('[data-cam-stage]');
        const overlay = q('[data-cam-overlay]');
        const toggleBtn = q('[data-cam-toggle]');
        const pauseBtn = q('[data-cam-pause]');
        const camSelect = q('[data-cam-select]');
        const soundBtn = q('[data-sound-toggle]');
        const tbody = q('[data-log-tbody]');
        const filterInput = q('[data-log-filter]');
        const manualForm = q('[data-qr-manual-form]');
        const manualInput = q('[data-qr-input]');
        const fileInput = q('[data-qr-file]');

        const setStageState = (state, chip, title = '', desc = '') => {
            stage?.setAttribute('data-state', state);
            const chipEl = q('[data-cam-chip-text]');
            if (chipEl) chipEl.textContent = chip;
            if (overlay) {
                const show = state === 'idle' || state === 'error';
                overlay.hidden = !show;
                if (show && title && q('[data-overlay-title]')) q('[data-overlay-title]').textContent = title;
                if (show && desc && q('[data-overlay-desc]')) q('[data-overlay-desc]').textContent = desc;
            }
            if (q('[data-cam-toggle-label]')) q('[data-cam-toggle-label]').textContent = activeStream ? 'Stop Camera' : 'Start Camera';
            if (toggleBtn) {
                toggleBtn.classList.toggle('btn-primary', !activeStream);
                toggleBtn.classList.toggle('btn-dark', Boolean(activeStream));
            }
            if (pauseBtn) { pauseBtn.hidden = !activeStream; pauseBtn.textContent = paused ? 'Resume' : 'Pause'; }
        };

        const setVerdict = (tone, badge, title, meta) => {
            q('[data-verdict]')?.setAttribute('data-tone', tone);
            if (q('[data-verdict-badge]')) q('[data-verdict-badge]').textContent = badge;
            if (q('[data-verdict-title]')) q('[data-verdict-title]').textContent = title;
            if (q('[data-verdict-meta]')) q('[data-verdict-meta]').textContent = meta;
        };

        const applyFilter = () => {
            if (!tbody || !filterInput) return;
            const term = filterInput.value.trim().toLowerCase();
            tbody.querySelectorAll('[data-log-row]').forEach((row) => {
                row.hidden = term !== '' && !(row.getAttribute('data-search') || '').includes(term);
            });
        };

        const submitPayload = async (token, fromCamera = false) => {
            const clean = (token || '').trim();
            if (!clean || inFlight) return;
            if (fromCamera && clean === lastToken && Date.now() - lastTokenAt < 2400) return;
            lastToken = clean;
            lastTokenAt = Date.now();
            inFlight = true;
            setVerdict('neutral', 'VERIFYING', 'Checking HMAC-SHA256 pass...', 'Validating signature and check-in state');

            try {
                const body = new FormData();
                body.append('_csrf', csrf);
                body.append('qr_payload', clean);
                const res = await fetch(scanUrl, {
                    method: 'POST',
                    body,
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!(res.headers.get('content-type') || '').includes('application/json')) {
                    window.location.href = res.url || window.location.href;
                    return;
                }
                const data = await res.json();
                if (!data.ok || !data.attendee) {
                    const dup = data.status === 'duplicate' || res.status === 409;
                    setVerdict(dup ? 'warning' : 'danger', dup ? 'ALREADY IN' : 'REJECTED', dup ? 'Duplicate Scan Blocked' : 'Verification Failed', data.message || 'Unable to verify QR ticket.');
                    playTone('error');
                    return;
                }
                const att = data.attendee;
                confirmedCount = Number(data.confirmedCount ?? confirmedCount);
                const checked = Number(data.checkedInCount ?? 0);
                const pct = confirmedCount > 0 ? Math.min(100, Math.round((checked / confirmedCount) * 100)) : 0;
                if (q('[data-scan-counter]')) q('[data-scan-counter]').textContent = `${checked} / ${confirmedCount}`;
                if (q('[data-scan-progress]')) q('[data-scan-progress]').style.width = `${pct}%`;
                if (q('[data-log-count]')) q('[data-log-count]').textContent = String(checked);
                prependLogRow(tbody, att, applyFilter);
                setVerdict('success', 'CHECKED IN', `${att.name} (${att.studentId})`, `Ticket #${att.ticketId} verified at ${att.checkedInAt}`);
                playTone('success');
                if (manualInput && !fromCamera) manualInput.value = '';
            } catch (_) {
                setVerdict('danger', 'NETWORK', 'Connection Error', 'Could not reach server. Please retry.');
                playTone('error');
            } finally {
                inFlight = false;
            }
        };

        const scheduleScanLoop = () => {
            if (!activeStream || !video || !canvas || !document.body.contains(root)) { stopCamera(); return; }
            scanTimer = setTimeout(async () => {
                if (!paused && !inFlight && video.readyState >= 2) {
                    const decoded = await decodeSource(video, video.videoWidth, video.videoHeight, canvas);
                    if (decoded) await submitPayload(decoded, true);
                }
                scheduleScanLoop();
            }, 160);
        };

        const startCamera = async (deviceId = '') => {
            stopCamera();
            paused = false;
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                const [t, d] = formatCameraError({});
                setStageState('error', 'Unavailable', t, d);
                return;
            }
            setStageState('paused', 'Requesting Camera...');
            const videoRule = deviceId
                ? { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }
                : { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } };
            try {
                try { activeStream = await navigator.mediaDevices.getUserMedia({ video: videoRule, audio: false }); }
                catch (err) {
                    if (deviceId || err?.name !== 'OverconstrainedError') throw err;
                    activeStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                }
                if (video) { video.srcObject = activeStream; await video.play(); }
                await populateCameras(camSelect, activeStream.getVideoTracks()[0]?.getSettings?.().deviceId || deviceId);
                setStageState('scanning', 'Scanning Live');
                scheduleScanLoop();
            } catch (err) {
                stopCamera();
                const [t, d] = formatCameraError(err);
                setStageState('error', 'Camera Blocked', t, d);
            }
        };

        toggleBtn?.addEventListener('click', () => {
            if (!activeStream) { startCamera(camSelect?.value || ''); return; }
            stopCamera();
            if (video) video.srcObject = null;
            setStageState('idle', 'Camera Idle', 'Camera Stopped', 'Click Enable Camera & Scan when ready for the next attendee.');
        });
        q('[data-cam-start-overlay]')?.addEventListener('click', () => startCamera(camSelect?.value || ''));
        pauseBtn?.addEventListener('click', () => {
            if (!activeStream) return;
            paused = !paused;
            setStageState(paused ? 'paused' : 'scanning', paused ? 'Paused' : 'Scanning Live');
        });
        camSelect?.addEventListener('change', () => { if (activeStream) startCamera(camSelect.value); });
        soundBtn?.addEventListener('click', () => {
            soundEnabled = !soundEnabled;
            soundBtn.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
            soundBtn.textContent = soundEnabled ? 'Sound: On' : 'Sound: Off';
        });
        filterInput?.addEventListener('input', applyFilter);
        manualForm?.addEventListener('submit', (e) => { e.preventDefault(); submitPayload(manualInput?.value || '', false); });
        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            fileInput.value = '';
            if (!file || !canvas) return;
            const img = new Image();
            const objUrl = URL.createObjectURL(file);
            img.onload = async () => {
                const decoded = await decodeSource(img, img.naturalWidth, img.naturalHeight, canvas);
                URL.revokeObjectURL(objUrl);
                if (!decoded) { setVerdict('danger', 'NOT FOUND', 'No QR Code Detected', 'Could not detect a valid QR code in that image.'); playTone('error'); return; }
                if (manualInput) manualInput.value = decoded;
                await submitPayload(decoded, false);
            };
            img.onerror = () => { URL.revokeObjectURL(objUrl); setVerdict('danger', 'INVALID FILE', 'Image Load Failed', 'Please choose a PNG, JPG, or WebP screenshot.'); };
            img.src = objUrl;
        });
    };

    window.tarhubBindScanner = bindScanner;
    window.addEventListener('pagehide', stopCamera);
    document.addEventListener('DOMContentLoaded', bindScanner);
})();

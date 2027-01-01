// Synthesized UI Sound Library (Web Audio API, ui-sound-design recipes)
// Singleton AudioContext, exponential ramps to 0.001, quiet lab-safe volumes.

const STORAGE_KEY = 'monsi_sound_enabled';
let audioCtx = null;

function getAudioContext() {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtx) {
        audioCtx = new Ctx();
    }
    if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
}

export function isSoundEnabled() {
    const saved = localStorage.getItem(STORAGE_KEY);
    return saved === null ? true : saved === '1';
}

export function setSoundEnabled(enabled) {
    localStorage.setItem(STORAGE_KEY, enabled ? '1' : '0');
    updateToggleUI(enabled);
}

// 1. Tactile Mechanical Click: bandpass-filtered noise burst
export function playClick({ frequency = 2600, Q = 4.5, duration = 0.032, volume = 0.16 } = {}) {
    if (!isSoundEnabled()) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    const bufferSize = Math.max(1, Math.floor(ctx.sampleRate * duration));
    const buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) {
        data[i] = Math.random() * 2 - 1;
    }

    const source = ctx.createBufferSource();
    source.buffer = buffer;

    const filter = ctx.createBiquadFilter();
    filter.type = 'bandpass';
    filter.frequency.value = frequency;
    filter.Q.value = Q;

    const gain = ctx.createGain();
    gain.gain.setValueAtTime(volume, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

    source.connect(filter);
    filter.connect(gain);
    gain.connect(ctx.destination);
    source.start(now);
}

// 2. Toggle Switch: rising sine sweep (on) / falling sine sweep (off)
export function playToggle(isOn, { duration = 0.11, volume = 0.14 } = {}) {
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = 'sine';
    osc.frequency.setValueAtTime(isOn ? 500 : 720, now);
    osc.frequency.exponentialRampToValueAtTime(isOn ? 720 : 500, now + duration);

    gain.gain.setValueAtTime(volume, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + duration + 0.01);
}

// 3. Success Action: warm ascending major third (C5 -> E5)
export function playSuccess({ baseFreq = 523.25, interval = 1.25, noteDuration = 0.12, gap = 0.045, volume = 0.14 } = {}) {
    if (!isSoundEnabled()) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    [0, 1].forEach((i) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        const startTime = now + i * (noteDuration + gap);

        osc.type = 'sine';
        osc.frequency.value = baseFreq * Math.pow(interval, i);
        gain.gain.setValueAtTime(volume, startTime);
        gain.gain.exponentialRampToValueAtTime(0.001, startTime + noteDuration);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(startTime);
        osc.stop(startTime + noteDuration + 0.01);
    });
}

// 4. Badge / Cheer: triumphant major triad with subtle +6 cents shimmer on top note
export function playBadge({ baseFreq = 523.25, volume = 0.14 } = {}) {
    if (!isSoundEnabled()) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    const ratios = [1, 1.25, 1.5];

    ratios.forEach((ratio, idx) => {
        const startTime = now + idx * 0.075;
        const dur = idx === 2 ? 0.24 : 0.11;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = idx === 2 ? 'sine' : 'triangle';
        osc.frequency.value = baseFreq * ratio;
        gain.gain.setValueAtTime(volume, startTime);
        gain.gain.exponentialRampToValueAtTime(0.001, startTime + dur);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(startTime);
        osc.stop(startTime + dur + 0.01);

        if (idx === 2) {
            const shimmer = ctx.createOscillator();
            const sGain = ctx.createGain();
            shimmer.type = 'sine';
            shimmer.frequency.value = baseFreq * ratio;
            shimmer.detune.value = 6;
            sGain.gain.setValueAtTime(volume * 0.55, startTime);
            sGain.gain.exponentialRampToValueAtTime(0.001, startTime + dur);

            shimmer.connect(sGain);
            sGain.connect(ctx.destination);
            shimmer.start(startTime);
            shimmer.stop(startTime + dur + 0.01);
        }
    });
}

// 5. Server / Auth Error: filtered sawtooth descending tone
export function playError({ startFreq = 340, endFreq = 185, filterFreq = 1100, duration = 0.2, volume = 0.15 } = {}) {
    if (!isSoundEnabled()) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    const osc = ctx.createOscillator();
    const filter = ctx.createBiquadFilter();
    const gain = ctx.createGain();

    osc.type = 'sawtooth';
    osc.frequency.setValueAtTime(startFreq, now);
    osc.frequency.exponentialRampToValueAtTime(endFreq, now + duration);

    filter.type = 'lowpass';
    filter.frequency.value = filterFreq;
    filter.Q.value = 1;

    gain.gain.setValueAtTime(volume, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

    osc.connect(filter);
    filter.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + duration + 0.01);
}

// 6. Empty / Invalid Input Nudge: gentler triangle descending validation error
export function playValidationError({ startFreq = 300, endFreq = 205, duration = 0.15, volume = 0.13 } = {}) {
    if (!isSoundEnabled()) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = 'triangle';
    osc.frequency.setValueAtTime(startFreq, now);
    osc.frequency.exponentialRampToValueAtTime(endFreq, now + duration);

    gain.gain.setValueAtTime(volume, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + duration + 0.01);
}

// 7. Pending Queue Notification: bell-like FM synthesis chime
export function playNotify({ frequency = 880, modRatio = 1.4, modDepth = 1100, duration = 0.42, volume = 0.16 } = {}) {
    if (!isSoundEnabled()) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    const now = ctx.currentTime;
    const modulator = ctx.createOscillator();
    const modGain = ctx.createGain();
    modulator.frequency.value = frequency * modRatio;
    modGain.gain.setValueAtTime(modDepth, now);
    modGain.gain.exponentialRampToValueAtTime(0.001, now + duration * 0.8);

    const carrier = ctx.createOscillator();
    const carrierGain = ctx.createGain();
    carrier.frequency.value = frequency;
    carrierGain.gain.setValueAtTime(volume, now);
    carrierGain.gain.exponentialRampToValueAtTime(0.001, now + duration);

    modulator.connect(modGain);
    modGain.connect(carrier.frequency);
    carrier.connect(carrierGain);
    carrierGain.connect(ctx.destination);

    modulator.start(now);
    carrier.start(now);
    modulator.stop(now + duration + 0.01);
    carrier.stop(now + duration + 0.01);
}

function updateToggleUI(enabled) {
    const btn = document.getElementById('sound-toggle-btn');
    if (!btn) return;
    btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    btn.setAttribute('title', enabled ? 'Suara & notif aktif (klik untuk senyapkan)' : 'Suara senyap (klik untuk aktifkan)');
    btn.setAttribute('aria-label', enabled ? 'Matikan efek suara' : 'Aktifkan efek suara');
    const onIcon = btn.querySelector('[data-sound-on]');
    const offIcon = btn.querySelector('[data-sound-off]');
    if (onIcon) onIcon.classList.toggle('hidden', !enabled);
    if (offIcon) offIcon.classList.toggle('hidden', enabled);
    btn.classList.toggle('bg-[#F7F7F8]', enabled);
    btn.classList.toggle('bg-white', !enabled);
}

function showLiveNoticeBanner(title, body, href) {
    const existing = document.getElementById('monsi-live-toast');
    if (existing) existing.remove();

    const wrap = document.createElement('div');
    wrap.id = 'monsi-live-toast';
    wrap.setAttribute('role', 'status');
    wrap.className = 'fixed bottom-20 lg:bottom-6 right-4 lg:right-6 z-40 max-w-xs bg-[#18181B] text-white border border-[#2E2E32] rounded-lg p-4 shadow-lg text-xs';
    wrap.innerHTML =
        '<div class="flex items-start justify-between gap-3">' +
            '<div>' +
                '<div class="font-semibold text-[#6696F5]"></div>' +
                '<p class="text-[#F0F0F1] mt-1 leading-relaxed"></p>' +
            '</div>' +
            '<button type="button" aria-label="Tutup notifikasi" class="text-[#9999A0] hover:text-white text-base leading-none">&times;</button>' +
        '</div>' +
        (href ? '<a class="inline-block mt-2.5 px-3 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1C4EBD] text-white font-medium">Buka Antrean</a>' : '');

    wrap.querySelector('.font-bold').textContent = title;
    wrap.querySelector('p').textContent = body;
    if (href) wrap.querySelector('a').setAttribute('href', href);
    wrap.querySelector('button').addEventListener('click', () => wrap.remove());

    document.body.appendChild(wrap);
    setTimeout(() => { if (wrap.isConnected) wrap.remove(); }, 10000);
}

function initPendingPolling() {
    const pollUrl = document.body.dataset.pollUrl;
    if (!pollUrl) return;

    let lastCount = parseInt(document.body.dataset.pollInitial || '-1', 10);

    async function checkPending() {
        if (document.hidden) return;
        try {
            const res = await fetch(pollUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            const count = Number(data.pending_count ?? 0);

            if (lastCount >= 0 && count > lastCount) {
                playNotify();
                const title = 'Antrean Baru di MonSI';
                const body = data.summary || ('Ada ' + count + ' pengajuan menunggu persetujuan.');
                showLiveNoticeBanner(title, body, data.target_url || '');

                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification(title, { body, icon: '/images/monsi-logo.png?v=3' });
                }
            }
            lastCount = count;
        } catch (_) {
            // Silent ignore on transient network hiccups
        }
    }

    setInterval(checkPending, 60000);
}

export function initMonsiSound() {
    updateToggleUI(isSoundEnabled());

    const toggleBtn = document.getElementById('sound-toggle-btn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            const next = !isSoundEnabled();
            setSoundEnabled(next);
            playToggle(next);
            if (next && document.body.dataset.pollUrl && 'Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission().catch(() => {});
            }
        });
    }

    // Unlock singleton AudioContext on first user gesture
    const unlock = () => {
        if (isSoundEnabled()) getAudioContext();
    };
    window.addEventListener('pointerdown', unlock, { once: true, passive: true });
    window.addEventListener('keydown', unlock, { once: true, passive: true });

    // Trigger flash sounds on redirected responses
    const statusBanner = document.querySelector('main [role="status"]');
    if (statusBanner) {
        const text = (statusBanner.textContent || '').toLowerCase();
        if (text.includes('badge') || text.includes('semangat') || text.includes('tahap')) {
            playBadge();
        } else {
            playSuccess();
        }
    }

    const alertBanner = document.querySelector('main [role="alert"]');
    if (alertBanner) {
        playError();
    }

    // Play validation error sound + shake when submitting empty/invalid required inputs
    let lastInvalidAt = 0;
    document.addEventListener(
        'invalid',
        (e) => {
            const nowMs = Date.now();
            if (nowMs - lastInvalidAt > 250) {
                lastInvalidAt = nowMs;
                playValidationError();
            }
            const el = e.target;
            if (el && el.classList) {
                el.classList.remove('field-shake');
                void el.offsetWidth;
                el.classList.add('field-shake');
                el.addEventListener('animationend', () => el.classList.remove('field-shake'), { once: true });
            }
        },
        true,
    );

    // Delegated clicks & cheer badge chimes
    document.addEventListener('click', (e) => {
        const target = e.target.closest('button, a');
        if (!target) return;

        if (target.dataset.sound === 'cheer') {
            playBadge();
            return;
        }
        if (
            target.classList.contains('cal-day-btn') ||
            target.id === 'copy-server-btn' ||
            (target.getAttribute('onclick') || '').includes('showModal')
        ) {
            playClick();
        }
    });

    initPendingPolling();

    window.monsiSound = {
        playClick,
        playToggle,
        playSuccess,
        playBadge,
        playError,
        playValidationError,
        playNotify,
    };
}

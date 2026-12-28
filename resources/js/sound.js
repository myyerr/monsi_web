const STORAGE_KEY = 'monsi_sound_enabled';
let audioCtx = null;

function getCtx() {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return null;
    if (!audioCtx) {
        audioCtx = new AudioContextClass();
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

function playTone(freqStart, freqEnd, durationSec, gainPeak, type = 'sine', delaySec = 0) {
    if (!isSoundEnabled()) return;
    const ctx = getCtx();
    if (!ctx) return;

    const now = ctx.currentTime + delaySec;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = type;
    osc.frequency.setValueAtTime(freqStart, now);
    if (freqEnd !== freqStart) {
        osc.frequency.exponentialRampToValueAtTime(Math.max(40, freqEnd), now + durationSec);
    }

    gain.gain.setValueAtTime(0.0001, now);
    gain.gain.linearRampToValueAtTime(gainPeak, now + 0.012);
    gain.gain.exponentialRampToValueAtTime(0.0001, now + durationSec);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start(now);
    osc.stop(now + durationSec + 0.02);
}

// 1. Badge / Cheer ascending chime
export function playBadge() {
    playTone(659.25, 659.25, 0.11, 0.08, 'triangle', 0);
    playTone(880, 880, 0.18, 0.09, 'sine', 0.08);
}

// 2. Success save / approval chime
export function playSuccess() {
    playTone(523.25, 523.25, 0.09, 0.07, 'sine', 0);
    playTone(783.99, 783.99, 0.14, 0.08, 'sine', 0.065);
}

// 3. Soft muted error thud
export function playError() {
    playTone(190, 145, 0.09, 0.08, 'sine', 0);
    playTone(150, 115, 0.12, 0.07, 'sine', 0.08);
}

// 4. Crisp micro-click (calendar date, copy button, modal open)
export function playClick() {
    playTone(740, 320, 0.038, 0.045, 'triangle', 0);
}

// 5. Gentle notification ding (new pending registration / leave)
export function playNotify() {
    playTone(783.99, 783.99, 0.12, 0.08, 'sine', 0);
    playTone(1046.5, 1046.5, 0.22, 0.085, 'sine', 0.11);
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
    btn.classList.toggle('bg-[#DCE8AD]', enabled);
    btn.classList.toggle('bg-[#ECEEF0]', !enabled);
}

function showLiveNoticeBanner(title, body, href) {
    const existing = document.getElementById('monsi-live-toast');
    if (existing) existing.remove();

    const wrap = document.createElement('div');
    wrap.id = 'monsi-live-toast';
    wrap.setAttribute('role', 'status');
    wrap.className = 'fixed bottom-20 lg:bottom-6 right-4 lg:right-6 z-40 max-w-xs bg-[#2A2B22] text-white border-[1.5px] border-[#D4ED57] rounded-2xl p-4 shadow-xl text-xs';
    wrap.innerHTML =
        '<div class="flex items-start justify-between gap-3">' +
            '<div>' +
                '<div class="font-bold text-[#D4ED57]"></div>' +
                '<p class="text-[#E5E7EB] mt-1 leading-relaxed"></p>' +
            '</div>' +
            '<button type="button" aria-label="Tutup notifikasi" class="text-[#D1D5DB] hover:text-white text-base leading-none">&times;</button>' +
        '</div>' +
        (href ? '<a class="inline-block mt-2.5 px-3 py-1.5 rounded-lg bg-[#D4ED57] text-[#111827] font-bold">Buka Antrean</a>' : '');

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
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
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
                    new Notification(title, { body, icon: '/images/monsi-logo.png' });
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
            if (next) {
                playClick();
                if (document.body.dataset.pollUrl && 'Notification' in window && Notification.permission === 'default') {
                    Notification.requestPermission().catch(() => {});
                }
            }
        });
    }

    // Unlock audio context smoothly on first user interaction
    const unlock = () => {
        if (isSoundEnabled()) getCtx();
    };
    window.addEventListener('pointerdown', unlock, { once: true, passive: true });
    window.addEventListener('keydown', unlock, { once: true, passive: true });

    // Trigger flash sounds on redirected responses (if audio allowed)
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

    // Delegated micro-clicks & cheer pops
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

    // Expose globally for inline handlers if needed
    window.monsiSound = { playBadge, playSuccess, playError, playClick, playNotify };
}

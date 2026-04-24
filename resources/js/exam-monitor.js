/**
 * exam-monitor.js — Anti-cheat detector untuk ujian online
 *
 * Pelanggaran yang dideteksi (versi diperbarui):
 *   1. tab_switch       — pindah tab/minimize browser
 *   2. window_blur      — keluar jendela > 30 detik
 *   3. copy_text        — menyalin teks soal
 *   4. screenshot       — tombol PrintScreen
 *   5. shortcut_blocked — keyboard shortcut DevTools (F12, Ctrl+Shift+I/J/C, Ctrl+U)
 *
 * DIHAPUS (false positive / ganggu UX):
 *   - resize_suspicious  (split screen / taskbar / rotasi layar bukan berarti curang)
 *   - devtools debugger  (menyebabkan lag/freeze saat ujian)
 *   - Ctrl+S dari blocked shortcuts
 *
 * URL endpoint dibaca dari window.EXAM_MONITOR_CONFIG yang di-set di Blade,
 * bukan document.currentScript (tidak berfungsi pada module script).
 */

(function () {
    'use strict';

    // ── Konfigurasi (dari window yang di-set Blade) ─────────────────────
    const cfg         = window.EXAM_MONITOR_CONFIG ?? {};
    const REPORT_URL  = cfg.reportUrl  ?? '/exam/violation';
    const HEARTBEAT_URL = cfg.heartbeatUrl ?? '/exam/heartbeat';
    const BLOCKED_URL = cfg.blockedUrl ?? '/exam/blocked';

    function getCsrf() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    }

    // Debounce per tipe — cegah spam (ms)
    const DEBOUNCE_MS  = 3000;
    const lastReported = {};

    let blurTimer     = null;
    let blurStartTime = null;
    const BLUR_TIMEOUT = 30000; // 30 detik (lebih toleran dari sebelumnya)

    // ── Fungsi redirect ke halaman blokir (langsung, tanpa toast) ───────
    function redirectToBlocked() {
        // Hapus semua toast yang mungkin ada
        document.getElementById('exam-warning-toast')?.remove();
        // Tampilkan overlay hitam agar tidak ada delay
        showBlockedOverlay();
        // Redirect setelah overlay tampil (50ms)
        setTimeout(() => { window.location.href = BLOCKED_URL; }, 50);
    }

    function showBlockedOverlay() {
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position:fixed;inset:0;z-index:999999;
            background:#0f172a;display:flex;flex-direction:column;
            align-items:center;justify-content:center;gap:16px;
        `;
        overlay.innerHTML = `
            <div style="width:56px;height:56px;border-radius:50%;background:#ef4444;
                        display:flex;align-items:center;justify-content:center;">
                <svg width="28" height="28" fill="none" stroke="#fff" stroke-width="2"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>
            <p style="color:#fff;font-family:sans-serif;font-size:18px;font-weight:700;">
                Akses Anda Diblokir
            </p>
            <p style="color:#94a3b8;font-family:sans-serif;font-size:14px;text-align:center;max-width:300px;">
                Anda melebihi batas pelanggaran.<br>Hubungi pengawas untuk membuka kembali.
            </p>
        `;
        document.body.appendChild(overlay);
    }

    // ── Toast notifikasi pelanggaran ────────────────────────────────────
    function showWarning(message, currentScore, maxScore, label) {
        // Hapus toast sebelumnya jika masih ada
        document.getElementById('exam-warning-toast')?.remove();

        // Inject CSS animasi sekali saja
        if (!document.getElementById('exam-toast-style')) {
            const style = document.createElement('style');
            style.id = 'exam-toast-style';
            style.textContent = `
                @keyframes examToastIn {
                    from { transform:translateX(120%); opacity:0; }
                    to   { transform:translateX(0);    opacity:1; }
                }
                @keyframes examToastOut {
                    from { transform:translateX(0);    opacity:1; }
                    to   { transform:translateX(120%); opacity:0; }
                }
                #exam-warning-toast { animation: examToastIn 0.35s cubic-bezier(.34,1.56,.64,1); }
                #exam-warning-toast.hiding { animation: examToastOut 0.3s ease forwards; }
            `;
            document.head.appendChild(style);
        }

        const pct   = maxScore > 0 ? Math.min(100, Math.round((currentScore / maxScore) * 100)) : 0;
        const color = pct >= 80 ? '#ef4444' : pct >= 50 ? '#f97316' : '#eab308';
        const remaining = maxScore - currentScore;

        const toast = document.createElement('div');
        toast.id = 'exam-warning-toast';
        toast.style.cssText = `
            position:fixed;top:72px;right:20px;z-index:99999;
            background:#1e293b;color:#f8fafc;padding:16px 20px;
            border-radius:12px;border-left:4px solid ${color};
            box-shadow:0 8px 32px rgba(0,0,0,0.5);
            font-family:'Inter',sans-serif;font-size:13px;max-width:340px;min-width:280px;
            line-height:1.5;
        `;

        toast.innerHTML = `
            <div style="display:flex;align-items:flex-start;gap:12px;">
                <div style="width:32px;height:32px;border-radius:50%;background:${color}22;
                            display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px;">
                    <svg width="16" height="16" fill="none" stroke="${color}" stroke-width="2"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:13px;color:${color};margin-bottom:4px;">
                        ⚠ Peringatan Pelanggaran
                    </div>
                    <div style="font-size:13px;color:#e2e8f0;margin-bottom:8px;">${message}</div>
                    <div style="font-size:11px;color:#94a3b8;margin-bottom:6px;">
                        Skor pelanggaran: <strong style="color:${color}">${currentScore}</strong> / ${maxScore}
                        ${remaining <= 2 ? `<span style="color:#ef4444;font-weight:700"> — Hati-hati! Sisa ${remaining} poin</span>` : ''}
                    </div>
                    <div style="background:#334155;border-radius:4px;height:5px;overflow:hidden;">
                        <div style="width:${pct}%;height:100%;background:${color};transition:width 0.4s ease;border-radius:4px;"></div>
                    </div>
                </div>
                <button onclick="this.closest('#exam-warning-toast').remove()"
                        style="background:none;border:none;color:#64748b;cursor:pointer;
                               padding:0;flex-shrink:0;font-size:16px;line-height:1;">✕</button>
            </div>
        `;

        document.body.appendChild(toast);

        // Auto-hide setelah 7 detik (lebih lama agar peserta sempat membaca)
        const hideTimeout = setTimeout(() => {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }, 7000);

        // Batalkan auto-hide jika diklik close
        toast.querySelector('button').addEventListener('click', () => clearTimeout(hideTimeout));
    }

    // ── Fungsi kirim laporan pelanggaran (AJAX) ─────────────────────────
    function report(type, metadata = {}) {
        const now = Date.now();

        // Debounce per tipe agar tidak spam
        if (lastReported[type] && now - lastReported[type] < DEBOUNCE_MS) return;
        lastReported[type] = now;

        fetch(REPORT_URL, {
            method  : 'POST',
            headers : {
                'Content-Type'     : 'application/json',
                'X-CSRF-TOKEN'     : getCsrf(),
                'X-Requested-With' : 'XMLHttpRequest',
                'Accept'           : 'application/json',
            },
            body     : JSON.stringify({ type, metadata }),
            keepalive: true,
        })
        .then(res => {
            // Jika response bukan JSON atau error server — abaikan dengan silent
            if (!res.ok) return null;
            return res.json();
        })
        .then(data => {
            if (!data) return;

            // Diblokir → langsung redirect TANPA toast
            if (data.is_blocked) {
                redirectToBlocked();
                return;
            }

            // Tampilkan toast peringatan
            if (data.message) {
                showWarning(
                    data.message,
                    data.violation_score ?? 0,
                    data.max_score ?? 10,
                    type,
                );
            }
        })
        .catch(() => {
            // Silent — jangan tampilkan pesan error koneksi kepada peserta
        });
    }

    // ══════════════════════════════════════════════════════════════════════
    // DETEKTOR PELANGGARAN
    // ══════════════════════════════════════════════════════════════════════

    // ── 1. Pindah Tab ────────────────────────────────────────────────────
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            report('tab_switch', { timestamp: new Date().toISOString() });
        }
    });

    // ── 2. Keluar Jendela > 30 detik ─────────────────────────────────────
    window.addEventListener('blur', () => {
        blurStartTime = Date.now();
        blurTimer = setTimeout(() => {
            const duration = Math.round((Date.now() - blurStartTime) / 1000);
            report('window_blur', { duration_seconds: duration });
        }, BLUR_TIMEOUT);
    });

    window.addEventListener('focus', () => {
        if (blurTimer) { clearTimeout(blurTimer); blurTimer = null; }
        blurStartTime = null;
    });

    // ── 3. Menyalin teks ─────────────────────────────────────────────────
    document.addEventListener('copy', (e) => {
        e.preventDefault();
        const selected = window.getSelection()?.toString()?.trim();
        if (selected && selected.length > 2) {
            report('copy_text', { text_length: selected.length });
        }
    });

    document.addEventListener('cut', (e) => { e.preventDefault(); });

    // ── 4. PrintScreen ───────────────────────────────────────────────────
    document.addEventListener('keydown', (e) => {
        if (e.key === 'PrintScreen' || e.code === 'PrintScreen') {
            e.preventDefault();
            report('screenshot', { key: e.key });
        }
    });

    // ── 5. Keyboard Shortcut DevTools ───────────────────────────────────
    // DIHAPUS: Ctrl+S (save halaman — tidak berindikasi curang)
    const BLOCKED_SHORTCUTS = [
        { ctrl: true,  shift: false, key: 'u'   },  // Ctrl+U  (view source)
        { ctrl: true,  shift: true,  key: 'i'   },  // Ctrl+Shift+I (DevTools)
        { ctrl: true,  shift: true,  key: 'j'   },  // Ctrl+Shift+J (Console)
        { ctrl: true,  shift: true,  key: 'c'   },  // Ctrl+Shift+C (Inspect Element)
        { ctrl: false, shift: false, code: 'F12'},  // F12
    ];

    document.addEventListener('keydown', (e) => {
        for (const sc of BLOCKED_SHORTCUTS) {
            const ctrlOk  = sc.ctrl  !== undefined ? (sc.ctrl  === (e.ctrlKey || e.metaKey)) : true;
            const shiftOk = sc.shift !== undefined ? (sc.shift === e.shiftKey)               : true;
            const keyOk   = sc.key   ? e.key.toLowerCase()  === sc.key.toLowerCase() : true;
            const codeOk  = sc.code  ? e.code               === sc.code              : true;

            if (ctrlOk && shiftOk && keyOk && codeOk) {
                e.preventDefault();
                e.stopPropagation();
                report('shortcut_blocked', {
                    combo: `${e.ctrlKey ? 'Ctrl+' : ''}${e.shiftKey ? 'Shift+' : ''}${e.key}`,
                });
                break;
            }
        }
    }, true);

    // Blokir klik kanan
    document.addEventListener('contextmenu', (e) => { e.preventDefault(); });

    // ── Disable text selection via CSS ───────────────────────────────────
    const noSelectStyle = document.createElement('style');
    noSelectStyle.textContent = `
        body { -webkit-user-select:none!important; user-select:none!important; }
        textarea, input[type="text"], input[type="email"] {
            -webkit-user-select:text!important; user-select:text!important;
        }
    `;
    document.head.appendChild(noSelectStyle);

    // ══════════════════════════════════════════════════════════════════════
    // HEARTBEAT — cek status setiap 10 detik
    // ══════════════════════════════════════════════════════════════════════
    function heartbeat() {
        fetch(HEARTBEAT_URL, {
            method : 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (!data) return;

            // Waktu habis → redirect result
            if (data.status === 'submitted' && data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            // Diblokir → langsung ke halaman blokir TANPA toast error
            if (data.is_blocked) {
                redirectToBlocked();
                return;
            }

            // Update tampilan timer
            const timerEl = document.getElementById('exam-timer');
            if (timerEl && data.remaining_seconds !== undefined) {
                updateTimer(timerEl, data.remaining_seconds);
            }
        })
        .catch(() => { /* silent — jangan tampilkan error koneksi */ });
    }

    function updateTimer(el, seconds) {
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;
        const pad = n => String(n).padStart(2, '0');
        el.textContent = h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;

        if (seconds <= 300)      { el.style.color = '#ef4444'; el.style.fontWeight = 'bold'; }
        else if (seconds <= 600) { el.style.color = '#f97316'; }
    }

    setInterval(heartbeat, 10000);

    // ── Cleanup saat halaman ditutup ─────────────────────────────────────
    window.addEventListener('beforeunload', () => {
        clearTimeout(blurTimer);
    });

})();
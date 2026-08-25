@extends('adminlte::page')

@section('title', 'QR Code Attendance')

@php
    $types = $setting->machine_types ?: ['camera'];
    $hasCamera = in_array('camera', $types);
    $hasGun = in_array('gun', $types);
    // If somehow neither is configured, fall back to camera so the screen is usable.
    if (!$hasCamera && !$hasGun) { $hasCamera = true; }
    $both = $hasCamera && $hasGun;
@endphp

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-qrcode mr-2"></i> QR Code Attendance</h3>
        <small class="text-muted">{{ __('Scan an ID card to mark the IN and OUT time for students and staff') }}</small>
    </div>
    @if ($both)
        <div class="qr-mode-switch" id="qr-mode-toggle">
            <button type="button" class="tpl-pill active" data-mode="camera">
                <i class="fas fa-camera mr-1"></i> {{ __('Camera-based device') }}
            </button>
            <button type="button" class="tpl-pill" data-mode="gun">
                <i class="fas fa-barcode mr-1"></i> {{ __('Sensor-based device') }}
            </button>
        </div>
    @endif
</div>
@stop

@section('content')
    <audio id="qrSuccessAudio" src="{{ asset('vendor/qr-attendance/success.mp3') }}" preload="auto"></audio>

    <div class="row">
        {{-- LEFT: capture --}}
        <div class="col-lg-6 mb-3">
            <div class="tpl-card no-hover h-100">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-expand"></i> {{ __('Scan Your ID Card QR Code / Barcode') }}</h5>
                    <span class="tpl-chip {{ $setting->auto_attendance ? 'is-green' : 'is-muted' }}">
                        {{ $setting->auto_attendance ? __('Auto submit on') : __('Manual submit') }}
                    </span>
                </div>
                <div class="tpl-card-body">

                    @if ($hasCamera)
                        <div id="qr-pane-camera">
                            <div class="qr-stage-wrap" id="qr-stage-wrap">
                                <div class="qr-stage" id="qr-stage">
                                    <div id="reader" style="width:100%;"></div>
                                </div>
                                <span class="qr-paused-badge"><i class="fas fa-pause mr-1"></i>{{ __('Paused') }}</span>
                            </div>
                            <p class="qr-hint mt-2 mb-0">
                                <i class="fas fa-info-circle"></i>
                                {{ __('Allow camera access. The camera works only over a secure (HTTPS) connection.') }}
                            </p>
                        </div>
                    @endif

                    @if ($hasGun)
                        <div id="qr-pane-gun" class="{{ $both ? 'd-none' : '' }}">
                            <label for="barcode_input">{{ __('Scan into the box below (the scanner types automatically)') }}</label>
                            <div class="qr-gun-wrap">
                                <i class="fas fa-barcode qr-gun-ico"></i>
                                <input type="text" id="barcode_input" class="form-control form-control-lg qr-gun-input"
                                       placeholder="{{ __('Waiting for scan...') }}" autocomplete="off">
                            </div>
                            <p class="qr-hint mt-2 mb-0">
                                <i class="fas fa-info-circle"></i>
                                {{ __('Keep this box focused. The scanner sends the code followed by Enter.') }}
                            </p>
                        </div>
                    @endif

                </div>
            </div>
        </div>

        {{-- RIGHT: profile / result --}}
        <div class="col-lg-6 mb-3">
            <div class="tpl-card no-hover h-100 qr-result-card" id="profile_card" style="min-height: 430px;">
                {{-- Kiosk banner: the outcome an operator standing back from the screen
                     reads at a glance. Populated by the scanner script. --}}
                <div class="qr-banner" id="qr_banner" hidden>
                    <i class="qr-banner-ico fas"></i>
                    <div class="qr-banner-text">
                        <strong class="qr-banner-title"></strong>
                        <span class="qr-banner-sub"></span>
                    </div>
                </div>
                <div class="tpl-card-body" id="profile_data">
                    <div class="tpl-empty">
                        <img src="{{ asset('vendor/qr-attendance/attendance_card.png') }}" alt="ID Card" class="qr-empty-art">
                        <div class="tpl-empty-title mt-3">{{ __('Scan an ID card to begin.') }}</div>
                        <div class="tpl-empty-sub">{{ __('The card holder’s details appear here once a code is read.') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Session tally — resets on reload; tells whoever is running the gate that
         scans are actually landing without them opening the report. --}}
    <div class="qr-tally" id="qr_tally">
        <span class="qr-tally-item"><b data-tally="in">0</b> {{ __('marked IN') }}</span>
        <span class="qr-tally-item"><b data-tally="out">0</b> {{ __('marked OUT') }}</span>
        <span class="qr-tally-item"><b data-tally="repeat">0</b> {{ __('already done') }}</span>
        <span class="qr-tally-item"><b data-tally="bad">0</b> {{ __('not recognised') }}</span>
        <button type="button" class="btn btn-sm tpl-btn-ghost ml-auto" id="qr_tally_reset">
            <i class="fas fa-undo mr-1"></i> {{ __('Reset count') }}
        </button>
    </div>
@stop

@section('css')
<style>
    /* Mode switch sits in the page head, so keep the pills on one row. */
    .qr-mode-switch { display: flex; flex-wrap: wrap; gap: 8px; }

    /* Camera viewport: dark rounded stage so the video fills a deliberate frame. */
    .qr-stage {
        background: #0b1220;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        overflow: hidden;
        min-height: 260px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .qr-stage #reader { border: 0 !important; }
    .qr-stage video { display: block; width: 100%; }

    .qr-hint { font-size: 12px; color: var(--tpl-text-3); }
    .qr-hint i { color: var(--tpl-text-muted); margin-right: 4px; }

    /* Scanner-gun input: oversized target with a leading icon. */
    .qr-gun-wrap { position: relative; }
    .qr-gun-ico {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--tpl-text-muted);
        pointer-events: none;
    }
    .qr-gun-input {
        padding-left: 40px;
        border-radius: var(--tpl-radius-sm);
        border-color: var(--tpl-border-strong);
        letter-spacing: .04em;
    }
    .qr-gun-input:focus { border-color: var(--tpl-primary); box-shadow: 0 0 0 3px var(--tpl-primary-focus); }

    .qr-empty-art { max-width: 200px; opacity: .5; }

    /* ── Scanned profile panel (markup comes from qr/_profile.blade.php) ── */
    .qr-profile { padding: 8px 4px; }
    .qr-avatar {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid var(--tpl-divider);
        display: block;
        margin: 12px auto 14px;
    }
    .qr-name { font-weight: 700; color: var(--tpl-text); font-size: 1.25rem; }
    .qr-code-line { font-size: 13px; font-weight: 600; color: var(--tpl-primary); letter-spacing: .03em; }
    .qr-meta { font-size: 13px; color: var(--tpl-text-3); }

    .qr-state {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        text-align: left;
        padding: 12px 14px;
        border-radius: var(--tpl-radius-sm);
        font-size: 13px;
        margin-bottom: 14px;
    }
    .qr-state i { margin-top: 2px; }
    .qr-state.is-done { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .qr-state.is-pending { background: var(--tpl-amber-soft); color: var(--tpl-amber); }
    .qr-times { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 4px; opacity: .9; }

    .qr-status-picker {
        text-align: left;
        max-width: 320px;
        margin: 0 auto 14px;
        padding: 12px 14px;
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
    }
    .qr-status-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--tpl-text-2);
        margin-bottom: 6px;
    }
    .qr-status-opts .custom-control-label { font-size: 13px; }

    .qr-submitting { font-size: 13px; color: var(--tpl-text-3); }

    .qr-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
    .qr-paused-note { font-size: 12px; color: var(--tpl-text-3); }
    .qr-paused-note i { color: var(--tpl-text-muted); margin-right: 4px; }

    /* Outcome flash: the result card borrows the colour of what just happened so
       an operator standing back from the screen reads the result without toasts. */
    .qr-result-card { transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease; }
    .qr-result-card.is-in     { border-color: var(--tpl-green); box-shadow: 0 0 0 3px var(--tpl-green-soft); }
    .qr-result-card.is-out    { border-color: var(--tpl-blue);  box-shadow: 0 0 0 3px var(--tpl-blue-soft); }
    .qr-result-card.is-repeat { border-color: var(--tpl-amber); box-shadow: 0 0 0 3px var(--tpl-amber-soft); }
    .qr-result-card.is-bad    { border-color: var(--tpl-red);   box-shadow: 0 0 0 3px var(--tpl-red-soft); }

    /* Kiosk outcome banner — sits above the profile, colour-matched to the result. */
    .qr-banner {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px;
        border-radius: var(--tpl-radius) var(--tpl-radius) 0 0;
        border-bottom: 1px solid var(--tpl-border);
    }
    .qr-banner-ico { font-size: 26px; }
    .qr-banner-text { display: flex; flex-direction: column; line-height: 1.3; }
    .qr-banner-title { font-size: 1.05rem; font-weight: 700; }
    .qr-banner-sub { font-size: 12px; opacity: .85; }
    .is-in     .qr-banner { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .is-out    .qr-banner { background: var(--tpl-blue-soft);  color: var(--tpl-blue); }
    .is-repeat .qr-banner { background: var(--tpl-amber-soft); color: var(--tpl-amber); }
    .is-bad    .qr-banner { background: var(--tpl-red-soft);   color: var(--tpl-red); }

    /* Session tally strip. */
    .qr-tally {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 18px;
        padding: 12px 18px;
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        font-size: 13px;
        color: var(--tpl-text-2);
    }
    .qr-tally-item b { font-size: 1.15rem; color: var(--tpl-text); margin-right: 4px; }

    /* Paused state on the camera stage — makes it obvious the reader is holding. */
    .qr-stage.is-paused { opacity: .45; }
    .qr-stage-wrap { position: relative; }
    .qr-paused-badge {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(11, 18, 32, .85);
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 999px;
        pointer-events: none;
        display: none;
    }
    .qr-stage-wrap.is-paused .qr-paused-badge { display: block; }
</style>
@stop

@section('js')
    <script src="{{ asset('vendor/qr-attendance/html5-qrcode.min.js') }}"></script>
    <script>
        window.qrCfg = {
            resolveUrl: "{{ route('school.qr-attendance.resolve') }}",
            punchUrl:   "{{ route('school.qr-attendance.punch') }}",
            csrf:       "{{ csrf_token() }}",
            auto:       {{ $setting->auto_attendance ? 'true' : 'false' }},
            cooldownMs: {{ (int) ($setting->scan_cooldown_seconds ?? 3) * 1000 }},
            facing:     "{{ $setting->camera_facing ?? 'environment' }}",
            formats:    @json($setting->formats()),
            hasCamera:  {{ $hasCamera ? 'true' : 'false' }},
            hasGun:     {{ $hasGun ? 'true' : 'false' }},
        };

        (function () {
            const cfg = window.qrCfg;
            const audio = document.getElementById('qrSuccessAudio');
            const profile = document.getElementById('profile_data');
            const card = document.getElementById('profile_card');
            const stageWrap = document.getElementById('qr-stage-wrap');
            const stage = document.getElementById('qr-stage');
            const placeholder = profile.innerHTML;

            // A card left lying in front of the lens decodes ~15x/second. It may only
            // re-arm once the reader has gone this long without seeing that same code,
            // i.e. once the card has physically left the frame. Without this the panel
            // loops: result → reset → same frame decodes → result → …
            const REARM_MS = 1200;

            // Reader lifecycle: IDLE accepts scans; every other state means the camera
            // is paused and decodes are ignored.
            const IDLE = 'idle', READING = 'reading', RESULT = 'result';
            let state = IDLE;
            let html5Qr = null;
            let resetTimer = null;

            // code → last time it was decoded at all (updated even for ignored frames)
            const lastSeen = new Map();
            // code → last time it was actually accepted for processing
            const lastAccept = new Map();

            function pruneSeen(now) {
                if (lastSeen.size < 200) return;
                for (const [code, at] of lastSeen) {
                    if (now - at > 60000) { lastSeen.delete(code); lastAccept.delete(code); }
                }
            }

            function setPaused(paused) {
                if (stageWrap) stageWrap.classList.toggle('is-paused', paused);
                if (stage) stage.classList.toggle('is-paused', paused);
            }

            // Pause/resume are guarded: html5-qrcode throws if the reader is not in the
            // matching state (e.g. gun mode, where no camera is running at all).
            function pauseReader() {
                setPaused(true);
                if (!html5Qr) return;
                try { html5Qr.pause(true); } catch (e) { /* not scanning */ }
            }

            function resumeReader() {
                setPaused(false);
                if (!html5Qr) return;
                try { html5Qr.resume(); } catch (e) { /* not paused */ }
            }

            /** Return to the idle placeholder and re-arm the reader. */
            function resetPanel(delay = 0) {
                clearTimeout(resetTimer);
                resetTimer = setTimeout(() => {
                    profile.innerHTML = placeholder;
                    flash(null);
                    banner.hidden = true;
                    state = IDLE;
                    resumeReader();
                }, delay);
            }

            // ── Outcome feedback ────────────────────────────────────────────
            const banner = document.getElementById('qr_banner');
            const bannerIco = banner.querySelector('.qr-banner-ico');
            const bannerTitle = banner.querySelector('.qr-banner-title');
            const bannerSub = banner.querySelector('.qr-banner-sub');
            const tally = { in: 0, out: 0, repeat: 0, bad: 0 };

            const BANNER = {
                'is-in':     { ico: 'fa-sign-in-alt',  title: '{{ __('Marked IN') }}' },
                'is-out':    { ico: 'fa-sign-out-alt', title: '{{ __('Marked OUT') }}' },
                'is-repeat': { ico: 'fa-info-circle',  title: '{{ __('Already done today') }}' },
                'is-bad':    { ico: 'fa-times-circle', title: '{{ __('Not accepted') }}' },
            };

            function flash(kind) {
                card.classList.remove('is-in', 'is-out', 'is-repeat', 'is-bad');
                if (kind) card.classList.add(kind);
            }

            function showBanner(kind, sub) {
                const def = BANNER[kind];
                if (!def) { banner.hidden = true; return; }
                bannerIco.className = 'qr-banner-ico fas ' + def.ico;
                bannerTitle.textContent = def.title;
                bannerSub.textContent = sub || '';
                banner.hidden = false;
            }

            function bumpTally(kind) {
                const key = kind.replace('is-', '');
                if (!(key in tally)) return;
                tally[key]++;
                const el = document.querySelector('[data-tally="' + key + '"]');
                if (el) el.textContent = tally[key];
            }

            /**
             * Distinct tones per outcome. Only the green "marked" chime uses the
             * recorded asset; warn/error are synthesised so no extra files ship.
             */
            let audioCtx = null;
            function beep(freq, ms, gain) {
                try {
                    audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
                    const osc = audioCtx.createOscillator();
                    const vol = audioCtx.createGain();
                    osc.type = 'square';
                    osc.frequency.value = freq;
                    vol.gain.value = gain;
                    osc.connect(vol).connect(audioCtx.destination);
                    osc.start();
                    osc.stop(audioCtx.currentTime + ms / 1000);
                } catch (e) { /* audio unavailable */ }
            }

            function chime(kind) {
                if (kind === 'is-in' || kind === 'is-out') {
                    audio.currentTime = 0;
                    audio.play().catch(() => {});
                } else if (kind === 'is-repeat') {
                    beep(520, 90, 0.08);
                    setTimeout(() => beep(420, 120, 0.08), 130);
                } else {
                    beep(180, 320, 0.10);
                }
            }

            function announce(kind, sub) {
                flash(kind);
                showBanner(kind, sub);
                bumpTally(kind);
                chime(kind);
            }

            function ajax(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(data),
                }).then(r => {
                    // Throttle (429) and expired-session (419) responses are not JSON;
                    // r.json() would throw and surface as a bare "Network error".
                    if (r.status === 429) {
                        return { status: 0, msg: '{{ __('Too many scans — please slow down for a moment.') }}' };
                    }
                    if (r.status === 419 || r.status === 401) {
                        return { status: 0, msg: '{{ __('Your session expired. Please reload the page.') }}' };
                    }
                    return r.json();
                });
            }

            function handleScan(code) {
                code = (code || '').trim();
                if (!code) return;

                const now = Date.now();
                const seenAt = lastSeen.get(code) || 0;
                // Record the sighting first — a stationary card keeps refreshing this,
                // which is exactly what keeps it from re-arming below.
                lastSeen.set(code, now);
                pruneSeen(now);

                if (state !== IDLE) return;
                if (now - seenAt < REARM_MS) return;                            // never left the frame
                if (now - (lastAccept.get(code) || 0) < cfg.cooldownMs) return; // per-card cooldown

                state = READING;
                lastAccept.set(code, now);
                pauseReader();

                profile.innerHTML = '<div class="tpl-empty"><i class="fas fa-spinner fa-pulse fa-2x text-muted"></i>' +
                    '<div class="tpl-empty-sub mt-3">{{ __('Reading card…') }}</div></div>';

                ajax(cfg.resolveUrl, { code })
                    .then(res => {
                        if (res.status !== 1) {
                            announce('is-bad');
                            toastr.error(res.msg || 'Invalid code');
                            state = RESULT;
                            resetPanel(2500);
                            return;
                        }

                        profile.innerHTML = res.profile_html;

                        // Already done for the day: nothing is written, so this must not
                        // sound or look like a successful punch.
                        if (res.already_complete) {
                            announce('is-repeat');
                            toastr.info('{{ __('Attendance already complete for today.') }}');
                            state = RESULT;
                            resetPanel(4000);
                            return;
                        }

                        // Auto mode: the server already marked in this same request,
                        // so there is no second round-trip and no window for another
                        // scan to interleave. Manual mode holds the reader paused so
                        // the operator's status choice cannot be wiped.
                        if (res.punched) {
                            applyPunchResult(res.punched);
                            return;
                        }

                        state = RESULT;

                        // Auto mode without a `punched` block means the operator may
                        // read but not mark — say so instead of hanging on "Submitting…".
                        if (cfg.auto && profile.querySelector('.qr-auto-submit')) {
                            announce('is-bad');
                            toastr.error('{{ __('You do not have permission to mark attendance.') }}');
                            resetPanel(2500);
                        }
                    })
                    .catch(() => {
                        announce('is-bad');
                        toastr.error('Network error');
                        state = RESULT;
                        resetPanel(2500);
                    });
            }

            /** Render the outcome of a punch, whichever request carried it. */
            function applyPunchResult(res) {
                if (res.status === 1) {
                    announce(res.action === 'out' ? 'is-out' : 'is-in', res.time || '');
                    toastr.success(res.msg);
                } else if (res.status === 2) {
                    announce('is-repeat');
                    toastr.info(res.msg);
                } else {
                    announce('is-bad');
                    toastr.error(res.msg || 'Failed');
                }
                state = RESULT;
                resetPanel(2500);
            }

            function submitPunch(type, id, status) {
                state = READING;
                ajax(cfg.punchUrl, { type, id, status })
                    .then(applyPunchResult)
                    .catch(() => {
                        announce('is-bad');
                        toastr.error('Network error');
                        state = RESULT;
                        resetPanel(2500);
                    });
            }

            // Manual submit / cancel (event delegation).
            profile.addEventListener('click', function (e) {
                if (e.target.closest('.qr-cancel')) {
                    clearTimeout(resetTimer);
                    resetPanel(0);
                    return;
                }

                const btn = e.target.closest('.qr-submit');
                if (!btn || state !== RESULT) return;
                const status = (profile.querySelector('input[name="qr_status"]:checked') || {}).value || null;
                profile.querySelectorAll('.qr-submit').forEach(b => b.disabled = true);
                submitPunch(btn.dataset.type, btn.dataset.id, status);
            });

            const tallyReset = document.getElementById('qr_tally_reset');
            if (tallyReset) {
                tallyReset.addEventListener('click', function () {
                    Object.keys(tally).forEach(k => {
                        tally[k] = 0;
                        const el = document.querySelector('[data-tally="' + k + '"]');
                        if (el) el.textContent = '0';
                    });
                });
            }

            // ── Camera capture ──────────────────────────────────────────────
            function startCamera() {
                if (!cfg.hasCamera || html5Qr) return;
                const formatMap = {
                    QR_CODE: Html5QrcodeSupportedFormats.QR_CODE,
                    CODE_128: Html5QrcodeSupportedFormats.CODE_128,
                };
                const formats = (cfg.formats || []).map(f => formatMap[f]).filter(v => v !== undefined);
                html5Qr = new Html5Qrcode("reader", { formatsToSupport: formats.length ? formats : undefined });
                setPaused(false);
                html5Qr.start(
                    { facingMode: cfg.facing },
                    { fps: 15, qrbox: { width: 300, height: 220 } },
                    (decodedText) => handleScan(decodedText),
                    () => {}
                ).catch(err => {
                    document.getElementById('reader').innerHTML =
                        '<div class="alert alert-danger mb-0">{{ __('Camera not available. Check permissions / HTTPS.') }}</div>';
                    console.error(err);
                });
            }

            function stopCamera() {
                setPaused(false);
                if (html5Qr) {
                    // stop() rejects if the reader is paused, so lift the pause first.
                    try { html5Qr.resume(); } catch (e) { /* not paused */ }
                    html5Qr.stop().then(() => { html5Qr.clear(); html5Qr = null; }).catch(() => { html5Qr = null; });
                }
            }

            // ── Gun capture ─────────────────────────────────────────────────
            const gunInput = document.getElementById('barcode_input');
            if (gunInput) {
                gunInput.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const v = this.value;
                        this.value = '';
                        handleScan(v);
                    }
                });
                // Keep focus on the gun input when its pane is active.
                setInterval(() => {
                    const pane = document.getElementById('qr-pane-gun');
                    if (pane && !pane.classList.contains('d-none') && document.activeElement !== gunInput) {
                        // Don't steal focus from radios/buttons in the profile panel.
                        if (!profile.contains(document.activeElement)) gunInput.focus();
                    }
                }, 800);
            }

            // ── Mode toggle (both devices enabled) ──────────────────────────
            const toggle = document.getElementById('qr-mode-toggle');
            if (toggle) {
                toggle.addEventListener('click', function (e) {
                    const btn = e.target.closest('button[data-mode]');
                    if (!btn) return;
                    const mode = btn.dataset.mode;
                    toggle.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === btn));
                    const camPane = document.getElementById('qr-pane-camera');
                    const gunPane = document.getElementById('qr-pane-gun');
                    if (mode === 'camera') {
                        gunPane && gunPane.classList.add('d-none');
                        camPane && camPane.classList.remove('d-none');
                        startCamera();
                    } else {
                        camPane && camPane.classList.add('d-none');
                        stopCamera();
                        gunPane && gunPane.classList.remove('d-none');
                        gunInput && gunInput.focus();
                    }
                });
            }

            // Initial capture: camera takes priority if enabled.
            if (cfg.hasCamera) {
                startCamera();
            } else if (gunInput) {
                gunInput.focus();
            }
        })();
    </script>
@stop

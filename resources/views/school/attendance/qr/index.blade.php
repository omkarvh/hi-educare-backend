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
                            <div class="qr-stage">
                                <div id="reader" style="width:100%;"></div>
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
            <div class="tpl-card no-hover h-100" style="min-height: 430px;">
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
            const placeholder = profile.innerHTML;

            let busy = false;
            let lastCode = null;
            let lastTime = 0;
            let html5Qr = null;

            function resetPanel(delay = 0) {
                setTimeout(() => {
                    profile.innerHTML = placeholder;
                    busy = false;
                    lastCode = null;
                }, delay);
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
                }).then(r => r.json());
            }

            function handleScan(code) {
                code = (code || '').trim();
                if (!code) return;

                const now = Date.now();
                // Debounce identical scans within the cooldown window.
                if (busy || (code === lastCode && (now - lastTime) < cfg.cooldownMs)) return;

                busy = true;
                lastCode = code;
                lastTime = now;

                profile.innerHTML = '<div class="tpl-empty"><i class="fas fa-spinner fa-pulse fa-2x text-muted"></i>' +
                    '<div class="tpl-empty-sub mt-3">{{ __('Reading card…') }}</div></div>';

                ajax(cfg.resolveUrl, { code })
                    .then(res => {
                        if (res.status !== 1) {
                            toastr.error(res.msg || 'Invalid code');
                            resetPanel(2500);
                            return;
                        }
                        audio.play().catch(() => {});
                        profile.innerHTML = res.profile_html;

                        if (res.already_complete) {
                            resetPanel(4000);
                            return;
                        }

                        // Auto mode: submit immediately.
                        const auto = profile.querySelector('.qr-auto-submit');
                        if (cfg.auto && auto) {
                            submitPunch(auto.dataset.type, auto.dataset.id, null);
                        } else {
                            busy = false; // allow manual interaction (button click)
                        }
                    })
                    .catch(() => { toastr.error('Network error'); resetPanel(2500); });
            }

            function submitPunch(type, id, status) {
                ajax(cfg.punchUrl, { type, id, status })
                    .then(res => {
                        if (res.status === 1) {
                            toastr.success(res.msg);
                        } else if (res.status === 2) {
                            toastr.info(res.msg);
                        } else {
                            toastr.error(res.msg || 'Failed');
                        }
                        resetPanel(2500);
                    })
                    .catch(() => { toastr.error('Network error'); resetPanel(2500); });
            }

            // Manual submit button (event delegation).
            profile.addEventListener('click', function (e) {
                const btn = e.target.closest('.qr-submit');
                if (!btn) return;
                const status = (profile.querySelector('input[name="qr_status"]:checked') || {}).value || null;
                btn.disabled = true;
                submitPunch(btn.dataset.type, btn.dataset.id, status);
            });

            // ── Camera capture ──────────────────────────────────────────────
            function startCamera() {
                if (!cfg.hasCamera || html5Qr) return;
                const formatMap = {
                    QR_CODE: Html5QrcodeSupportedFormats.QR_CODE,
                    CODE_128: Html5QrcodeSupportedFormats.CODE_128,
                };
                const formats = (cfg.formats || []).map(f => formatMap[f]).filter(v => v !== undefined);
                html5Qr = new Html5Qrcode("reader", { formatsToSupport: formats.length ? formats : undefined });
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
                if (html5Qr) {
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

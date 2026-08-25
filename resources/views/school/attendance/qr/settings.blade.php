@extends('adminlte::page')

@section('title', 'QR Attendance Settings')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-qrcode mr-2"></i> QR Code Attendance &mdash; Settings</h3>
        <small class="text-muted">Configure how the scan station reads ID cards and records attendance</small>
    </div>
    <a href="{{ route('school.qr-attendance.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-expand mr-1"></i> Open Scan Station
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-sliders-h"></i> Scan Station Configuration</h5>
            </div>
            <form method="POST" action="{{ route('school.qr-attendance.settings.update') }}">
                @csrf
                <div class="tpl-card-body p-0">

                    {{-- Auto attendance --}}
                    <div class="qs-row">
                        <div class="qs-label">
                            <span>Auto Attendance</span>
                            <small>Skips the confirm step at the station</small>
                        </div>
                        <div class="qs-field">
                            <div class="qs-switch-line">
                                <label class="tpl-switch">
                                    <input type="checkbox" id="auto_attendance" name="auto_attendance" value="1"
                                           {{ $setting->auto_attendance ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                                <label for="auto_attendance" class="qs-switch-text">Submit attendance automatically on a successful scan</label>
                            </div>
                        </div>
                    </div>

                    {{-- Scanner device type --}}
                    <div class="qs-row">
                        <div class="qs-label">
                            <span>Scanner Device Type <span class="text-danger">*</span></span>
                            <small>Pick one or both</small>
                        </div>
                        <div class="qs-field">
                            <div class="tpl-opts">
                                <label class="tpl-opt">
                                    <input type="checkbox" id="mt_gun" name="machine_types[]" value="gun"
                                           {{ in_array('gun', $setting->machine_types ?? []) ? 'checked' : '' }}>
                                    <span class="tpl-opt-box">
                                        <i class="fas fa-barcode"></i>
                                        <span class="tpl-opt-text">
                                            <strong>Sensor-based device</strong>
                                            <small>Barcode / QR scanner gun</small>
                                        </span>
                                        <i class="fas fa-check tpl-opt-tick"></i>
                                    </span>
                                </label>
                                <label class="tpl-opt">
                                    <input type="checkbox" id="mt_camera" name="machine_types[]" value="camera"
                                           {{ in_array('camera', $setting->machine_types ?? []) ? 'checked' : '' }}>
                                    <span class="tpl-opt-box">
                                        <i class="fas fa-camera"></i>
                                        <span class="tpl-opt-text">
                                            <strong>Camera-based device</strong>
                                            <small>Mobile phone or webcam</small>
                                        </span>
                                        <i class="fas fa-check tpl-opt-tick"></i>
                                    </span>
                                </label>
                            </div>
                            @error('machine_types')<span class="text-danger d-block mt-2 small">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    {{-- Camera facing --}}
                    <div class="qs-row">
                        <div class="qs-label">
                            <span>Select Camera <span class="text-danger">*</span></span>
                            <small>Used by camera devices only</small>
                        </div>
                        <div class="qs-field">
                            <div class="tpl-opts tpl-opts-2">
                                <label class="tpl-opt">
                                    <input type="radio" id="cam_env" name="camera_facing" value="environment"
                                           {{ $setting->camera_facing === 'environment' ? 'checked' : '' }}>
                                    <span class="tpl-opt-box">
                                        <i class="fas fa-mobile-alt"></i>
                                        <span class="tpl-opt-text"><strong>Primary (Back)</strong></span>
                                        <i class="fas fa-check tpl-opt-tick"></i>
                                    </span>
                                </label>
                                <label class="tpl-opt">
                                    <input type="radio" id="cam_user" name="camera_facing" value="user"
                                           {{ $setting->camera_facing === 'user' ? 'checked' : '' }}>
                                    <span class="tpl-opt-box">
                                        <i class="fas fa-user"></i>
                                        <span class="tpl-opt-text"><strong>Secondary (Front)</strong></span>
                                        <i class="fas fa-check tpl-opt-tick"></i>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Formats --}}
                    <div class="qs-row">
                        <div class="qs-label">
                            <span>Barcode Formats</span>
                            <small>What the scanner will try to read</small>
                        </div>
                        <div class="qs-field">
                            <div class="tpl-opts tpl-opts-2">
                                <label class="tpl-opt">
                                    <input type="checkbox" id="fmt_qr" name="allowed_formats[]" value="QR_CODE"
                                           {{ in_array('QR_CODE', $setting->formats()) ? 'checked' : '' }}>
                                    <span class="tpl-opt-box">
                                        <i class="fas fa-qrcode"></i>
                                        <span class="tpl-opt-text"><strong>QR Code</strong></span>
                                        <i class="fas fa-check tpl-opt-tick"></i>
                                    </span>
                                </label>
                                <label class="tpl-opt">
                                    <input type="checkbox" id="fmt_128" name="allowed_formats[]" value="CODE_128"
                                           {{ in_array('CODE_128', $setting->formats()) ? 'checked' : '' }}>
                                    <span class="tpl-opt-box">
                                        <i class="fas fa-barcode"></i>
                                        <span class="tpl-opt-text"><strong>Barcode (CODE 128)</strong></span>
                                        <i class="fas fa-check tpl-opt-tick"></i>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Cooldown --}}
                    <div class="qs-row">
                        <div class="qs-label">
                            <span>Scan Cooldown</span>
                            <small>Ignores a repeat scan of the same person within this window</small>
                        </div>
                        <div class="qs-field">
                            <div class="input-group qs-cooldown">
                                <input type="number" min="1" max="60" class="form-control" name="scan_cooldown_seconds"
                                       value="{{ max(1, (int) ($setting->scan_cooldown_seconds ?? 3)) }}">
                                <div class="input-group-append"><span class="input-group-text">seconds</span></div>
                            </div>
                        </div>
                    </div>

                    {{-- Security --}}
                    <div class="qs-row qs-row-last">
                        <div class="qs-label">
                            <span>Security Mode</span>
                            <small>Controls which codes the station accepts</small>
                        </div>
                        <div class="qs-field">
                            <div class="qs-switch-line">
                                <label class="tpl-switch">
                                    <input type="checkbox" id="require_signed_token" name="require_signed_token" value="1"
                                           {{ $setting->require_signed_token ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                                <label for="require_signed_token" class="qs-switch-text">
                                    <strong>Strict:</strong> accept only secure (signed) ID cards &mdash; reject plain admission/staff numbers
                                </label>
                            </div>
                            <div class="tpl-banner is-warning mt-2">
                                <i class="fas fa-exclamation-triangle"></i>
                                Leave OFF (non-strict) to keep existing printed cards working. Turn ON only after re-issuing
                                cards with secure QR codes.
                            </div>
                        </div>
                    </div>

                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.qr-attendance.index') }}" class="btn tpl-btn-ghost">Open Scan Station</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> How it works</div>
                <ul class="tpl-tips">
                    <li><strong>Camera device</strong> &mdash; opens your webcam or phone camera and reads the QR/barcode. Requires HTTPS.</li>
                    <li><strong>Scanner gun</strong> &mdash; a USB/Bluetooth scanner behaves like a keyboard: it types the code and presses Enter. No driver or setup needed.</li>
                    <li><strong>Who scans what</strong> &mdash; students scan their <em>admission number</em> QR; staff scan their <em>staff ID</em> QR.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    /* ── Settings rows: label column + control column, hairline separated ── */
    .qs-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 24px;
        padding: 16px;
        border-bottom: 1px solid var(--tpl-divider);
    }
    .qs-row-last { border-bottom: 0; }
    .qs-label { flex: 0 0 220px; max-width: 220px; }
    .qs-label > span { display: block; font-size: .85rem; font-weight: 600; color: var(--tpl-text); }
    .qs-label small { display: block; font-size: 12px; color: var(--tpl-text-3); line-height: 1.4; margin-top: 2px; }
    .qs-field { flex: 1 1 320px; min-width: 0; }

    @media (max-width: 575.98px) {
        .qs-label { flex-basis: 100%; max-width: 100%; }
    }

    .qs-switch-line { display: flex; align-items: flex-start; gap: 10px; }
    .qs-switch-text { font-size: 13px; font-weight: 400 !important; color: var(--tpl-text-2); margin: 0; cursor: pointer; }

    .qs-cooldown { max-width: 220px; }

    /* Option tiles (.tpl-opt*) now live in public/css/tpl-theme.css — shared with
       the broadcast composer. */
</style>
@stop

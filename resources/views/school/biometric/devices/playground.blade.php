@extends('adminlte::page')

@section('title', 'Biometric API Playground')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between bm-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-vial mr-2" style="color:var(--tpl-primary);"></i> Biometric API Playground</h3>
        <small class="text-muted">Fire a sample punch at the real ingest code, see the request &amp; response, and copy ready-to-use cURL.</small>
    </div>
    <a href="{{ route('school.biometric.devices.index') }}" class="btn bm-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Devices
    </a>
</div>
@stop

@section('content')

@if($devices->isEmpty())
    <div class="bm-card"><div class="bm-card-body text-center text-muted py-5">
        <i class="fas fa-flask fa-2x mb-2"></i>
        <p class="mb-2">No cloud-push or ADMS devices yet.</p>
        <a href="{{ route('school.biometric.devices.create') }}" class="btn bm-btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Add a Device</a>
    </div></div>
@else
<div class="row">
    {{-- Request builder --}}
    <div class="col-lg-5">
        <div class="bm-card mb-3">
            <div class="bm-card-head"><h5 class="bm-card-title"><i class="fas fa-sliders-h"></i> Request Builder</h5></div>
            <div class="bm-card-body bm-form">
                <div class="form-group">
                    <label>Device</label>
                    <select id="pgDevice" class="custom-select">
                        @foreach($devices as $d)
                            <option value="{{ $d->id }}" data-protocol="{{ $d->effective_protocol }}"
                                {{ (string)$selectedId === (string)$d->id ? 'selected' : '' }}>
                                {{ $d->name }} ({{ $d->effective_protocol === 'iclock' ? 'ADMS' : 'JSON' }}{{ $d->serial_number ? ' · '.$d->serial_number : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>Scenario</label>
                    <select id="pgScenario" class="custom-select">
                        <option value="iclock_attlog">ADMS · ATTLOG punch (ZKTeco/eSSL)</option>
                        <option value="json_native">JSON · Native device punch (TimeWatch)</option>
                        <option value="json_bulk">JSON · Bulk logs[]</option>
                        <option value="custom_json">JSON · Custom body (paste your own)</option>
                    </select>
                    <small class="text-muted" id="pgScenarioHint"></small>
                </div>

                <div class="form-row">
                    <div class="form-group col-6">
                        <label>User ID / PIN</label>
                        <input type="text" id="pgUserId" class="form-control" value="101">
                    </div>
                    <div class="form-group col-6">
                        <label>Timestamp</label>
                        <input type="text" id="pgTimestamp" class="form-control" value="{{ now()->format('Y-m-d H:i:s') }}">
                    </div>
                </div>

                <div class="form-group" id="pgCustomWrap" style="display:none;">
                    <label>Custom JSON body</label>
                    <textarea id="pgCustomBody" class="form-control" rows="6" style="font-family:ui-monospace,Menlo,monospace;font-size:.85rem;">{
  "DeviceSerialNo": "DEVICE_SN",
  "EmployeeID": "101",
  "Date": "{{ now()->format('Y-m-d') }}",
  "Time": "{{ now()->format('H:i:s') }}"
}</textarea>
                    <small class="text-muted">Sent to the JSON webhook exactly as typed — check whether an unusual device format is accepted.</small>
                </div>

                <div class="bm-duty-tile is-monitoring mb-3" style="align-items:center;">
                    <div class="custom-control custom-switch custom-switch-on-warning">
                        <input type="checkbox" class="custom-control-input" id="pgLive">
                        <label class="custom-control-label" for="pgLive"></label>
                    </div>
                    <div>
                        <strong>Send live</strong>
                        <div class="bm-duty-desc">Off = simulate (nothing stored). On = records a real punch.</div>
                    </div>
                </div>

                <button class="btn bm-btn-primary btn-block" id="pgSend"><i class="fas fa-paper-plane mr-1"></i> Send Test</button>
            </div>
        </div>
    </div>

    {{-- Results --}}
    <div class="col-lg-7">
        <div class="bm-card mb-3">
            <div class="bm-card-head"><h5 class="bm-card-title"><i class="fas fa-exchange-alt"></i> Result</h5></div>
            <div class="bm-card-body" id="pgResult">
                <div class="text-center text-muted py-5">
                    <i class="fas fa-flask fa-2x mb-2"></i>
                    <p class="mb-0">Build a request and press <strong>Send Test</strong>.</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Schema reference --}}
<div class="bm-card mb-4">
    <div class="bm-card-head"><h5 class="bm-card-title"><i class="fas fa-book"></i> Protocol &amp; Field Reference</h5></div>
    <div class="bm-card-body">
        <div class="row">
            @foreach($catalog['protocols'] as $key => $p)
                <div class="col-md-4 mb-3">
                    <div class="bm-ref-tile">
                        <h6 class="font-weight-bold mb-1">{{ $p['label'] }}</h6>
                        <div class="small text-muted mb-2">{{ $p['blurb'] }}</div>
                        <div class="small"><strong>Endpoint:</strong> <code>{{ $p['endpoint'] }}</code></div>
                        <div class="small"><strong>Software:</strong> {{ $p['software'] }}</div>
                        <div class="small"><strong>Push users to device:</strong> {!! $p['two_way'] ? '<span class="bm-badge is-confirmed">Yes</span>' : '<span class="bm-badge is-device">No (one-way)</span>' !!}</div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="bm-table-wrap">
            <table class="table table-sm bm-table mb-0">
                <thead><tr><th>Field</th><th>Format</th><th>Meaning</th></tr></thead>
                <tbody>
                    <tr><td><code>status</code></td><td>Integer</td><td>0 = Check-In, 1 = Check-Out</td></tr>
                    <tr><td><code>verify_mode</code></td><td>Integer</td><td>1 = Fingerprint, 4 = Face, 15 = Card</td></tr>
                    <tr><td><code>timestamp</code></td><td>String</td><td>YYYY-MM-DD HH:MM:SS</td></tr>
                    <tr><td><code>user_id</code> / PIN</td><td>String</td><td>The ID enrolled on the device; maps to a student/staff biometric_id</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@stop

@push('css')
    @include('school.biometric.devices.partials._bm_form_theme')
    <style>
        .bm-table-wrap { overflow-x:auto; border-radius:8px; }
        .bm-table thead th { background:var(--tpl-bg-soft); border-bottom:1px solid var(--tpl-divider); font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:var(--tpl-text-muted); }
        .bm-table td { vertical-align:middle; font-size:.85rem; }
        .bm-badge { display:inline-block; font-size:.7rem; font-weight:600; border-radius:999px; padding:2px 10px; }
        .bm-badge.is-confirmed { background:var(--tpl-green-soft); color:var(--tpl-green); }
        .bm-badge.is-failed { background:var(--tpl-red-soft); color:var(--tpl-red); }
        .bm-badge.is-device { background:var(--tpl-blue-soft); color:var(--tpl-blue); }
        .bm-badge.is-amber { background:var(--tpl-amber-soft); color:var(--tpl-amber); }
        .bm-ref-tile { border:1px solid var(--tpl-border); border-radius:10px; padding:14px; height:100%; }
        .pg-pre { background:var(--tpl-bg-soft); border:1px solid var(--tpl-border); padding:10px; border-radius:8px; font-size:.8rem; white-space:pre-wrap; word-break:break-word; }
        .pg-pre.dark { background:#111827; color:#e5e7eb; border:none; }
        .pg-h { font-weight:700; color:var(--tpl-text); font-size:.85rem; margin-top:14px; display:flex; align-items:center; gap:6px; }
    </style>
@endpush

@section('js')
<script>
$(function () {
    const sendUrl = "{{ route('school.biometric.playground.send') }}";
    const csrf = "{{ csrf_token() }}";

    const hints = {
        iclock_attlog: 'Tab-separated ATTLOG line, exactly what a ZKTeco/eSSL device posts to /iclock/cdata.',
        json_native: 'Single flat JSON record (DeviceID/EmployeeID/Date/Time).',
        json_bulk: 'Standard { "logs": [ ... ] } array — the recommended JSON format.',
        custom_json: 'Paste any JSON to see how the webhook normalizes it.'
    };

    function syncScenarioToProtocol() {
        const proto = $('#pgDevice option:selected').data('protocol');
        if (proto === 'iclock' && $('#pgScenario').val().startsWith('json')) $('#pgScenario').val('iclock_attlog');
        else if (proto === 'json_push' && $('#pgScenario').val() === 'iclock_attlog') $('#pgScenario').val('json_native');
        onScenarioChange();
    }
    function onScenarioChange() {
        const s = $('#pgScenario').val();
        $('#pgScenarioHint').text(hints[s] || '');
        $('#pgCustomWrap').toggle(s === 'custom_json');
    }
    $('#pgDevice').on('change', syncScenarioToProtocol);
    $('#pgScenario').on('change', onScenarioChange);

    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

    function renderResult(res) {
        const p = res.preview || {};
        const r = res.response || {};
        const badge = res.dry_run
            ? '<span class="bm-badge is-amber">SIMULATED (no data stored)</span>'
            : '<span class="bm-badge is-confirmed">LIVE (punch recorded)</span>';

        const headers = Object.entries(p.headers || {}).map(([k, v]) => `${esc(k)}: ${esc(v)}`).join('\n');

        const resolvedHtml = (res.resolved && res.resolved.name)
            ? `<div class="bm-card mb-2" style="border-left:4px solid var(--tpl-green);"><div class="bm-card-body py-2"><i class="fas fa-user-check mr-1" style="color:var(--tpl-green);"></i> Resolved to <strong>${esc(res.resolved.name)}</strong> (${esc(res.resolved.type)}${res.resolved.ref ? ' · ' + esc(res.resolved.ref) : ''})</div></div>`
            : `<div class="bm-card mb-2" style="border-left:4px solid var(--tpl-amber);"><div class="bm-card-body py-2"><i class="fas fa-user-slash mr-1" style="color:var(--tpl-amber);"></i> PIN not mapped to any student/staff yet. Enroll or map this ID.</div></div>`;

        const okStatus = (r.status >= 200 && r.status < 300);

        $('#pgResult').html(`
            <div class="mb-2">${badge}</div>
            ${resolvedHtml}
            <div class="pg-h"><i class="fas fa-arrow-up" style="color:var(--tpl-primary);"></i> Request</div>
            <div class="small text-muted mb-1">${esc(p.method)} ${esc(p.url)}</div>
            <pre class="pg-pre mb-2">${esc(headers)}</pre>
            <pre class="pg-pre">${esc(p.body)}</pre>
            <div class="pg-h"><i class="fas fa-arrow-down" style="color:var(--tpl-green);"></i> Response
                <span class="bm-badge ${okStatus ? 'is-confirmed' : 'is-failed'}">HTTP ${esc(r.status)}</span></div>
            <pre class="pg-pre dark">${esc(typeof r.body === 'string' ? r.body : JSON.stringify(r.body, null, 2))}</pre>
            <div class="pg-h"><i class="fas fa-terminal"></i> cURL
                <button class="btn bm-btn-ghost btn-sm py-0 px-2 ml-2" id="pgCopyCurl"><i class="far fa-copy"></i> Copy</button></div>
            <pre class="pg-pre" id="pgCurl">${esc(p.curl)}</pre>
        `);

        $('#pgCopyCurl').on('click', () => navigator.clipboard.writeText(p.curl).then(() => toastr.success('cURL copied')));
    }

    $('#pgSend').on('click', function () {
        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Sending…');
        $.post(sendUrl, {
            _token: csrf,
            device_id: $('#pgDevice').val(),
            scenario: $('#pgScenario').val(),
            user_id: $('#pgUserId').val(),
            timestamp: $('#pgTimestamp').val(),
            custom_body: $('#pgCustomBody').val(),
            live: $('#pgLive').is(':checked') ? 1 : 0,
        })
        .done(renderResult)
        .fail(xhr => $('#pgResult').html(`<div class="bm-card" style="border-left:4px solid var(--tpl-red);"><div class="bm-card-body py-2"><i class="fas fa-exclamation-triangle mr-1" style="color:var(--tpl-red);"></i> ${esc(xhr.responseJSON?.error || 'Request failed.')}</div></div>`))
        .always(() => $btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Send Test'));
    });

    syncScenarioToProtocol();
});
</script>
@stop

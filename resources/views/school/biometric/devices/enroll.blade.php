@extends('adminlte::page')

@section('title', 'Enroll Users - ' . $device->name)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between bm-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-user-plus mr-2" style="color:var(--tpl-primary);"></i> Push Users to Device</h3>
        <small class="text-muted">Enroll students &amp; staff onto <strong>{{ $device->name }}</strong> — queued and applied on the device's next sync.</small>
    </div>
    <a href="{{ route('school.biometric.devices.index') }}" class="btn bm-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Devices
    </a>
</div>
@stop

@section('content')

@unless($canReceive)
    <div class="bm-card mb-3" style="border-left:4px solid var(--tpl-amber);">
        <div class="bm-card-body">
            <strong style="color:var(--tpl-amber);"><i class="fas fa-exclamation-triangle mr-1"></i> This device can't receive users.</strong>
            It uses a one-way cloud-push webhook (device → server only). To push users onto hardware, use a
            <strong>Local Agent</strong> or an <strong>ADMS / iclock</strong> device (ZKTeco, eSSL, Realtime).
        </div>
    </div>
@endunless

<div class="row">
    {{-- Left: pick who to enroll --}}
    <div class="col-lg-7">
        <div class="bm-card mb-3">
            <div class="bm-card-head">
                <h5 class="bm-card-title"><i class="fas fa-users"></i> Select People</h5>
                <div class="bm-seg" role="group">
                    <button type="button" class="bm-seg-btn active" id="tabStudents">Students</button>
                    <button type="button" class="bm-seg-btn" id="tabStaff">Staff</button>
                </div>
            </div>
            <div class="bm-card-body bm-form">
                <div class="form-row align-items-end mb-2" id="studentFilters">
                    <div class="col-md-8 mb-2">
                        <label class="mb-1">Filter by class</label>
                        <select id="classFilter" class="custom-select">
                            <option value="">All classes (roster)</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <button class="btn bm-btn-ghost btn-block" id="loadBtn"><i class="fas fa-search mr-1"></i> Load</button>
                    </div>
                </div>

                <div class="d-flex align-items-center mb-2">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="selectAll">
                        <label class="custom-control-label" for="selectAll">Select all</label>
                    </div>
                    <span class="ml-auto bm-chip is-blue" id="selCount">0 selected</span>
                </div>

                <div class="bm-table-wrap">
                    <table class="table table-sm table-hover bm-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:36px;"></th>
                                <th>Name</th>
                                <th>Ref</th>
                                <th>PIN</th>
                                <th>On device</th>
                            </tr>
                        </thead>
                        <tbody id="candidateBody">
                            <tr><td colspan="5" class="text-center text-muted py-4">Choose a filter and click <strong>Load</strong>.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="bm-card-head" style="border-top:1px solid var(--tpl-divider); border-bottom:none;">
                <button class="btn bm-btn-primary" id="pushBtn" {{ $canReceive ? '' : 'disabled' }}>
                    <i class="fas fa-paper-plane mr-1"></i> Push Selected to Device
                </button>
                <small class="text-muted">Students with no PIN get one assigned automatically.</small>
            </div>
        </div>
    </div>

    {{-- Right: current enrollment status --}}
    <div class="col-lg-5">
        <div class="bm-card mb-3">
            <div class="bm-card-head">
                <h5 class="bm-card-title"><i class="fas fa-clipboard-check"></i> On This Device</h5>
                <button class="btn bm-btn-ghost btn-sm" id="refreshStatus"><i class="fas fa-sync"></i></button>
            </div>
            <div class="bm-card-body p-0">
                <div class="bm-table-wrap" style="max-height:560px;">
                    <table class="table table-sm bm-table mb-0">
                        <thead><tr><th>PIN</th><th>Name</th><th>Status</th></tr></thead>
                        <tbody id="rosterBody">
                            @forelse($roster as $r)
                                <tr>
                                    <td>{{ $r['biometric_id'] }}</td>
                                    <td>{{ $r['name'] }}</td>
                                    <td>@include('school.biometric.devices.partials._enroll_badge', ['status' => $r['status']])</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No users enrolled yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@push('css')
    @include('school.biometric.devices.partials._bm_form_theme')
    <style>
        .bm-seg { display:inline-flex; border:1px solid var(--tpl-border-strong); border-radius:8px; overflow:hidden; }
        .bm-seg-btn { border:none; background:#fff; color:var(--tpl-text-2); font-size:.82rem; font-weight:600; padding:6px 16px; cursor:pointer; }
        .bm-seg-btn.active { background:var(--tpl-primary); color:#fff; }
        .bm-table-wrap { max-height:460px; overflow-y:auto; border-radius:8px; }
        .bm-table thead th { position:sticky; top:0; background:var(--tpl-bg-soft); border-bottom:1px solid var(--tpl-divider); font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:var(--tpl-text-muted); }
        .bm-table td { vertical-align:middle; font-size:.85rem; }
        .bm-badge { display:inline-block; font-size:.7rem; font-weight:600; border-radius:999px; padding:2px 10px; }
        .bm-badge.is-queued { background:var(--tpl-amber-soft); color:var(--tpl-amber); }
        .bm-badge.is-confirmed { background:var(--tpl-green-soft); color:var(--tpl-green); }
        .bm-badge.is-failed { background:var(--tpl-red-soft); color:var(--tpl-red); }
        .bm-badge.is-device { background:var(--tpl-blue-soft); color:var(--tpl-blue); }
    </style>
@endpush

@section('js')
<script>
$(function () {
    const candidatesUrl = "{{ route('school.biometric.devices.enroll.candidates', $device->id) }}";
    const pushUrl = "{{ route('school.biometric.devices.enroll.push', $device->id) }}";
    const statusUrl = "{{ route('school.biometric.devices.enroll.status', $device->id) }}";
    const csrf = "{{ csrf_token() }}";
    let currentType = 'student';

    function setType(type) {
        currentType = type;
        $('#tabStudents').toggleClass('active', type === 'student');
        $('#tabStaff').toggleClass('active', type === 'staff');
        $('#studentFilters').toggle(type === 'student');
        loadCandidates();
    }

    function updateCount() { $('#selCount').text($('.cand-check:checked').length + ' selected'); }

    function loadCandidates() {
        $('#candidateBody').html('<tr><td colspan="5" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>');
        $.get(candidatesUrl, { type: currentType, class_id: $('#classFilter').val() }, function (res) {
            const rows = res.data || [];
            if (!rows.length) {
                $('#candidateBody').html('<tr><td colspan="5" class="text-center text-muted py-4">No people found.</td></tr>');
                return;
            }
            $('#candidateBody').html(rows.map(r => `<tr>
                <td><input type="checkbox" class="cand-check" value="${r.id}"></td>
                <td>${$('<div>').text(r.name).html()}</td>
                <td>${r.ref ?? ''}</td>
                <td>${r.biometric_id ?? '<span class="text-muted">auto</span>'}</td>
                <td>${r.on_device ? '<span class="bm-badge is-confirmed">Yes</span>' : '<span class="bm-badge is-device">No</span>'}</td>
            </tr>`).join(''));
            $('#selectAll').prop('checked', false);
            updateCount();
        });
    }

    $('#tabStudents').on('click', () => setType('student'));
    $('#tabStaff').on('click', () => setType('staff'));
    $('#loadBtn').on('click', loadCandidates);
    $('#candidateBody').on('change', '.cand-check', updateCount);
    $('#selectAll').on('change', function () { $('.cand-check').prop('checked', this.checked); updateCount(); });

    $('#pushBtn').on('click', function () {
        const ids = $('.cand-check:checked').map((i, el) => el.value).get();
        if (!ids.length) { toastr.warning('Select at least one person.'); return; }
        const payload = { _token: csrf };
        payload[currentType === 'student' ? 'students' : 'staff'] = ids;
        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Queuing…');
        $.post(pushUrl, payload)
            .done(res => { toastr.success(res.message || 'Queued.'); refreshStatus(); loadCandidates(); })
            .fail(xhr => toastr.error(xhr.responseJSON?.error || 'Failed to queue.'))
            .always(() => $btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Push Selected to Device'));
    });

    function badge(status) {
        const map = { 'Queued':'is-queued', 'Confirmed':'is-confirmed', 'Failed':'is-failed', 'On device':'is-device' };
        return `<span class="bm-badge ${map[status] || 'is-device'}">${status}</span>`;
    }

    function refreshStatus() {
        $.get(statusUrl, function (res) {
            const rows = res.data || [];
            if (!rows.length) { $('#rosterBody').html('<tr><td colspan="3" class="text-center text-muted py-4">No users enrolled yet.</td></tr>'); return; }
            $('#rosterBody').html(rows.map(r =>
                `<tr><td>${r.biometric_id}</td><td>${$('<div>').text(r.name).html()}</td><td>${badge(r.status)}</td></tr>`
            ).join(''));
        });
    }

    $('#refreshStatus').on('click', refreshStatus);
    setInterval(refreshStatus, 15000);
    setType('student');
});
</script>
@stop

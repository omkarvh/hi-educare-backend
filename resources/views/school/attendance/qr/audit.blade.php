@extends('adminlte::page')

@section('title', 'QR Scan Audit Log')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-shield-alt mr-2"></i> QR Scan Audit Log</h3>
        <small class="text-muted">Every scan decision — accepted and blocked — with who, where and on what device</small>
    </div>
    <div class="d-flex" style="gap:8px;">
        <a href="{{ route('school.qr-attendance.report') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-chart-bar mr-1"></i> Attendance Report
        </a>
        <a href="{{ route('school.qr-attendance.audit.export', request()->query()) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
        <button type="button" class="btn tpl-btn-ghost text-danger" data-toggle="modal" data-target="#qrPurgeModal">
            <i class="fas fa-trash-alt mr-1"></i> Manage Logs
        </button>
        <label class="btn tpl-btn-ghost mb-0 d-flex align-items-center" style="gap:6px;" title="Auto-refresh every 15s">
            <input type="checkbox" id="qrLiveToggle" class="mr-1"> <i class="fas fa-satellite-dish"></i> Live
        </label>
    </div>
</div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-1"></i> {{ session('status') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @php
        $cards = [
            ['Total Scans', $summary['total'], 'is-blue', 'fa-qrcode'],
            ['Accepted', $summary['accepted'], 'is-green', 'fa-check'],
            ['Blocked', $summary['denied'], 'is-red', 'fa-ban'],
            ['Fake GPS', $summary['mock'], 'is-amber', 'fa-map-marker-slash'],
            ['Off Campus', $summary['offcampus'], 'is-amber', 'fa-location-arrow'],
            ['Self-mark Blocked', $summary['selfmark'], 'is-violet', 'fa-user-slash'],
        ];
    @endphp
    <div class="qr-stats mb-3">
        @foreach ($cards as [$label, $value, $tone, $icon])
            <div class="tpl-card no-hover qr-stat">
                <div class="tpl-ico {{ $tone }}"><i class="fas {{ $icon }}"></i></div>
                <div class="qr-stat-text">
                    <div class="qr-stat-value">{{ number_format($value) }}</div>
                    <div class="qr-stat-label">{{ $label }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="tpl-card no-hover tpl-form tpl-filter mb-3">
        <div class="tpl-card-body">
            <div class="d-flex flex-wrap mb-2" style="gap:6px;">
                <span class="text-muted small align-self-center mr-1">Quick range:</span>
                <button type="button" class="btn btn-sm tpl-btn-ghost qr-preset" data-range="today">Today</button>
                <button type="button" class="btn btn-sm tpl-btn-ghost qr-preset" data-range="7">Last 7 days</button>
                <button type="button" class="btn btn-sm tpl-btn-ghost qr-preset" data-range="month">This month</button>
            </div>
            <form method="GET" action="{{ route('school.qr-attendance.audit') }}" class="form-row align-items-end" id="qrAuditFilterForm">
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>From</label>
                    <input type="date" name="date_from" value="{{ $from }}" class="form-control">
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>To</label>
                    <input type="date" name="date_to" value="{{ $to }}" class="form-control">
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>Outcome</label>
                    <select name="outcome" class="form-control">
                        <option value="all" {{ $outcome === 'all' ? 'selected' : '' }}>All</option>
                        <option value="accepted" {{ $outcome === 'accepted' ? 'selected' : '' }}>Accepted</option>
                        <option value="denied" {{ $outcome === 'denied' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>Type</label>
                    <select name="target_type" class="form-control">
                        <option value="all" {{ $targetType === 'all' ? 'selected' : '' }}>All</option>
                        <option value="student" {{ $targetType === 'student' ? 'selected' : '' }}>Students</option>
                        <option value="staff" {{ $targetType === 'staff' ? 'selected' : '' }}>Staff</option>
                    </select>
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>Block reason</label>
                    <select name="reason" class="form-control">
                        <option value="">Any</option>
                        @foreach ($reasons as $key => $label)
                            <option value="{{ $key }}" {{ $reason === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>Search</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Operator / ID / device" class="form-control">
                </div>
                <div class="form-group col-12 mb-0 d-flex" style="gap:8px;">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                    @if (request()->hasAny(['date_from', 'date_to', 'outcome', 'target_type', 'reason', 'search']))
                        <a href="{{ route('school.qr-attendance.audit') }}" class="btn tpl-btn-ghost" title="Clear filters">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Results --}}
    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-list"></i> Scan Decisions</h5>
            <span class="tpl-chip is-muted">{{ number_format($audits->total()) }} {{ Str::plural('record', $audits->total()) }}</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Outcome</th>
                        <th>Result / Reason</th>
                        <th>Operator</th>
                        <th>Target</th>
                        <th>Mode</th>
                        <th>Location</th>
                        <th>Device</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audits as $r)
                        <tr class="qr-audit-row" style="cursor:pointer;"
                            data-time="{{ optional($r->created_at)->format('d M Y, H:i:s') }}"
                            data-scanned="{{ optional($r->scanned_at)->format('d M Y, H:i:s') }}"
                            data-outcome="{{ ucfirst($r->outcome) }}"
                            data-detail="{{ $r->outcome === 'denied' ? ($reasons[$r->reason] ?? $r->reason) : (str_replace('_', ' ', (string) $r->result) ?: '—') }}"
                            data-operator="{{ $r->operator_name ?? ('#' . $r->operator_id) }}"
                            data-target="{{ $r->target_name ?? ($r->target_id ? '#' . $r->target_id : '—') }}"
                            data-type="{{ ucfirst((string) $r->target_type) }}"
                            data-mode="{{ ucfirst((string) $r->scan_mode) }}"
                            data-lat="{{ $r->latitude }}" data-lng="{{ $r->longitude }}"
                            data-accuracy="{{ $r->accuracy }}"
                            data-mock="{{ $r->is_mocked ? '1' : '0' }}"
                            data-device="{{ $r->device_uuid }}" data-ip="{{ $r->ip }}">
                            <td class="text-nowrap">
                                <div>{{ optional($r->created_at)->format('d M, H:i') }}</div>
                                @if ($r->scanned_at && $r->scanned_at->ne($r->created_at))
                                    <small class="text-muted" title="Scanned at (offline queue)"><i class="fas fa-clock"></i> {{ $r->scanned_at->format('H:i') }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($r->outcome === 'accepted')
                                    <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i>Accepted</span>
                                @else
                                    <span class="tpl-chip is-red"><i class="fas fa-ban mr-1"></i>Blocked</span>
                                @endif
                            </td>
                            <td>
                                @if ($r->outcome === 'denied')
                                    <span class="text-danger">{{ $reasons[$r->reason] ?? $r->reason }}</span>
                                @else
                                    <span class="text-muted">{{ str_replace('_', ' ', (string) $r->result) ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="qr-rep-name">{{ $r->operator_name ?? ('#' . $r->operator_id) }}</td>
                            <td>
                                {{ $r->target_name ?? ($r->target_id ? '#' . $r->target_id : '—') }}
                                @if ($r->target_type)
                                    <span class="tpl-chip {{ $r->target_type === 'student' ? 'is-indigo' : 'is-violet' }} ml-1">{{ ucfirst($r->target_type) }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($r->scan_mode)
                                    <span class="tpl-chip {{ $r->scan_mode === 'gate' ? 'is-blue' : 'is-muted' }}">{{ ucfirst($r->scan_mode) }}</span>
                                @else — @endif
                            </td>
                            <td class="text-nowrap">
                                @if ($r->latitude && $r->longitude)
                                    <a href="https://maps.google.com/?q={{ $r->latitude }},{{ $r->longitude }}" target="_blank" rel="noopener">
                                        {{ number_format((float) $r->latitude, 4) }}, {{ number_format((float) $r->longitude, 4) }}
                                    </a>
                                @else — @endif
                                @if ($r->is_mocked)
                                    <span class="tpl-chip is-red ml-1" title="Reported mock/fake GPS">FAKE</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <small class="text-muted" title="{{ $r->device_uuid }}">{{ $r->device_uuid ? Str::limit($r->device_uuid, 10, '…') : '—' }}</small>
                                @if ($r->ip)
                                    <br><small class="text-muted">{{ $r->ip }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-shield-alt"></i></div>
                                    <div class="tpl-empty-title">No scan decisions recorded</div>
                                    <div class="tpl-empty-sub">The audit trail fills as the staff-app scanner is used. Try widening the date range.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($audits->hasPages())
            <div class="tpl-card-foot justify-content-between">
                <small class="text-muted">
                    Showing {{ $audits->firstItem() }}–{{ $audits->lastItem() }} of {{ number_format($audits->total()) }}
                </small>
                <div>{{ $audits->links() }}</div>
            </div>
        @endif
    </div>

    {{-- Manage Logs — retention purge (never wipes recent evidence) + danger-zone full wipe. --}}
    <div class="modal fade" id="qrPurgeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash-alt text-danger mr-2"></i>Manage Scan Logs</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('school.qr-attendance.audit.purge') }}">
                        @csrf
                        <p class="mb-2">Delete older audit records for housekeeping. This is
                            <strong>not</strong> a full wipe — recent scans are kept as evidence and cannot be cleared here.</p>
                        <div class="form-group mb-1">
                            <label for="older_than_days">Delete records older than</label>
                            <div class="input-group">
                                <select name="older_than_days" id="older_than_days" class="form-control" required>
                                    <option value="365">1 year</option>
                                    <option value="180">180 days</option>
                                    <option value="90" selected>90 days</option>
                                    <option value="30">30 days</option>
                                </select>
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-danger"><i class="fas fa-trash-alt mr-1"></i> Clear Old Logs</button>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Deletions are logged (who cleared what). Export to CSV first if you need a copy.</small>
                    </form>

                    <hr class="my-3">

                    <form method="POST" action="{{ route('school.qr-attendance.audit.wipe') }}">
                        @csrf
                        <div class="p-2" style="border:1px solid var(--tpl-danger, #dc3545); border-radius:8px;">
                            <div class="text-danger font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i>Danger zone — delete ALL logs</div>
                            <p class="small text-muted mb-2">Removes every scan record for this school, including today's. Intended for clearing <strong>test data</strong> during setup — this destroys all evidence and cannot be undone.</p>
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="wipeConfirm" name="confirm" value="1">
                                <label class="custom-control-label small" for="wipeConfirm">I understand this permanently deletes all scan evidence for this school.</label>
                            </div>
                            <button type="submit" id="wipeBtn" class="btn btn-sm btn-outline-danger" disabled><i class="fas fa-radiation mr-1"></i> Delete ALL logs</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Per-row forensic detail --}}
    <div class="modal fade" id="qrDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-fingerprint mr-2"></i>Scan Decision</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm mb-2" id="qrDetailTable">
                        <tbody></tbody>
                    </table>
                    <a href="#" id="qrDetailMap" class="btn btn-sm tpl-btn-primary" target="_blank" rel="noopener" style="display:none;">
                        <i class="fas fa-map-marker-alt mr-1"></i> Open location in Google Maps
                    </a>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
(function () {
    // 1. Date quick-presets — set from/to then submit the filter form.
    var form = document.getElementById('qrAuditFilterForm');
    function fmt(d) { return d.toISOString().slice(0, 10); }
    document.querySelectorAll('.qr-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var to = new Date(), from = new Date();
            var r = btn.getAttribute('data-range');
            if (r === 'today') { /* from = today */ }
            else if (r === '7') { from.setDate(to.getDate() - 6); }
            else if (r === 'month') { from = new Date(to.getFullYear(), to.getMonth(), 1); }
            form.querySelector('[name=date_from]').value = fmt(from);
            form.querySelector('[name=date_to]').value = fmt(to);
            form.submit();
        });
    });

    // 2. Full-wipe safety — the delete-all button is disabled until confirmed.
    var wipeConfirm = document.getElementById('wipeConfirm'), wipeBtn = document.getElementById('wipeBtn');
    if (wipeConfirm) { wipeConfirm.addEventListener('change', function () { wipeBtn.disabled = !wipeConfirm.checked; }); }

    // 3. Per-row forensic detail.
    var tbody = document.querySelector('#qrDetailTable tbody');
    var mapBtn = document.getElementById('qrDetailMap');
    function row(label, value) {
        if (value === null || value === undefined || value === '' || value === '—') return '';
        return '<tr><th class="text-muted" style="width:42%;font-weight:600;">' + label + '</th><td>' + value + '</td></tr>';
    }
    document.querySelectorAll('.qr-audit-row').forEach(function (tr) {
        tr.addEventListener('click', function () {
            var d = tr.dataset;
            var mock = d.mock === '1' ? '<span class="badge badge-danger">FAKE GPS</span>' : 'No';
            var loc = (d.lat && d.lng) ? (d.lat + ', ' + d.lng + (d.accuracy ? ' (±' + Math.round(d.accuracy) + 'm)' : '')) : '—';
            tbody.innerHTML =
                row('Outcome', d.outcome) + row('Result / reason', d.detail) +
                row('Operator', d.operator) + row('Target', d.target + ' · ' + d.type) +
                row('Mode', d.mode) + row('Received', d.time) + row('Scanned (device)', d.scanned) +
                row('Location', loc) + row('Mock GPS', mock) +
                row('Device', d.device) + row('IP', d.ip);
            if (d.lat && d.lng) {
                mapBtn.href = 'https://maps.google.com/?q=' + d.lat + ',' + d.lng;
                mapBtn.style.display = '';
            } else { mapBtn.style.display = 'none'; }
            $('#qrDetailModal').modal('show');
        });
    });

    // 4. Live auto-refresh (15s), state kept across reloads via sessionStorage.
    var live = document.getElementById('qrLiveToggle');
    var timer = null;
    function apply() {
        if (live.checked) { timer = setInterval(function () { location.reload(); }, 15000); }
        else if (timer) { clearInterval(timer); timer = null; }
        sessionStorage.setItem('qrAuditLive', live.checked ? '1' : '0');
    }
    if (live) {
        live.checked = sessionStorage.getItem('qrAuditLive') === '1';
        live.addEventListener('change', apply);
        apply();
    }
})();
</script>
@stop

@section('css')
<style>
    .qr-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 12px;
    }
    .qr-stat { display: flex; align-items: center; gap: 12px; padding: 14px 16px; }
    .qr-stat-text { min-width: 0; }
    .qr-stat-value { font-size: 1.4rem; font-weight: 700; color: var(--tpl-text); line-height: 1.1; }
    .qr-stat-label { font-size: 12px; color: var(--tpl-text-3); }
    .qr-rep-name { font-weight: 600; color: var(--tpl-text); }
    .tpl-card-foot .pagination { margin: 0; }
</style>
@stop

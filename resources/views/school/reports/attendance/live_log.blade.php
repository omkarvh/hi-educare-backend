@extends('adminlte::page')

@section('title', 'Attendance Live Log')

@section('plugins.DateRangePicker', true)

@section('content_header')
    {{-- Reached from the Biometric module (?module=biometric), this page keeps
         that module's header and tabs instead of the reports chrome, so opening
         it from there does not feel like leaving. --}}
    @unless(request('module') === 'biometric')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="mb-0"><i class="fas fa-satellite-dish mr-2 text-primary"></i> Attendance Live Log</h3>
        <div>
            <span class="badge badge-success p-2" id="liveBadge" style="font-size: 0.85rem;">
                <span class="live-dot"></span> Live — Auto-refreshing every 10s
            </span>
        </div>
    </div>
    @endunless
@stop

@section('css')
<style>
    .live-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #fff;
        margin-right: 6px;
        animation: livePulse 1.5s ease-in-out infinite;
    }
    @keyframes livePulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.7); }
    }
    .filter-card { border-left: 4px solid #007bff; }
    .badge-student { background: #007bff; color: #fff; }
    .badge-staff { background: #6f42c1; color: #fff; }
    .badge-unknown { background: #6c757d; color: #fff; }
    .badge-check-in { background: #28a745; color: #fff; }
    .badge-check-out { background: #fd7e14; color: #fff; }
    .badge-absent { background: #dc3545; color: #fff; }
    .badge-marked { background: #17a2b8; color: #fff; }
    .badge-biometric { background: #007bff; color: #fff; }
    .badge-manual { background: #17a2b8; color: #fff; }
    .device-tooltip { cursor: help; border-bottom: 1px dotted #999; }
    #logsTable_wrapper .dataTables_filter { display: none; }
    .export-modal-body .form-group label { font-weight: 600; }
    .stat-mini-card {
        border-radius: 8px;
        padding: 12px 16px;
        text-align: center;
        color: #fff;
        font-weight: 600;
    }
    .stat-mini-card .stat-number { font-size: 1.6rem; line-height: 1.2; }
    .stat-mini-card .stat-label { font-size: 0.75rem; opacity: 0.9; }
</style>
@endsection

@section('content')

@if(request('module') === 'biometric')
    @include('school.biometric._header', [
        'activeTab' => 'livelog',
        'headerActions' => '<span class="badge badge-success p-2" id="liveBadge" style="font-size:.85rem;"><span class="live-dot"></span> Live — Auto-refreshing every 10s</span>',
    ])
@endif

{{-- ── Stats Row ─────────────────────────────────────────────────── --}}
<div class="row mb-3" id="statsRow">
    <div class="col-lg-3 col-sm-6 mb-2">
        <div class="stat-mini-card bg-gradient-primary">
            <div class="stat-number" id="statTotal">-</div>
            <div class="stat-label">Total Punches</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 mb-2">
        <div class="stat-mini-card bg-gradient-success">
            <div class="stat-number" id="statCheckIn">-</div>
            <div class="stat-label">Check-Ins</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 mb-2">
        <div class="stat-mini-card bg-gradient-orange">
            <div class="stat-number" id="statCheckOut">-</div>
            <div class="stat-label">Check-Outs</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 mb-2">
        <div class="stat-mini-card bg-gradient-info">
            <div class="stat-number" id="statBiometric">-</div>
            <div class="stat-label">Biometric Punches</div>
        </div>
    </div>
</div>

{{-- ── Filters ───────────────────────────────────────────────────── --}}
<div class="card card-outline filter-card shadow-sm mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center" data-card-widget="collapse">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-filter mr-1"></i> Filters
        </h6>
        <div class="card-tools">
            <button type="button" class="btn btn-tool"><i class="fas fa-minus"></i></button>
        </div>
    </div>
    <div class="card-body py-2">
        <div class="row align-items-end">
            <div class="col-md-2 form-group mb-2">
                <label class="mb-1"><small><i class="far fa-calendar-alt mr-1"></i>Date</small></label>
                <input type="date" id="filterDate" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="mb-1"><small><i class="fas fa-users mr-1"></i>User Type</small></label>
                <select id="filterUserType" class="form-control form-control-sm">
                    <option value="all">All Users</option>
                    <option value="student">Students Only</option>
                    <option value="staff">Staff Only</option>
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="mb-1"><small><i class="fas fa-hdd mr-1"></i>Device</small></label>
                <select id="filterDevice" class="form-control form-control-sm">
                    <option value="">All Devices</option>
                    @foreach($devices as $device)
                        <option value="{{ $device->id }}">{{ $device->name }} ({{ $device->ip_address }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="mb-1"><small><i class="fas fa-exchange-alt mr-1"></i>Status</small></label>
                <select id="filterStatus" class="form-control form-control-sm">
                    <option value="">All</option>
                    <option value="check_in">Check-In Only</option>
                    <option value="check_out">Check-Out Only</option>
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="mb-1"><small><i class="fas fa-search mr-1"></i>Search</small></label>
                <input type="text" id="filterSearch" class="form-control form-control-sm" placeholder="Name, ID...">
            </div>
            <div class="col-md-2 form-group mb-2">
                <div class="btn-group btn-group-sm w-100">
                    <button class="btn btn-primary" id="btnRefresh" title="Refresh Now">
                        <i class="fas fa-sync mr-1"></i> Refresh
                    </button>
                    <button class="btn btn-success" id="btnExportCsv" data-toggle="modal" data-target="#exportModal" title="Export CSV">
                        <i class="fas fa-file-csv mr-1"></i> Export
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Data Table ─────────────────────────────────────────────────── --}}
<div class="card card-outline card-dark shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover table-sm mb-0" id="logsTable" width="100%">
                <thead class="bg-dark text-white">
                    <tr>
                        <th style="width:155px">Timestamp</th>
                        <th>User</th>
                        <th style="width:75px">Type</th>
                        <th>Detail</th>
                        <th style="width:90px">ID / Adm</th>
                        <th style="width:85px">Status</th>
                        <th style="width:85px">Method</th>
                        <th>Device</th>
                        <th style="width:90px">Verification</th>
                        <th style="width:72px">Processed</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

{{-- ── Export Modal ────────────────────────────────────────────────── --}}
<div class="modal fade" id="exportModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-file-csv mr-2"></i> Export Attendance Log as CSV</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body export-modal-body">
                <div class="form-group">
                    <label>Date Range</label>
                    <div class="row">
                        <div class="col-6">
                            <label class="small text-muted">From</label>
                            <input type="date" id="exportDateFrom" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-6">
                            <label class="small text-muted">To</label>
                            <input type="date" id="exportDateTo" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>User Type</label>
                    <select id="exportUserType" class="form-control">
                        <option value="all">All Users</option>
                        <option value="student">Students Only</option>
                        <option value="staff">Staff Only</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Device</label>
                    <select id="exportDevice" class="form-control">
                        <option value="">All Devices</option>
                        @foreach($devices as $device)
                            <option value="{{ $device->id }}">{{ $device->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="btnDoExport" class="btn btn-success">
                    <i class="fas fa-download mr-1"></i> Download CSV
                </a>
            </div>
        </div>
    </div>
</div>

@endsection

@section('js')
<script>
$(document).ready(function() {

    // ── Build DataTable ───────────────────────────────────────────
    var logsTable = $('#logsTable').DataTable({
        ajax: {
            url: "{{ route('school.reports.attendance.live-log.data') }}",
            data: function(d) {
                d.date = $('#filterDate').val();
                d.user_type = $('#filterUserType').val();
                d.device_id = $('#filterDevice').val();
                d.status = $('#filterStatus').val();
                d.search = $('#filterSearch').val();
            },
            dataSrc: function(json) {
                updateStats(json.data);
                return json.data;
            }
        },
        columns: [
            { data: 'timestamp' },
            {
                data: 'user_name',
                render: function(data, type, row) {
                    return '<strong>' + data + '</strong>';
                }
            },
            {
                data: 'user_type',
                render: function(data) {
                    var cls = 'badge-unknown';
                    if (data === 'Student') cls = 'badge-student';
                    else if (data === 'Staff') cls = 'badge-staff';
                    return '<span class="badge ' + cls + '">' + data + '</span>';
                }
            },
            { data: 'user_detail' },
            {
                data: 'user_id_display',
                render: function(data) {
                    return '<code>' + data + '</code>';
                }
            },
            {
                data: 'punch_status',
                render: function(data) {
                    var cls = 'badge-secondary';
                    var icon = '';
                    if (data === 'Check-In') { cls = 'badge-check-in'; icon = '<i class="fas fa-sign-in-alt mr-1"></i>'; }
                    else if (data === 'Check-Out') { cls = 'badge-check-out'; icon = '<i class="fas fa-sign-out-alt mr-1"></i>'; }
                    else if (data === 'Absent') { cls = 'badge-absent'; icon = '<i class="fas fa-times mr-1"></i>'; }
                    else if (data === 'Marked') { cls = 'badge-marked'; icon = '<i class="fas fa-check mr-1"></i>'; }
                    return '<span class="badge ' + cls + '">' + icon + data + '</span>';
                }
            },
            {
                data: 'method',
                render: function(data) {
                    if (data === 'Biometric') return '<span class="badge badge-biometric"><i class="fas fa-fingerprint mr-1"></i>' + data + '</span>';
                    return '<span class="badge badge-manual"><i class="fas fa-edit mr-1"></i>' + data + '</span>';
                }
            },
            {
                data: 'device_name',
                render: function(data, type, row) {
                    if (data === 'Manual Entry') return '<span class="text-muted"><i class="fas fa-keyboard mr-1"></i>Manual Entry</span>';
                    var tooltip = 'IP: ' + (row.device_ip || 'N/A') + ' | SN: ' + (row.device_serial || 'N/A');
                    return '<span class="device-tooltip" title="' + tooltip + '"><i class="fas fa-hdd mr-1 text-primary"></i>' + data + '</span>';
                }
            },
            {
                data: 'verification',
                render: function(data) {
                    var icon = 'fa-question-circle'; var color = 'text-secondary';
                    if (data === 'Fingerprint') { icon = 'fa-fingerprint'; color = 'text-primary'; }
                    else if (data === 'Face') { icon = 'fa-user-circle'; color = 'text-info'; }
                    else if (data === 'Card') { icon = 'fa-id-card'; color = 'text-dark'; }
                    else if (data === 'N/A') { return '<span class="text-muted">N/A</span>'; }
                    return '<i class="fas ' + icon + ' ' + color + ' mr-1"></i>' + data;
                }
            },
            {
                data: 'processed',
                render: function(data) {
                    if (data === 'Yes') return '<span class="badge badge-success">Yes</span>';
                    if (data === 'Pending') return '<span class="badge badge-warning">Pending</span>';
                    return '<span class="text-muted">' + data + '</span>';
                }
            }
        ],
        order: [[0, 'desc']],
        pageLength: 50,
        deferRender: true,
        language: {
            emptyTable: '<div class="text-center py-4"><i class="fas fa-satellite-dish fa-3x text-muted mb-3 d-block"></i><strong>No records found.</strong><br><span class="text-muted">Adjust filters or wait for new punches.</span></div>',
            info: 'Showing _START_ to _END_ of _TOTAL_ records',
        }
    });

    // ── Auto-refresh (10s) ────────────────────────────────────────
    var autoRefreshInterval = setInterval(function() {
        // Only auto-refresh if date is today
        if ($('#filterDate').val() === '{{ date("Y-m-d") }}') {
            logsTable.ajax.reload(null, false);
        }
    }, 10000);

    // ── Manual Refresh ──────────────────────────────────────────
    $('#btnRefresh').click(function() {
        logsTable.ajax.reload(null, false);
        $(this).find('i').addClass('fa-spin');
        setTimeout(function() { $('#btnRefresh i').removeClass('fa-spin'); }, 1000);
    });

    // ── Filter change handlers ────────────────────────────────────
    $('#filterDate, #filterUserType, #filterDevice, #filterStatus').change(function() {
        logsTable.ajax.reload();
        // Update live badge based on date
        if ($('#filterDate').val() === '{{ date("Y-m-d") }}') {
            $('#liveBadge').removeClass('badge-secondary').addClass('badge-success')
                .html('<span class="live-dot"></span> Live — Auto-refreshing every 10s');
        } else {
            $('#liveBadge').removeClass('badge-success').addClass('badge-secondary')
                .html('<i class="fas fa-history mr-1"></i> Historical — ' + $('#filterDate').val());
        }
    });

    var searchTimer;
    $('#filterSearch').on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            logsTable.ajax.reload();
        }, 400);
    });

    // ── Stats Update ──────────────────────────────────────────────
    function updateStats(data) {
        $('#statTotal').text(data.length);
        $('#statCheckIn').text(data.filter(r => r.punch_status === 'Check-In').length);
        $('#statCheckOut').text(data.filter(r => r.punch_status === 'Check-Out').length);
        $('#statBiometric').text(data.filter(r => r.method === 'Biometric').length);
    }

    // ── Export CSV ─────────────────────────────────────────────────
    $('#exportModal').on('show.bs.modal', function() {
        // Pre-fill from current filter
        $('#exportDateFrom').val($('#filterDate').val());
        $('#exportDateTo').val($('#filterDate').val());
        $('#exportUserType').val($('#filterUserType').val());
        $('#exportDevice').val($('#filterDevice').val());
    });

    $('#btnDoExport').click(function(e) {
        e.preventDefault();
        var params = $.param({
            date_from: $('#exportDateFrom').val(),
            date_to: $('#exportDateTo').val(),
            user_type: $('#exportUserType').val(),
            device_id: $('#exportDevice').val()
        });
        window.location.href = "{{ route('school.reports.attendance.live-log.export') }}?" + params;
        $('#exportModal').modal('hide');
    });

    // ── Tooltip init ──────────────────────────────────────────────
    $('body').tooltip({ selector: '.device-tooltip', placement: 'top' });
});
</script>
@endsection

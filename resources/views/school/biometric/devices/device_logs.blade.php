@extends('adminlte::page')

@section('title', 'Device Attendance Logs')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mb-0"><i class="fas fa-table mr-2"></i> Attendance Logs: {{ $device->name }}</h1>
        <a href="{{ route('school.biometric.devices.control_panel', $device->id) }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back to Control Panel
        </a>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-history mr-1"></i> Recent Logs (Last 1000)</h6>
            <div>
                <span class="badge badge-info mr-2 p-2" id="autoRefreshBadge">
                    <i class="fas fa-sync fa-spin mr-1"></i> Live — Auto-refreshing every 10s
                </span>
                <button class="btn btn-xs btn-outline-primary mr-1" id="manualRefreshBtn">
                    <i class="fas fa-sync"></i> Refresh Now
                </button>
                <a href="{{ route('school.biometric.devices.logs.export', $device->id) }}" class="btn btn-xs btn-success mr-1">
                    <i class="fas fa-file-excel mr-1"></i> Export Excel
                </a>
                <form action="{{ route('school.biometric.devices.logs.clear', $device->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('⚠️ Are you sure you want to permanently delete ALL logs for this device? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-xs btn-danger">
                        <i class="fas fa-trash-alt mr-1"></i> Clear All Logs
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" id="logsTable" width="100%">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th>Log ID</th>
                            <th>User ID (On Device)</th>
                            <th>Timestamp</th>
                            <th>Status</th>
                            <th>Verification</th>
                            <th>Raw Timestamp</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
<script>
    $(document).ready(function() {
        var logsTable = $('#logsTable').DataTable({
            ajax: {
                url: "{{ route('school.biometric.devices.logs.data', $device->id) }}",
                dataSrc: 'data'
            },
            columns: [
                { data: 'id' },
                { data: 'user_id' },
                { data: 'timestamp_formatted' },
                {
                    data: 'status',
                    render: function(data) {
                        if (data === 'Check-In') {
                            return '<span class="badge badge-success"><i class="fas fa-sign-in-alt mr-1"></i>' + data + '</span>';
                        }
                        return '<span class="badge badge-warning"><i class="fas fa-sign-out-alt mr-1"></i>' + data + '</span>';
                    }
                },
                {
                    data: 'verification_mode',
                    render: function(data) {
                        var icon = 'fa-question';
                        var color = 'secondary';
                        if (data === 'Fingerprint') { icon = 'fa-fingerprint'; color = 'primary'; }
                        else if (data === 'Face') { icon = 'fa-user-circle'; color = 'info'; }
                        else if (data === 'Card') { icon = 'fa-id-card'; color = 'dark'; }
                        return '<span class="badge badge-' + color + '"><i class="fas ' + icon + ' mr-1"></i>' + data + '</span>';
                    }
                },
                { data: 'timestamp_raw' }
            ],
            order: [[0, 'desc']],
            pageLength: 25,
            language: {
                emptyTable: '<div class="text-center py-3"><i class="fas fa-inbox fa-2x text-muted mb-2 d-block"></i>No logs received yet. Waiting for device data...</div>'
            }
        });

        // Auto-refresh every 10 seconds
        var autoRefreshInterval = setInterval(function() {
            logsTable.ajax.reload(null, false); // false = keep current page
        }, 10000);

        // Manual refresh button
        $('#manualRefreshBtn').click(function() {
            logsTable.ajax.reload(null, false);
            $(this).find('i').addClass('fa-spin');
            setTimeout(function() { $('#manualRefreshBtn i').removeClass('fa-spin'); }, 1000);
        });
    });
</script>
@endsection

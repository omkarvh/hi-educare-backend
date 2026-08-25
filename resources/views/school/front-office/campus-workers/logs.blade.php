@extends('adminlte::page')

@section('title', 'Worker In/Out Log')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'campus-workers'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-between align-items-end flex-wrap mb-3">
        <form method="GET" class="form-inline">
            <div class="form-group mr-2 mb-2">
                <label class="mr-2 text-muted small text-uppercase">Date</label>
                <input type="date" name="date" class="form-control" value="{{ $date }}" onchange="this.form.submit()">
            </div>
            <div class="form-group mb-2">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="on_campus" name="on_campus" value="1"
                           {{ $onCampus ? 'checked' : '' }} onchange="this.form.submit()">
                    <label class="custom-control-label" for="on_campus">Still on campus only</label>
                </div>
            </div>
        </form>

        <div class="mb-2">
            <a href="{{ route('school.front-office.campus-workers.index') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-hard-hat mr-1"></i> Back to register
            </a>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-4">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Came in</div>
                <div class="h4 mb-0">{{ $summary['total'] }}</div>
            </div>
        </div>
        <div class="col-4">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Still on campus</div>
                <div class="h4 mb-0 text-primary">{{ $summary['on_campus'] }}</div>
            </div>
        </div>
        <div class="col-4">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Total hours</div>
                <div class="h4 mb-0">{{ $summary['hours'] }}</div>
            </div>
        </div>
    </div>

    <table id="worker-logs-table" class="table tpl-table" style="width:100%;">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Badge</th>
                <th>Worker</th>
                <th>In</th>
                <th>Out</th>
                <th>On site</th>
                <th>Gate</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#worker-logs-table', {
        tplTitle: '<i class="fas fa-clipboard-list"></i> Worker In/Out — {{ \Carbon\Carbon::parse($date)->format("d M Y") }}',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.campus-workers.logs', array_filter(['date' => $date, 'on_campus' => $onCampus ? 1 : null])) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'code', name: 'worker.worker_code', className: 'text-nowrap' },
            { data: 'who', name: 'worker.name' },
            { data: 'in_time', name: 'in_at' },
            { data: 'out_time', name: 'out_at' },
            { data: 'duration', name: 'duration', orderable: false, searchable: false },
            { data: 'where', name: 'gate_name' }
        ],
        order: [],
        autoWidth: false,
        language: {
            searchPlaceholder: 'Search workers…',
            emptyTable: 'Nobody scanned in on this date.'
        }
    });
});
</script>
@endsection

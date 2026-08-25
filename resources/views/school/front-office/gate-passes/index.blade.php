@extends('adminlte::page')

@section('title', 'Gate Passes')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'gate-passes'])
    @include('school.partials._alerts')

    {{-- Today's board — the three numbers the front desk watches. --}}
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Awaiting approval</div>
                <div class="h4 mb-0">{{ $counts['pending'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Approved, not out</div>
                <div class="h4 mb-0">{{ $counts['approved'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Currently out</div>
                <div class="h4 mb-0 text-primary">{{ $counts['out'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Issued today</div>
                <div class="h4 mb-0">{{ $counts['today'] }}</div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <div class="btn-group btn-group-sm mb-2" role="group">
            <a href="{{ route('school.front-office.gate-passes.index', array_filter(['session' => $showAll ? 'all' : null])) }}"
               class="btn {{ $status ? 'tpl-btn-ghost' : 'tpl-btn-primary' }}">All</a>
            @foreach($statuses as $key => $label)
                <a href="{{ route('school.front-office.gate-passes.index', array_filter(['status' => $key, 'session' => $showAll ? 'all' : null])) }}"
                   class="btn {{ $status === $key ? 'tpl-btn-primary' : 'tpl-btn-ghost' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="mb-2">
            @if($showAll)
                <a href="{{ route('school.front-office.gate-passes.index', array_filter(['status' => $status])) }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
            @else
                <a href="{{ route('school.front-office.gate-passes.index', array_filter(['status' => $status, 'session' => 'all'])) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
            @endif
        </div>
    </div>

    <table id="gate-passes-table" class="table tpl-table" style="width:100%;">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Pass No</th>
                <th>Name</th>
                <th>Reason</th>
                <th>Out</th>
                <th>Back</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#gate-passes-table', {
        tplTitle: '<i class="fas fa-door-open"></i> Gate Pass Register {{ $showAll ? '— all sessions' : '— this session' }}',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.gate-passes.index', array_filter(['status' => $status, 'session' => $showAll ? 'all' : null])) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'pass_no', name: 'pass_no', className: 'text-nowrap' },
            { data: 'subject', name: 'subject', orderable: false },
            { data: 'reason_label', name: 'reason_label', orderable: false },
            { data: 'exit_expected_at', name: 'exit_expected_at' },
            { data: 'back_at', name: 'back_at', orderable: false, searchable: false },
            { data: 'status_chip', name: 'status', className: 'text-nowrap' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        order: [[1, 'desc']],
        autoWidth: false,
        language: {
            searchPlaceholder: 'Search passes…',
            emptyTable: 'No gate passes issued yet.'
        }
    });
});
</script>
@endsection

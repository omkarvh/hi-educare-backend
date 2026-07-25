@extends('adminlte::page')

@section('title', 'Visitor Book')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'visitor-logs'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-end mb-3">
        @if($showAll)
            <a href="{{ route('school.front-office.visitor-logs.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.front-office.visitor-logs.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
    </div>

    <table id="visitor-logs-table" class="table tpl-table" style="width:100%;">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Visitor Name</th>
                <th>Phone</th>
                <th>Purpose</th>
                <th>In-Time</th>
                <th>Out-Time</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#visitor-logs-table', {
        tplTitle: '<i class="fas fa-book"></i> All Visitor Logs {{ $showAll ? '— all sessions' : '— this session' }}',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.visitor-logs.index', $showAll ? ['session' => 'all'] : []) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'visitor_name', name: 'visitor_name' },
            { data: 'phone', name: 'phone', className: 'text-nowrap' },
            { data: 'purpose', name: 'purpose' },
            { data: 'in_time', name: 'in_time', className: 'text-nowrap' },
            { data: 'out_time', name: 'out_time', className: 'text-nowrap' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        autoWidth: false,
        language: { searchPlaceholder: 'Search visitors…' }
    });
});
</script>
@endsection

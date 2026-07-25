@extends('adminlte::page')

@section('title', 'Complaint Management')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'complaints'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-end mb-3">
        @if($showAll)
            <a href="{{ route('school.front-office.complaints.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.front-office.complaints.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
    </div>

    <table id="complaints-table" class="table tpl-table" style="width:100%;">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Complainant</th>
                <th>Type</th>
                <th>Date</th>
                <th>Assigned To</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#complaints-table', {
        tplTitle: '<i class="fas fa-exclamation-circle"></i> All Complaints {{ $showAll ? '— all sessions' : '— this session' }}',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.complaints.index', $showAll ? ['session' => 'all'] : []) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'complainant_name', name: 'complainant_name' },
            { data: 'type', name: 'type' },
            { data: 'complaint_date', name: 'complaint_date', className: 'text-nowrap' },
            { data: 'assigned', name: 'assigned', orderable: false, searchable: false },
            { data: 'status', name: 'status', className: 'text-center' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        autoWidth: false,
        language: { searchPlaceholder: 'Search complaints…' }
    });
});
</script>
@endsection

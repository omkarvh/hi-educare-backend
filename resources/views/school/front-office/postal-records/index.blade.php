@extends('adminlte::page')

@section('title', 'Postal Records')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'postal-records'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-end mb-3">
        @if($showAll)
            <a href="{{ route('school.front-office.postal-records.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.front-office.postal-records.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
    </div>

    <table id="postal-table" class="table tpl-table" style="width:100%;">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Type</th>
                <th>From</th>
                <th>To</th>
                <th>Reference No.</th>
                <th>Date</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#postal-table', {
        tplTitle: '<i class="fas fa-mail-bulk"></i> All Postal Records {{ $showAll ? '— all sessions' : '— this session' }}',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.postal-records.index', $showAll ? ['session' => 'all'] : []) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'type', name: 'type' },
            { data: 'from_name', name: 'from_name' },
            { data: 'to_name', name: 'to_name' },
            { data: 'reference_number', name: 'reference_number', className: 'text-nowrap' },
            { data: 'date', name: 'date', className: 'text-nowrap' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        autoWidth: false,
        language: { searchPlaceholder: 'Search postal records…' }
    });
});
</script>
@endsection

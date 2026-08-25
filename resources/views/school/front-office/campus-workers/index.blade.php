@extends('adminlte::page')

@section('title', 'Campus Workers')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'campus-workers'])
    @include('school.partials._alerts')

    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">On campus now</div>
                <div class="h4 mb-0 text-primary">{{ $counts['on_campus'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Cleared today</div>
                <div class="h4 mb-0 text-success">{{ $counts['active'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">Expired</div>
                <div class="h4 mb-0 text-danger">{{ $counts['expired'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <div class="tpl-card p-3">
                <div class="text-muted small text-uppercase">No police check</div>
                <div class="h4 mb-0 text-warning">{{ $counts['unverified'] }}</div>
            </div>
        </div>
    </div>

    <div class="btn-group btn-group-sm mb-3" role="group">
        @php
            $filters = [
                '' => 'All',
                'on_campus' => 'On campus now',
                'active' => 'Cleared today',
                'expiring' => 'Ending soon',
                'expired' => 'Expired',
                'unverified' => 'No police check',
                'blocked' => 'Blocked',
            ];
        @endphp
        @foreach($filters as $key => $label)
            <a href="{{ route('school.front-office.campus-workers.index', array_filter(['filter' => $key ?: null])) }}"
               class="btn {{ ($filter ?? '') === $key ? 'tpl-btn-primary' : 'tpl-btn-ghost' }}">{{ $label }}</a>
        @endforeach
    </div>

    <table id="workers-table" class="table tpl-table" style="width:100%;">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Badge No</th>
                <th>Worker</th>
                <th>Valid</th>
                <th>Police check</th>
                <th>State</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#workers-table', {
        tplTitle: '<i class="fas fa-hard-hat"></i> Campus Workers',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.campus-workers.index', array_filter(['filter' => $filter ?: null])) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'worker_code', name: 'worker_code', className: 'text-nowrap' },
            { data: 'person', name: 'name' },
            { data: 'validity', name: 'valid_to' },
            { data: 'verified', name: 'police_verified', className: 'text-nowrap' },
            { data: 'state', name: 'status', className: 'text-nowrap' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        order: [[1, 'desc']],
        autoWidth: false,
        language: {
            searchPlaceholder: 'Search workers…',
            emptyTable: 'No campus workers registered yet.'
        }
    });
});
</script>
@endsection

@extends('adminlte::page')

@section('title', 'Admission Enquiries')

@section('plugins.Datatables', true)

@section('content_header')
@stop

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'admission-enquiries'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-end mb-3">
        @if($showAll)
            <a href="{{ route('school.front-office.admission-enquiries.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.front-office.admission-enquiries.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
    </div>

    <table id="enquiries-table" class="table tpl-table" style="width:100%">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Student Name</th>
                <th>Parent Name</th>
                <th>Phone</th>
                <th>Enquiry Date</th>
                <th>Follow-up</th>
                <th>Payment Info</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
    </table>
@stop

@section('js')
<script>
$(function() {
    tplDataTable('#enquiries-table', {
        tplTitle: '<i class="fas fa-user-tie"></i> All Enquiries {{ $showAll ? '— all sessions' : '— this session' }}',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{!! route('school.front-office.admission-enquiries.index', $showAll ? ['session' => 'all'] : []) !!}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'student_name', name: 'student_name' },
            { data: 'parent_name', name: 'parent_name' },
            { data: 'phone', name: 'phone', className: 'text-nowrap' },
            { data: 'enquiry_date', name: 'enquiry_date', className: 'text-nowrap' },
            { data: 'follow_up_date', name: 'follow_up_date', className: 'text-nowrap' },
            { data: 'payment_status', name: 'payment_status', orderable: false, searchable: false, className: 'text-center' },
            { data: 'status', name: 'status', className: 'text-center' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        order: [[ 4, "desc" ]],
        lengthChange: true,
        autoWidth: false,
        language: {
            processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Loading...</span>',
            searchPlaceholder: 'Search enquiries…'
        }
    });
});
</script>
@stop

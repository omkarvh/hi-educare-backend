@extends('adminlte::page')

@section('title', 'Staff Directory')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'staff'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
    <div class="btn-group">
        <button type="button" class="btn tpl-btn-ghost dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-upload mr-1"></i> Bulk Upload
        </button>
        <div class="dropdown-menu dropdown-menu-right">
            <a class="dropdown-item" href="{{ route('school.staff.bulk-upload.create') }}"><i class="fas fa-file-csv mr-2 text-info"></i> Import Staff (CSV)</a>
            <a class="dropdown-item" href="{{ route('school.staff.bulk-photo-upload.create') }}"><i class="fas fa-camera mr-2 text-primary"></i> Upload Photos (ZIP)</a>
            <a class="dropdown-item" href="{{ route('school.staff.bulk-document-upload.create') }}"><i class="fas fa-file-alt mr-2 text-success"></i> Upload Documents (ZIP)</a>
        </div>
    </div>
</div>

<table id="staff-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Designation</th>
            <th>Phone</th>
            <th>Actions</th>
        </tr>
    </thead>
</table>
@stop

@section('js')
<script>
    $(function() {
        tplDataTable('#staff-table', {
            tplTitle: '<i class="fas fa-users"></i> All Staff',
            processing: true,
            serverSide: true,
            ajax: '{{ route('school.staff.index') }}',
            columns: [{
                    data: 'user.name',
                    name: 'user.name'
                },
                {
                    data: 'user.email',
                    name: 'user.email'
                },
                {
                    data: 'role',
                    name: 'role',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'designation',
                    name: 'designation'
                },
                {
                    data: 'phone',
                    name: 'phone'
                },
                {
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false
                }
            ],
            autoWidth: false,
            responsive: true,
            language: { searchPlaceholder: 'Search staff…' }
        });
    });
</script>
@endsection

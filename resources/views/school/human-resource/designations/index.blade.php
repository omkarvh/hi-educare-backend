@extends('adminlte::page')
@section('title', 'Manage Designations')
@section('plugins.Datatables', true)
@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'designations'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
    <h4 class="m-0 text-dark font-weight-bold">Designations</h4>
    <button class="btn tpl-btn-primary" data-toggle="modal" data-target="#createModal"><i class="fas fa-plus mr-1"></i> Add New Designation</button>
</div>

<table id="designations-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
</table>

{{-- Create Modal --}}
<x-adminlte-modal id="createModal" title="Add New Designation" theme="primary">
    <form action="{{ route('school.designations.store') }}" method="POST">
        @csrf
        <x-adminlte-input name="name" label="Designation Name" placeholder="e.g., Head of Department" required/>
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Designation</button>
    </form>
</x-adminlte-modal>

{{-- Edit Modal --}}
<x-adminlte-modal id="editModal" title="Edit Designation" theme="primary">
    <form id="editForm" method="POST">
        @csrf
        @method('PUT')
        <x-adminlte-input name="name" id="editName" label="Designation Name" placeholder="e.g., Head of Department" required/>
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Designation</button>
    </form>
</x-adminlte-modal>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#designations-table', {
        tplTitle: '<i class="fas fa-id-badge"></i> Designations',
        tplView: false,
        processing: true,
        serverSide: true,
        ajax: '{{ route('school.designations.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
            { data: 'name', name: 'name' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' },
        ],
        language: { searchPlaceholder: 'Search designations…' }
    });

    // Handle Edit button click
    $('#designations-table').on('click', '.edit-btn', function () {
        var id = $(this).data('id');
        var name = $(this).data('name');
        $('#editName').val(name);
        var url = '{{ route("school.designations.update", ":id") }}';
        url = url.replace(':id', id);
        $('#editForm').attr('action', url);
        $('#editModal').modal('show');
    });
});
</script>
@stop

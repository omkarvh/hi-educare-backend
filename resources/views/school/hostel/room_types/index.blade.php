@extends('adminlte::page')

@section('title', 'Manage Room Types')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.hostel.partials.header', ['activeTab' => 'room_types'])
@include('school.partials._alerts')

@php $currency = school_currency_symbol(Auth::user()->school ?? null); @endphp

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus mr-1"></i> Add New Room Type
    </button>
</div>

<table id="room-types-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Room Type Name</th>
            <th class="text-right">Fare</th>
            <th>Description</th>
            <th class="text-right" style="width: 110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($roomTypes as $type)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="rt-name">{{ $type->name }}</td>
            <td class="text-right text-nowrap rt-fare" data-order="{{ $type->fare }}">
                {{ $currency }}{{ number_format($type->fare, 2) }}
            </td>
            <td>{{ $type->description ?: '—' }}</td>
            <td class="text-right text-nowrap">
                <button type="button" class="tpl-icon-btn edit-btn" title="Edit room type"
                        data-action="{{ route('school.hostel.room-types.update', $type) }}"
                        data-type='@json($type)'>
                    <i class="fas fa-pen"></i>
                </button>
                <form action="{{ route('school.hostel.room-types.destroy', $type) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Are you sure you want to delete this room type?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete room type">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-bed mr-2"></i>Add New Room Type</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.hostel.room-types.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="e.g., AC, Non AC" required>
                    </div>
                    <div class="form-group">
                        <label for="fare">Fare <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                            <input type="number" step="0.01" min="0" name="fare" id="fare" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen mr-2"></i>Edit Room Type</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_fare">Fare <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                            <input type="number" step="0.01" min="0" id="edit_fare" name="fare" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="edit_description">Description</label>
                        <textarea id="edit_description" name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .rt-name { font-weight: 600; color: var(--tpl-text); }
    .rt-fare { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#room-types-table', {
        tplTitle: '<i class="fas fa-bed"></i> All Room Types',
        tplView: { key: 'school-hostel-room-types' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search room types…' }
    });

    // Delegated: DataTables detaches rows on other pages, so a direct bind
    // would only ever reach the rows visible when the page loaded.
    $(document).on('click', '.edit-btn', function() {
        var type = $(this).data('type');

        $('#editForm').attr('action', $(this).data('action'));
        $('#edit_name').val(type.name);
        $('#edit_fare').val(type.fare);
        $('#edit_description').val(type.description);

        $('#editModal').modal('show');
    });
});
</script>
@stop

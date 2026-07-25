@extends('adminlte::page')

@section('title', 'Manage Hostel Rooms')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.hostel.partials.header', ['activeTab' => 'rooms'])
@include('school.partials._alerts')

@php $roomCount = $hostels->sum(fn ($h) => $h->rooms->count()); @endphp

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus mr-1"></i> Add New Room
    </button>
</div>

<table id="rooms-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Hostel</th>
            <th>Room Number</th>
            <th>Room Type</th>
            <th class="text-center">Capacity</th>
            <th class="text-center">Occupied</th>
            <th class="text-right" style="width: 110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @php $i = 0; @endphp
        @foreach($hostels as $hostel)
            @foreach($hostel->rooms as $room)
                @php
                    $occupied = $room->allocations->count();
                    $tone = $occupied >= $room->capacity ? 'is-red' : ($occupied > 0 ? 'is-amber' : 'is-green');
                @endphp
                <tr>
                    <td class="tpl-td-num">{{ ++$i }}</td>
                    <td>{{ $hostel->name }}</td>
                    <td class="hr-number">{{ $room->room_number }}</td>
                    <td>
                        @if($room->roomType)
                            <span class="tpl-chip is-indigo">{{ $room->roomType->name }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $room->capacity }}</td>
                    <td class="text-center" data-order="{{ $occupied }}">
                        <span class="tpl-chip {{ $tone }}">{{ $occupied }} / {{ $room->capacity }}</span>
                    </td>
                    <td class="text-right text-nowrap">
                        <button type="button" class="tpl-icon-btn edit-btn" title="Edit room"
                                data-action="{{ route('school.hostel.rooms.update', $room) }}"
                                data-room='@json($room)'>
                            <i class="fas fa-pen"></i>
                        </button>
                        <form action="{{ route('school.hostel.rooms.destroy', $room) }}" method="POST" class="d-inline m-0"
                              onsubmit="return confirm('Are you sure you want to delete this room?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete room">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>

@if($roomCount === 0)
    {{-- Covers both "no hostels" and "hostels exist but none have rooms". --}}
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-door-open"></i></div>
            <div class="tpl-empty-title">No rooms yet</div>
            <div class="tpl-empty-sub mb-3">
                @if($hostels->isEmpty())
                    Create a hostel first, then add rooms to it.
                @else
                    Add the first room to get started.
                @endif
            </div>
            @if($hostels->isEmpty())
                <a href="{{ route('school.hostel.hostels.index') }}" class="btn tpl-btn-primary">
                    <i class="fas fa-building mr-1"></i> Manage Hostels
                </a>
            @else
                <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addModal">
                    <i class="fas fa-plus mr-1"></i> Add New Room
                </button>
            @endif
        </div>
    </div>
@endif

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-door-open mr-2"></i>Add New Room</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.hostel.rooms.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="hostel_id">Hostel <span class="text-danger">*</span></label>
                        <select name="hostel_id" id="hostel_id" class="form-control" required>
                            @foreach($hostels as $hostel)
                                <option value="{{ $hostel->id }}">{{ $hostel->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="room_type_id">Room Type <span class="text-danger">*</span></label>
                        <select name="room_type_id" id="room_type_id" class="form-control" required>
                            @foreach($roomTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group mb-0">
                            <label for="room_number">Room Number <span class="text-danger">*</span></label>
                            <input type="text" name="room_number" id="room_number" class="form-control" required>
                        </div>
                        <div class="col-6 form-group mb-0">
                            <label for="capacity">Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" id="capacity" class="form-control" required min="1">
                        </div>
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
                <h5 class="modal-title"><i class="fas fa-pen mr-2"></i>Edit Room</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_hostel_id">Hostel <span class="text-danger">*</span></label>
                        <select id="edit_hostel_id" name="hostel_id" class="form-control" required>
                            @foreach($hostels as $hostel)
                                <option value="{{ $hostel->id }}">{{ $hostel->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_room_type_id">Room Type <span class="text-danger">*</span></label>
                        <select id="edit_room_type_id" name="room_type_id" class="form-control" required>
                            @foreach($roomTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group mb-0">
                            <label for="edit_room_number">Room Number <span class="text-danger">*</span></label>
                            <input type="text" id="edit_room_number" name="room_number" class="form-control" required>
                        </div>
                        <div class="col-6 form-group mb-0">
                            <label for="edit_capacity">Capacity <span class="text-danger">*</span></label>
                            <input type="number" id="edit_capacity" name="capacity" class="form-control" required min="1">
                        </div>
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
    .hr-number { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#rooms-table', {
        tplTitle: '<i class="fas fa-door-open"></i> All Hostel Rooms',
        tplView: { key: 'school-hostel-rooms' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search rooms…' }
    });

    // Delegated: DataTables detaches rows on other pages, so a direct bind
    // would only ever reach the rows visible when the page loaded.
    $(document).on('click', '.edit-btn', function() {
        var room = $(this).data('room');

        $('#editForm').attr('action', $(this).data('action'));
        $('#edit_hostel_id').val(room.hostel_id);
        $('#edit_room_type_id').val(room.room_type_id);
        $('#edit_room_number').val(room.room_number);
        $('#edit_capacity').val(room.capacity);

        $('#editModal').modal('show');
    });
});
</script>
@stop

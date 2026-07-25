@extends('adminlte::page')

@section('title', 'Student Allocation')

@section('content')
@include('school.hostel.partials.header', ['activeTab' => 'allocations'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        {{ session('error') }}
    </div>
@endif
<div class="accordion" id="hostelAccordion">
    @forelse($hostels as $hostel)
        <div class="card">
            <div class="card-header" id="heading{{ $hostel->id }}">
                <h2 class="mb-0">
                    <button class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#collapse{{ $hostel->id }}">
                        {{ $hostel->name }} ({{ $hostel->type }})
                    </button>
                </h2>
            </div>

            <div id="collapse{{ $hostel->id }}" class="collapse {{ $loop->first ? 'show' : '' }}" data-parent="#hostelAccordion">
                <div class="card-body">
                    <div class="row">
                        @forelse($hostel->rooms as $room)
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100">
                                    <div class="card-header d-flex justify-content-between">
                                        <h5 class="card-title mb-0">Room: {{ $room->room_number }}</h5>
                                        <span class="badge badge-info">{{ $room->roomType?->name ?? 'N/A' }}</span>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Occupancy:</strong> {{ $room->allocations->count() }} / {{ $room->capacity }}</p>
                                        <ul class="list-group list-group-flush">
                                            @forelse($room->allocations as $allocation)
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    {{ $allocation->student?->first_name ?? 'Deleted' }} {{ $allocation->student?->last_name ?? 'Student' }}
                                                    <form action="{{ route('school.hostel.allocations.destroy', $allocation) }}" method="POST">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Remove this student?')">&times;</button>
                                                    </form>
                                                </li>
                                            @empty
                                                <li class="list-group-item text-muted">No students allocated.</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                    <div class="card-footer">
                                        @if($room->allocations->count() < $room->capacity)
                                            <button class="btn btn-success btn-sm allocate-btn" data-room-id="{{ $room->id }}">Allocate Student</button>
                                        @else
                                            <button class="btn btn-secondary btn-sm" disabled>Room Full</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12"><p>No rooms found in this hostel.</p></div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @empty
        <p>No hostels found. Please add hostels and rooms first.</p>
    @endforelse
</div>

<div class="modal fade" id="allocateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Allocate Student to Room</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <form action="{{ route('school.hostel.allocations.store') }}" method="POST">
                @csrf
                <input type="hidden" name="hostel_room_id" id="room_id_input">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Student <span class="text-danger">*</span></label>
                        <select name="student_id" id="student_search" class="form-control" style="width: 100%;" required></select>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Allocate</button></div>
            </form>
        </div>
    </div>
</div>
@stop

@push('js')
<script>
$(document).ready(function() {
    $('.allocate-btn').on('click', function() {
        var roomId = $(this).data('room-id');
        $('#room_id_input').val(roomId);
        $('#student_search').val(null).trigger('change'); // Clear previous selection
        $('#allocateModal').modal('show');
    });

    $('#student_search').select2({
        dropdownParent: $('#allocateModal'), // Important for search inside a modal
        placeholder: 'Search by Name or Admission No...',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route('school.hostel.allocations.search-students') }}',
            dataType: 'json',
            delay: 250,
            processResults: data => ({ results: data.results }),
        }
    });
});
</script>
@endpush
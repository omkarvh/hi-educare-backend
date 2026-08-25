@extends('adminlte::page')

@section('title', 'Manage Route: ' . $route->name)

{{-- Enable required plugins --}}
@section('plugins.Select2', true)

@php $currency = school_currency_symbol(Auth::user()->school ?? null); @endphp

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Manage Route: <span class="text-primary">{{ $route->name }}</span></h3>
        <small class="text-muted">
            Default fare {{ $currency }}{{ number_format($route->fare, 2) }}
            @if($route->vehicle) &middot; {{ $route->vehicle->vehicle_number }} @endif
        </small>
    </div>
    <div class="d-flex flex-wrap" style="gap:8px;">
        <a href="{{ route('school.transport.routes.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to Routes
        </a>
        <a href="{{ route('school.transport.fee-settings.edit') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-cog mr-1"></i> Fee Settings
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if($hasFees)
    <div class="tpl-banner is-warning mb-3">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Fee profile active:</strong> {{ $feeStudentCount }} {{ Str::plural('student', $feeStudentCount) }}
        already {{ $feeStudentCount == 1 ? 'has' : 'have' }} transport fees assigned for this route.
        Fare changes to stops will <strong>only</strong> affect newly assigned students.
    </div>
@endif

{{-- ── Timetable ──
     When this route actually runs. Without at least one schedule the driver app
     has no "today" list, so a driver pressing Start gets a trip with no route
     attached and nothing can be measured against a planned time. --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clock"></i> Timetable</h5>
        <div class="tpl-card-chips">
            <span class="tpl-chip {{ $route->schedules->count() ? 'is-green' : 'is-amber' }}">
                {{ $route->schedules->count() ?: 'No' }} run{{ $route->schedules->count() == 1 ? '' : 's' }} configured
            </span>
        </div>
    </div>

    @if($route->schedules->isEmpty())
        <div class="tpl-card-body pb-0">
            <div class="tpl-banner is-warning">
                <i class="fas fa-info-circle"></i>
                Add at least one run so drivers see this route in the app and late starts can be spotted.
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Run</th>
                        <th>Direction</th>
                        <th>Starts</th>
                        <th>Ends</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($route->schedules as $schedule)
                    <tr>
                        <td class="font-weight-bold">{{ $schedule->displayLabel() }}</td>
                        <td>{{ \App\Models\VehicleTrip::DIRECTIONS[$schedule->direction] ?? $schedule->direction }}</td>
                        <td>{{ \Carbon\Carbon::parse($schedule->start_time)->format('h:i A') }}</td>
                        <td>{{ $schedule->end_time ? \Carbon\Carbon::parse($schedule->end_time)->format('h:i A') : '—' }}</td>
                        <td>
                            @if(blank($schedule->days_of_week))
                                <span class="text-muted">Every working day</span>
                            @else
                                {{ collect($schedule->days_of_week)->map(fn ($d) => ucfirst($d))->implode(', ') }}
                            @endif
                        </td>
                        <td>
                            <span class="tpl-chip {{ $schedule->is_active ? 'is-green' : 'is-muted' }}">
                                {{ $schedule->is_active ? 'Active' : 'Paused' }}
                            </span>
                        </td>
                        <td class="text-right">
                            <form action="{{ route('school.transport.schedules.destroy', $schedule) }}" method="POST"
                                  onsubmit="return confirm('Remove this run? Past trips recorded against it are kept.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tpl-icon-btn is-danger" title="Remove run">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <form action="{{ route('school.transport.routes.schedules.store', $route) }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="form-group col-md-3">
                    <label>Run name</label>
                    <input type="text" name="label" class="form-control" placeholder="Morning Pickup" maxlength="60">
                </div>
                <div class="form-group col-md-2">
                    <label>Direction <span class="text-danger">*</span></label>
                    <select name="direction" class="form-control custom-select" required>
                        @foreach(\App\Models\VehicleTrip::DIRECTIONS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label>Starts at <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" class="form-control" required>
                </div>
                <div class="form-group col-md-2">
                    <label>Ends at</label>
                    <input type="time" name="end_time" class="form-control">
                </div>
                <div class="form-group col-md-3">
                    <label>Runs on</label>
                    <div class="d-flex flex-wrap" style="gap:10px;">
                        @foreach(\App\Models\TransportRouteSchedule::DAYS as $day)
                            <label class="mb-0" style="font-weight:400;font-size:12px;">
                                <input type="checkbox" name="days_of_week[]" value="{{ $day }}"> {{ ucfirst($day) }}
                            </label>
                        @endforeach
                    </div>
                    <small class="form-text text-muted">Leave all unticked for every working day.</small>
                </div>
            </div>
            <label class="mb-0" style="font-weight:400;font-size:13px;">
                <input type="checkbox" name="is_active" value="1" checked> Active
            </label>
            <label class="mb-0 ml-3" style="font-weight:400;font-size:13px;">
                <input type="checkbox" name="alerts_enabled" value="1" checked> Alert if not started on time
            </label>
        </div>
        <div class="tpl-card-foot text-right">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add run</button>
        </div>
    </form>
</div>

<div class="row">
    {{-- ── Stops ── --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover tpl-form h-100">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-map-marker-alt"></i> Manage Stops</h5>
            </div>

            <form action="{{ route('school.transport.routes.stops.store', $route) }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="rt-sub-head">Add New Stop</div>

                    <div class="form-group">
                        <label for="name">Stop Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" placeholder="e.g., Central Park Gate" required>
                        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label for="latitude">Latitude <span class="text-danger">*</span></label>
                            <input type="text" name="latitude" id="latitude" class="form-control @error('latitude') is-invalid @enderror"
                                   value="{{ old('latitude') }}" placeholder="e.g., 21.2514" required>
                            @error('latitude')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-6 form-group">
                            <label for="longitude">Longitude <span class="text-danger">*</span></label>
                            <input type="text" name="longitude" id="longitude" class="form-control @error('longitude') is-invalid @enderror"
                                   value="{{ old('longitude') }}" placeholder="e.g., 81.6296" required>
                            @error('longitude')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="fare">Stop Fare (Monthly) <span class="text-muted">(optional)</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                            <input type="number" name="fare" id="fare" step="0.01" min="0"
                                   class="form-control @error('fare') is-invalid @enderror" value="{{ old('fare', 0) }}">
                            @error('fare')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <small class="form-text text-muted">
                            Leave at 0 to use the route default of {{ $currency }}{{ number_format($route->fare, 2) }}.
                        </small>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group mb-0">
                            <label for="pickup_time">Pickup Time <span class="text-muted">(optional)</span></label>
                            <input type="time" name="pickup_time" id="pickup_time" class="form-control @error('pickup_time') is-invalid @enderror" value="{{ old('pickup_time') }}">
                            @error('pickup_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-6 form-group mb-0">
                            <label for="drop_time">Drop Time <span class="text-muted">(optional)</span></label>
                            <input type="time" name="drop_time" id="drop_time" class="form-control @error('drop_time') is-invalid @enderror" value="{{ old('drop_time') }}">
                            @error('drop_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add Stop</button>
                </div>
            </form>

            {{-- Existing stops --}}
            <div class="tpl-card-head border-top">
                <h6 class="rt-sub-head mb-0">Existing Stops</h6>
                <span class="tpl-chip is-muted">{{ $route->stops->count() }} {{ Str::plural('stop', $route->stops->count()) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Stop Name</th>
                            <th class="text-right">Fare</th>
                            <th>Pickup</th>
                            <th>Drop</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($route->stops()->orderBy('created_at')->get() as $stop)
                            {{-- A stop with no fee rows is simply absent from $stopFeeCounts. --}}
                            @php $stopFees = $stopFeeCounts[$stop->id] ?? 0; @endphp
                            <tr>
                                <td>
                                    <span class="rt-stop-name">{{ $stop->name }}</span>
                                    @if($stopFees > 0)
                                        <span class="tpl-chip is-amber ml-1" title="This stop has active fee assignments">
                                            <i class="fas fa-lock mr-1"></i>{{ $stopFees }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-right text-nowrap">
                                    @if($stop->fare > 0)
                                        {{ $currency }}{{ number_format($stop->fare, 2) }}
                                    @else
                                        <span class="text-muted" title="Route default">{{ $currency }}{{ number_format($route->fare, 2) }}</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $stop->pickup_time ? \Carbon\Carbon::parse($stop->pickup_time)->format('h:i A') : '—' }}</td>
                                <td class="text-nowrap">{{ $stop->drop_time ? \Carbon\Carbon::parse($stop->drop_time)->format('h:i A') : '—' }}</td>
                                <td class="text-right text-nowrap">
                                    <button type="button" class="tpl-icon-btn" title="Edit stop"
                                        data-toggle="modal" data-target="#editStopModal"
                                        data-action="{{ route('school.transport.stops.update', $stop) }}"
                                        data-name="{{ $stop->name }}"
                                        data-latitude="{{ $stop->latitude }}"
                                        data-longitude="{{ $stop->longitude }}"
                                        data-fare="{{ $stop->fare }}"
                                        data-pickup-time="{{ $stop->pickup_time }}"
                                        data-drop-time="{{ $stop->drop_time }}"
                                        data-has-fees="{{ $stopFees > 0 ? 'true' : 'false' }}">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form action="{{ route('school.transport.stops.destroy', $stop) }}" method="POST" class="d-inline m-0"
                                          onsubmit="return confirm('Delete this stop?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tpl-icon-btn is-danger"
                                            @if($stopFees > 0) disabled title="Cannot delete a stop with active fee assignments" @else title="Delete stop" @endif>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <div class="tpl-empty">
                                        <div class="tpl-empty-ico"><i class="fas fa-map-marker-alt"></i></div>
                                        <div class="tpl-empty-title">No stops yet</div>
                                        <div class="tpl-empty-sub">Add the first stop using the form above.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ── Students ── --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover tpl-form h-100">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-users"></i> Assign Students</h5>
            </div>

            <form action="{{ route('school.transport.routes.students.assign', $route) }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="rt-sub-head">Assign New Student</div>

                    <div class="form-group">
                        <label for="student_search">Select Student <span class="text-danger">*</span></label>
                        <select name="student_id" id="student_search" class="form-control" required></select>
                        <small class="form-text text-muted">Search by name or admission number. Only unassigned students are shown.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="route_stop_id">Assign to Stop <span class="text-danger">*</span></label>
                        <select name="route_stop_id" id="route_stop_id" class="form-control" required @if($route->stops->isEmpty()) disabled @endif>
                            <option value="">-- Select a Stop --</option>
                            @foreach($route->stops as $stop)
                                <option value="{{ $stop->id }}">{{ $stop->name }}</option>
                            @endforeach
                        </select>
                        @if($route->stops->isEmpty())
                            <small class="form-text text-danger">Add at least one stop before assigning students.</small>
                        @endif
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary" @if($route->stops->isEmpty()) disabled @endif>
                        <i class="fas fa-user-plus mr-1"></i> Assign Student
                    </button>
                </div>
            </form>

            {{-- Assigned students --}}
            <div class="tpl-card-head border-top">
                <h6 class="rt-sub-head mb-0">Assigned Students</h6>
                <span class="tpl-chip is-muted">
                    {{ $route->studentAssignments->count() }} {{ Str::plural('student', $route->studentAssignments->count()) }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Admission No</th>
                            <th>Student Name</th>
                            <th>Stop</th>
                            <th>Fee Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($route->studentAssignments as $assignment)
                            @php
                                $feeItemCount = $assignment->student->feeItems()
                                    ->where('student_fee_items.transport_route_id', $route->id)
                                    ->count();
                                $paidCount = $assignment->student->feeItems()
                                    ->where('student_fee_items.transport_route_id', $route->id)
                                    ->where('student_fee_items.paid_amount', '>', 0)
                                    ->count();
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ $assignment->student->admission_no }}</td>
                                <td class="rt-stop-name">{{ $assignment->student->full_name }}</td>
                                <td>{{ $assignment->stop->name ?? '—' }}</td>
                                <td class="text-nowrap">
                                    @if($feeItemCount > 0)
                                        <span class="tpl-chip is-green">{{ $feeItemCount }} {{ Str::plural('item', $feeItemCount) }}</span>
                                        @if($paidCount > 0)
                                            <span class="tpl-chip is-blue" title="Payment recorded"><i class="fas fa-check-double mr-1"></i>Paid</span>
                                        @endif
                                    @else
                                        <span class="tpl-chip is-muted">No fees</span>
                                    @endif
                                </td>
                                <td class="text-right text-nowrap">
                                    <form action="{{ route('school.transport.routes.students.unassign', $assignment) }}" method="POST" class="d-inline m-0"
                                          onsubmit="return confirm('Unassign this student from the route?{{ $paidCount > 0 ? ' This student has paid fees — unassignment may be blocked.' : '' }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tpl-icon-btn is-danger" title="Unassign student">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <div class="tpl-empty">
                                        <div class="tpl-empty-ico"><i class="fas fa-users"></i></div>
                                        <div class="tpl-empty-title">No students assigned</div>
                                        <div class="tpl-empty-sub">Assign students to this route using the form above.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Edit Stop modal --}}
<div class="modal fade" id="editStopModal" tabindex="-1" role="dialog" aria-labelledby="editStopModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title" id="editStopModalLabel"><i class="fas fa-map-marker-alt mr-2"></i>Edit Stop</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editStopForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name">Stop Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label for="edit_latitude">Latitude <span class="text-danger">*</span></label>
                            <input type="text" name="latitude" id="edit_latitude" class="form-control" required>
                        </div>
                        <div class="col-6 form-group">
                            <label for="edit_longitude">Longitude <span class="text-danger">*</span></label>
                            <input type="text" name="longitude" id="edit_longitude" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="edit_fare">Stop Fare (Monthly)</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                            <input type="number" name="fare" id="edit_fare" step="0.01" min="0" class="form-control">
                        </div>
                        <small class="form-text text-muted">Set to 0 to use the route default.</small>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group mb-0">
                            <label for="edit_pickup_time">Pickup Time</label>
                            <input type="time" name="pickup_time" id="edit_pickup_time" class="form-control">
                        </div>
                        <div class="col-6 form-group mb-0">
                            <label for="edit_drop_time">Drop Time</label>
                            <input type="time" name="drop_time" id="edit_drop_time" class="form-control">
                        </div>
                    </div>
                    <div id="editStopWarning" class="tpl-banner is-warning mt-3 d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .rt-sub-head { font-size: 13px; font-weight: 600; color: var(--tpl-text-2); margin-bottom: 12px; }
    .rt-stop-name { font-weight: 600; color: var(--tpl-text); }
    .border-top { border-top: 1px solid var(--tpl-divider); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Initialize Select2 for student search
    $('#student_search').select2({
        theme: 'bootstrap4',
        placeholder: 'Search by Name or Admission No...',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route('school.select2.students') }}',
            dataType: 'json',
            delay: 250,
            processResults: function (data) {
                return { results: data.results };
            },
            cache: true
        }
    });

    // Populate the edit modal when an edit button is clicked
    $('#editStopModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var action = button.data('action');
        var name = button.data('name');
        var latitude = button.data('latitude');
        var longitude = button.data('longitude');
        var fare = button.data('fare');
        var pickupTime = button.data('pickup-time') || '';
        var dropTime = button.data('drop-time') || '';
        var hasFees = button.data('has-fees');

        var modal = $(this);
        modal.find('form').attr('action', action);
        modal.find('#edit_name').val(name);
        modal.find('#edit_latitude').val(latitude);
        modal.find('#edit_longitude').val(longitude);
        modal.find('#edit_fare').val(fare);

        // Format time to HH:mm for HTML5 input compatibility
        if (pickupTime && pickupTime.includes(':')) {
            var pts = pickupTime.split(':');
            pickupTime = pts[0].padStart(2, '0') + ':' + pts[1].padStart(2, '0');
        }
        if (dropTime && dropTime.includes(':')) {
            var dts = dropTime.split(':');
            dropTime = dts[0].padStart(2, '0') + ':' + dts[1].padStart(2, '0');
        }

        modal.find('#edit_pickup_time').val(pickupTime);
        modal.find('#edit_drop_time').val(dropTime);

        var locked = (hasFees === 'true' || hasFees === true);
        modal.find('#editStopWarning')
            .toggleClass('d-none', false)
            .html(locked
                ? '<i class="fas fa-lock"></i> This stop is <strong>locked</strong> because students are already assigned with active fees. Editing is disabled.'
                : '<i class="fas fa-exclamation-triangle"></i> Changing the fare will not affect students already assigned to this stop.');
        modal.find('button[type="submit"]').prop('disabled', locked);
        // Only the visible fields — not the CSRF/method hidden inputs.
        modal.find('.modal-body input').prop('readonly', locked);
    });
});
</script>
@stop

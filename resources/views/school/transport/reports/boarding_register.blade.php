@extends('adminlte::page')

@section('title', 'Boarding Register')

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'boarding'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
    <div>
        <h5 class="mb-0">Boarding Register</h5>
        <small class="text-muted">Who the drivers recorded on the bus, run by run</small>
    </div>
    <div>
        <a href="{{ route('school.transport.reports.boarding.export', request()->query()) }}"
           class="btn btn-ts-outline">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
        <a href="{{ route('school.transport.tracking.timeline', ['date' => $date->toDateString()]) }}"
           class="btn btn-ts-outline">
            <i class="fas fa-map-marked-alt mr-1"></i> Trip Timeline
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="tpl-card mb-3">
    <div class="tpl-card-body">
        <form method="GET" action="{{ route('school.transport.reports.boarding') }}" class="form-row align-items-end">
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Date</label>
                <input type="date" name="date" class="form-control"
                       value="{{ $date->toDateString() }}">
            </div>
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Route</label>
                <select name="route_id" class="form-control">
                    <option value="">All routes</option>
                    @foreach($routes as $route)
                        <option value="{{ $route->id }}" @selected($selectedRoute == $route->id)>
                            {{ $route->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Vehicle</label>
                <select name="vehicle_id" class="form-control">
                    <option value="">All vehicles</option>
                    @foreach($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected($selectedVehicle == $vehicle->id)>
                            {{ $vehicle->vehicle_number }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <button type="submit" class="btn tpl-btn-primary btn-block">
                    <i class="fas fa-search mr-1"></i> View Register
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Headline counts --}}
<div class="row">
    @foreach([
        ['Runs', $totals['trips'], 'fa-route'],
        ['Students on board', $totals['boarded'], 'fa-user-check'],
        ['Marked absent by driver', $totals['absent'], 'fa-user-times'],
        ['Students recorded', $totals['students'], 'fa-users'],
    ] as [$label, $value, $icon])
        <div class="col-md-3 col-6 mb-3">
            <div class="tpl-card h-100">
                <div class="tpl-card-body d-flex align-items-center">
                    <span class="tpl-ico mr-3"><i class="fas {{ $icon }}"></i></span>
                    <div>
                        <div class="h4 mb-0">{{ $value }}</div>
                        <small class="text-muted">{{ $label }}</small>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- The attendance conversion.

     Deliberately on this page rather than in the attendance module: an admin
     should be looking at the evidence at the moment they decide to trust it.
     The panel states the limits BEFORE the button, because the one mistake
     worth preventing is assuming this covers the whole class. --}}
@if($preview['candidates'] > 0)
<div class="tpl-card mb-3">
    <div class="tpl-card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <div class="mr-3">
                <h5 class="mb-1"><i class="fas fa-user-check mr-1"></i> Use this as attendance</h5>
                <p class="text-muted mb-1">
                    For a day nobody took the register. Marks
                    <strong>{{ $preview['would_mark']->count() }}</strong> student(s)
                    <strong>Present</strong> on {{ $date->format('d M Y') }}.
                </p>
                <p class="small text-muted mb-0">
                    Only students who travel by bus appear here, so this can never complete a
                    class register on its own &mdash; it adds Present marks and nothing else.
                    It never marks anyone absent, and never changes a record a teacher
                    already saved.
                    @if($preview['already_marked'] > 0)
                        <br>{{ $preview['already_marked'] }} of them already have attendance for this date and will be left alone.
                    @endif
                    @if($preview['no_class'] > 0)
                        <br>{{ $preview['no_class'] }} have no current class and will be skipped.
                    @endif
                </p>
            </div>
            <form method="POST"
                  action="{{ route('school.transport.reports.boarding.to-attendance') }}"
                  onsubmit="return confirm('Mark {{ $preview['would_mark']->count() }} student(s) Present on {{ $date->format('d M Y') }} from bus boarding?\n\nNobody will be marked absent, and existing attendance will not be changed.');">
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <button type="submit" class="btn tpl-btn-accent"
                        @disabled($preview['would_mark']->isEmpty())>
                    <i class="fas fa-check mr-1"></i>
                    {{ $preview['would_mark']->isEmpty() ? 'Nothing left to mark' : 'Mark Present from boarding' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endif

{{-- The runs --}}
@forelse($trips as $trip)
    <div class="tpl-card mb-3">
        <div class="tpl-card-head d-flex flex-wrap align-items-center justify-content-between">
            <div>
                <strong>{{ $trip->schedule?->label ? ucfirst($trip->schedule->label) : 'Run' }}</strong>
                <span class="tpl-chip {{ $trip->direction === 'drop' ? 'is-muted' : 'is-green' }} ml-1">
                    {{ \App\Models\VehicleTrip::DIRECTIONS[$trip->direction] ?? $trip->direction }}
                </span>
                <div class="small text-muted mt-1">
                    {{ $trip->route?->name ?? 'Route not set' }}
                    &middot; {{ $trip->vehicle?->vehicle_number ?? '—' }}
                    &middot; {{ $trip->driver?->name ?? 'Driver not recorded' }}
                </div>
            </div>
            <div class="text-right small text-muted">
                @if($trip->started_at)
                    Started {{ \Illuminate\Support\Carbon::parse($trip->started_at)->format('H:i') }}
                @endif
                @if($trip->ended_at)
                    &middot; ended {{ \Illuminate\Support\Carbon::parse($trip->ended_at)->format('H:i') }}
                @else
                    &middot; <span class="tpl-chip is-amber">still open</span>
                @endif
            </div>
        </div>
        <div class="tpl-card-body p-0">
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Adm No</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Stop</th>
                            <th>Status</th>
                            <th class="text-right">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($trip->studentEvents as $event)
                        @php
                            $chip = match($event->status) {
                                'picked', 'dropped', 'dropped_elsewhere' => 'is-green',
                                'absent', 'no_show' => 'is-amber',
                                default => 'is-muted',
                            };
                            $session = $event->student?->currentSession;
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $event->student?->admission_no ?? '—' }}</td>
                            <td>{{ $event->student ? trim($event->student->first_name . ' ' . $event->student->last_name) : 'Student removed' }}</td>
                            <td class="text-muted">
                                {{ $session?->schoolClass?->name ?? '—' }}
                                @if($session?->section?->name) ({{ $session->section->name }}) @endif
                            </td>
                            <td class="text-muted">{{ $event->routeStop?->name ?? '—' }}</td>
                            <td>
                                <span class="tpl-chip {{ $chip }}">
                                    {{ \App\Models\TripStudentEvent::STATUSES[$event->status] ?? $event->status }}
                                </span>
                            </td>
                            <td class="text-right text-muted">
                                {{ $event->event_at ? \Illuminate\Support\Carbon::parse($event->event_at)->format('H:i') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                This run went out but the driver marked nobody. Boarding marks
                                need the driver app in <strong>full</strong> mode.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@empty
    <div class="tpl-card">
        <div class="tpl-card-body">
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-bus"></i></div>
                <div class="tpl-empty-title">No runs on {{ $date->format('d M Y') }}</div>
                <div class="tpl-empty-sub">
                    A run appears here once a driver starts a trip in the driver app.
                    If you expected one, check <a href="{{ route('school.transport.live.index') }}">Live Operations</a>.
                </div>
            </div>
        </div>
    </div>
@endforelse
@stop

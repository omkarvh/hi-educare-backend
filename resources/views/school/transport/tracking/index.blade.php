@extends('adminlte::page')

@section('title', 'Live Vehicle Tracking')

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'tracking'])
@include('school.partials._alerts')

{{-- Inlined, not @push('css'): @stack('css') sits in <head> and is captured
     before the body renders, so a push from here silently vanishes.
     Layout only — every colour comes from a tpl token. --}}
<style>
    .trk-num { width: 52px; color: var(--tpl-text-3); font-variant-numeric: tabular-nums; }
    .trk-reg { font-weight: 700; color: var(--tpl-text); }
    .trk-model { font-size: .8rem; color: var(--tpl-text-3); }
</style>

<div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
    <div>
        <h5 class="mb-0">Select a vehicle to track</h5>
        <small class="text-muted">Only buses with tracking switched on appear here</small>
    </div>
    <a href="{{ route('school.transport.tracking.timeline') }}" class="btn tpl-btn-primary">
        <i class="fas fa-route mr-1"></i> Trip Timeline
    </a>
</div>

<div class="tpl-card">
    <div class="tpl-card-body p-0">
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th class="trk-num">#</th>
                        <th>Bus</th>
                        <th>Driver</th>
                        <th>Reporting</th>
                        <th>Trip</th>
                        <th class="text-right">Track</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($vehicles as $vehicle)
                    @php
                        $ping = $lastPings->get($vehicle->id);

                        // Minutes since the last position. Derived here rather
                        // than trusted from the row: a bus that has NEVER
                        // reported and one that stopped reporting an hour ago
                        // are different problems and must not both read as
                        // "no data".
                        $ageMinutes = $ping?->recorded_at
                            ? (int) $ping->recorded_at->diffInMinutes(now())
                            : null;

                        [$tone, $statusLabel] = match (true) {
                            $ping === null     => ['is-muted', 'Never reported'],
                            $ageMinutes <= 10  => ['is-green', 'Live'],
                            $ageMinutes < 1440 => ['is-amber', $ageMinutes . 'm ago'],
                            default            => ['is-muted', $ping->recorded_at->diffForHumans(null, true) . ' ago'],
                        };

                        // Prefer the assigned driver record; vehicles.driver_name
                        // is the legacy free-text field, kept only as a fallback.
                        $driverName = $vehicle->drivers->first()?->name ?: $vehicle->driver_name;
                    @endphp
                    <tr>
                        <td class="trk-num">{{ $loop->iteration }}</td>
                        <td>
                            <div class="trk-reg">{{ $vehicle->vehicle_number }}</div>
                            <div class="trk-model">{{ $vehicle->model ?: 'Model not set' }}</div>
                        </td>
                        <td class="text-muted">{{ $driverName ?: 'No driver assigned' }}</td>
                        <td>
                            <span class="tpl-chip {{ $tone }}">
                                @if($ping && $ageMinutes <= 10)
                                    <i class="fas fa-circle mr-1" style="font-size:.5rem; vertical-align:middle;"></i>
                                @endif
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td>
                            @if($vehicle->is_trip_active)
                                <span class="tpl-chip is-blue">On a trip</span>
                            @else
                                <span class="text-muted">&mdash;</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('school.transport.tracking.show', $vehicle) }}"
                               class="btn btn-sm tpl-btn-ghost">
                                <i class="fas fa-map-marker-alt mr-1"></i> Track
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-0">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-satellite-dish"></i></div>
                                <div class="tpl-empty-title">No buses have tracking switched on</div>
                                <div class="tpl-empty-sub">
                                    Open a bus under <strong>Manage Vehicles</strong> and enable
                                    <strong>tracking</strong>. A hardware GPS unit also needs an API
                                    token; a driver signing in with a Driver ID does not.
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

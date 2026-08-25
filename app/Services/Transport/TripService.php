<?php

namespace App\Services\Transport;

use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\TransportRouteSchedule;
use App\Models\Vehicle;
use App\Models\VehicleTrip;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Trip lifecycle.
 *
 * The single place that opens and closes a vehicle_trips row, so the driver
 * app, the admin panel and (later) the auto-start geofence cannot drift apart
 * on what "a trip" means.
 */
class TripService
{
    /**
     * Schedules a bus is due to run on a date, in running order.
     *
     * A schedule can point at a vehicle directly (an override) or inherit the
     * one on its route, so both are matched.
     */
    public function schedulesForVehicle(Vehicle $vehicle, Carbon $date): Collection
    {
        $routeIds = TransportRoute::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->id)
            ->pluck('id');

        return TransportRouteSchedule::withoutGlobalScopes()
            ->with('route')
            ->where('school_id', $vehicle->school_id)
            ->where('is_active', true)
            ->where(function ($q) use ($routeIds, $vehicle) {
                $q->whereIn('transport_route_id', $routeIds)
                    ->orWhere('vehicle_id', $vehicle->id);
            })
            ->orderBy('start_time')
            ->get()
            // Filter days in PHP: days_of_week is JSON and "empty means every
            // day", which is awkward and dialect-specific to express in SQL.
            ->filter(fn (TransportRouteSchedule $s) => $s->runsOn($date))
            ->values();
    }

    /**
     * The schedule a driver pressing "Start" most likely means.
     *
     * §2.1: no route picker unless there is REAL ambiguity. With one candidate
     * we pick it silently; with several we choose the one whose start time is
     * nearest to now, which is right far more often than not and is always
     * overridable by passing an explicit schedule_id.
     *
     * Returns null when the bus has no schedules at all — a trip is still
     * created, just without a route. Tracking must never depend on a school
     * having filled in a timetable.
     */
    public function guessSchedule(Vehicle $vehicle, Carbon $now): ?TransportRouteSchedule
    {
        $schedules = $this->schedulesForVehicle($vehicle, $now);

        if ($schedules->isEmpty()) {
            return null;
        }

        if ($schedules->count() === 1) {
            return $schedules->first();
        }

        return $schedules->sortBy(function (TransportRouteSchedule $schedule) use ($now) {
            $start = Carbon::parse($schedule->start_time)->setDateFrom($now);

            return abs($now->diffInMinutes($start, false));
        })->first();
    }

    /** The occurrence of a schedule's start time nearest to [$now]. */
    protected function plannedStart(TransportRouteSchedule $schedule, Carbon $now): Carbon
    {
        $planned = Carbon::parse($schedule->start_time)->setDateFrom($now);

        if ($planned->diffInMinutes($now, false) < -720) {
            $planned->subDay();
        }

        return $planned;
    }

    /**
     * The vehicle's route when it has exactly one.
     *
     * Returns null when the bus serves several: guessing between them would
     * attach the wrong students to the trip, and a manifest naming the wrong
     * children is worse than no manifest at all.
     */
    protected function soleRouteId(Vehicle $vehicle): ?int
    {
        $routeIds = TransportRoute::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->id)
            ->pluck('id');

        return $routeIds->count() === 1 ? (int) $routeIds->first() : null;
    }

    /** The bus's currently open trip, if any. */
    public function openTrip(Vehicle $vehicle): ?VehicleTrip
    {
        return VehicleTrip::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->id)
            ->open()
            ->latest('started_at')
            ->first();
    }

    /**
     * Open a trip.
     *
     * Idempotent by design: if the bus already has an open trip, that trip is
     * returned rather than a second one being created. A driver double-tapping
     * Start on a slow connection must not produce two overlapping trips, since
     * every ping afterwards would have to guess which one it belonged to.
     */
    public function start(
        Vehicle $vehicle,
        ?TransportDriver $driver = null,
        ?TransportRouteSchedule $schedule = null,
        array $context = []
    ): VehicleTrip {
        if ($existing = $this->openTrip($vehicle)) {
            return $existing;
        }

        $now = now();
        $schedule ??= $this->guessSchedule($vehicle, $now);

        // Nearest occurrence, not "today at start_time". A driver starting a
        // 23:50 run at 23:55 must read as 5 minutes late, not 23h55m early —
        // and the same expression just after midnight would otherwise invert the
        // sign of every delay. See AdherenceService::plannedStartFor().
        $plannedStart = $schedule ? $this->plannedStart($schedule, $now) : null;

        // No schedule is a normal state — plenty of schools track buses without
        // ever building a timetable. Fall back to the vehicle's route when
        // there is exactly one, so the trip still knows which stops and students
        // it covers. Without this, "no timetable" would silently mean "no
        // manifest, ever", which is a miserable way to fail.
        $routeId = $schedule?->transport_route_id ?? $this->soleRouteId($vehicle);

        $trip = new VehicleTrip([
            'vehicle_id' => $vehicle->id,
            'transport_route_id' => $routeId,
            'transport_route_schedule_id' => $schedule?->id,
            'transport_driver_id' => $driver?->id,
            // The RUN's date, not the wall-clock date: a 23:50 run started at
            // 00:05 belongs to the previous day, and the adherence scan dates it
            // the same way. If these two disagree, a started trip is invisible
            // to the scan and the driver gets chased for a run they are already
            // driving.
            'trip_date' => ($plannedStart ?? $now)->toDateString(),
            'direction' => $schedule?->direction ?? VehicleTrip::DIRECTION_PICKUP,
            'status' => VehicleTrip::STATUS_IN_PROGRESS,
            'started_at' => $now,
            'start_odometer' => $context['odometer'] ?? null,
            'start_lat' => $context['lat'] ?? null,
            'start_lng' => $context['lng'] ?? null,
            'planned_start_time' => $schedule?->start_time,
            'delay_minutes' => $plannedStart ? (int) round($plannedStart->diffInMinutes($now, false)) : null,
            'started_by' => $context['started_by'] ?? 'driver',
        ]);

        // school_id is set explicitly rather than left to BelongsToSchool: the
        // driver API authenticates as a TransportDriver, not a User, so the
        // trait's creating() hook has no school to copy.
        $trip->school_id = $vehicle->school_id;
        $trip->save();

        $vehicle->forceFill(['is_trip_active' => true])->save();

        // Record a late start against the schedule so the punctuality report can
        // distinguish "started, but 20 minutes late" from "started on time" and
        // from "never started at all" (§7 Layer 7).
        if ($schedule && $trip->delay_minutes !== null && $trip->delay_minutes > (int) $schedule->grace_minutes) {
            \App\Models\TripAdherenceEvent::withoutGlobalScopes()->updateOrCreate(
                [
                    'school_id' => $vehicle->school_id,
                    'transport_route_schedule_id' => $schedule->id,
                    'trip_date' => $trip->trip_date,
                    'stage' => 'late_start',
                ],
                [
                    'vehicle_trip_id' => $trip->id,
                    'transport_driver_id' => $driver?->id,
                    'type' => \App\Models\TripAdherenceEvent::TYPE_LATE_START,
                    'offset_minutes' => $trip->delay_minutes,
                    'channel' => 'system',
                ]
            );
        }

        return $trip;
    }

    /**
     * Close a trip and compute its summary.
     *
     * Distance prefers the odometer when both readings are present — a hand
     * entered odometer beats a GPS trail that may have gaps where the phone
     * lost signal or was killed by the OS.
     */
    public function end(VehicleTrip $trip, array $context = []): VehicleTrip
    {
        $now = now();
        $summary = $trip->summariseFromPings();

        $endOdometer = $context['odometer'] ?? null;
        $distance = $summary['distance_km'];

        if ($endOdometer !== null && $trip->start_odometer !== null && $endOdometer >= $trip->start_odometer) {
            $distance = round($endOdometer - $trip->start_odometer, 2);
        }

        $trip->forceFill([
            'status' => $context['status'] ?? VehicleTrip::STATUS_COMPLETED,
            'ended_at' => $now,
            'end_odometer' => $endOdometer,
            'end_lat' => $context['lat'] ?? null,
            'end_lng' => $context['lng'] ?? null,
            'distance_km' => $distance,
            'max_speed' => $summary['max_speed'],
            'avg_speed' => $summary['avg_speed'],
            'closed_by' => $context['closed_by'] ?? 'driver',
        ])->save();

        // Only clear the flag when nothing else is running on this bus, so
        // closing one trip cannot mark a genuinely moving bus as idle.
        $vehicle = Vehicle::withoutGlobalScopes()->find($trip->vehicle_id);

        if ($vehicle && ! $this->openTrip($vehicle)) {
            $vehicle->forceFill(['is_trip_active' => false])->save();
        }

        return $trip;
    }
}

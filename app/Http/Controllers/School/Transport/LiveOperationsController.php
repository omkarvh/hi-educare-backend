<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportRouteSchedule;
use App\Models\TripIncident;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use App\Models\VehicleTrip;
use App\Services\Transport\AdherenceService;
use App\Services\Transport\TripService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Live Operations — today's runs at a glance.
 *
 * The page a transport manager keeps open all morning: which buses are out,
 * which are late, which have gone quiet. Answers the question the old panel
 * could not even ask, because "a trip" did not exist as a record.
 */
class LiveOperationsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('transport.manage');

        return view('school.transport.live.index', [
            'date' => $request->get('date', now()->toDateString()),
        ]);
    }

    /**
     * Poll target for the console. Returns everything the page renders so the
     * front end never has to stitch several endpoints together.
     */
    public function data(Request $request, TripService $trips, AdherenceService $adherenceService)
    {
        Gate::authorize('transport.manage');

        $schoolId = auth()->user()->school_id;
        $tz = auth()->user()->school?->timezone ?: config('app.timezone');
        $date = $request->get('date', now($tz)->toDateString());
        $isToday = $date === now($tz)->toDateString();

        // school_id must be in the select list: schedulesForVehicle() reads
        // $vehicle->school_id, and a partial select silently makes it null —
        // which quietly returns zero schedules rather than failing loudly.
        $vehicles = Vehicle::where('school_id', $schoolId)
            ->orderBy('vehicle_number')
            ->get(['id', 'school_id', 'vehicle_number', 'tracking_enabled', 'is_trip_active']);

        $tripsToday = VehicleTrip::where('school_id', $schoolId)
            ->whereDate('trip_date', $date)
            ->with(['route:id,name', 'driver:id,name,phone', 'schedule:id,label,direction,start_time'])
            ->orderBy('started_at')
            ->get();

        // Last known ping per bus, in one query rather than one per vehicle.
        $lastPings = VehicleTracking::whereIn('vehicle_id', $vehicles->pluck('id'))
            ->whereIn('id', function ($q) use ($vehicles) {
                $q->selectRaw('MAX(id)')
                    ->from('vehicle_trackings')
                    ->whereIn('vehicle_id', $vehicles->pluck('id')->all())
                    ->groupBy('vehicle_id');
            })
            ->get()
            ->keyBy('vehicle_id');

        $rows = $vehicles->map(function ($vehicle) use ($tripsToday, $lastPings, $isToday) {
            $vehicleTrips = $tripsToday->where('vehicle_id', $vehicle->id);
            $active = $vehicleTrips->firstWhere('status', VehicleTrip::STATUS_IN_PROGRESS);
            $ping = $lastPings->get($vehicle->id);

            // Only meaningful for today — a historic date has no "minutes ago".
            $pingAge = ($isToday && $ping?->recorded_at)
                ? (int) $ping->recorded_at->diffInMinutes(now())
                : null;

            return [
                'vehicle_id' => $vehicle->id,
                'vehicle_number' => $vehicle->vehicle_number,
                'tracking_enabled' => (bool) $vehicle->tracking_enabled,
                'active_trip' => $active ? $this->tripRow($active) : null,
                'trips' => $vehicleTrips->map(fn ($t) => $this->tripRow($t))->values(),
                'last_ping_minutes' => $pingAge,
                // A bus flagged active whose last ping is old is the exact
                // signature of a killed background service (§7 Layer 5).
                'is_silent' => $active !== null && ($pingAge === null || $pingAge > 10),
            ];
        })->values();

        // Runs due today that no trip has been started for — the case §7 alarms
        // and escalates on. Declines are folded in here so "nobody started it"
        // and "the driver told us the clutch went" never look the same.
        $notStarted = [];
        if ($isToday) {
            $startedScheduleIds = $tripsToday->pluck('transport_route_schedule_id')->filter()->all();

            $adherence = \App\Models\TripAdherenceEvent::where('school_id', $schoolId)
                ->whereDate('trip_date', $date)
                ->get()
                ->groupBy('transport_route_schedule_id');

            foreach ($vehicles as $vehicle) {
                foreach ($trips->schedulesForVehicle($vehicle, now()) as $schedule) {
                    if (in_array($schedule->id, $startedScheduleIds, true)) {
                        continue;
                    }

                    // Resolve the run's own date exactly as the scan does.
                    // `Carbon::parse($start_time)->setDateFrom(now())` — which
                    // this used to do — puts a 23:50 run almost a full day in
                    // the future when read just after midnight, so the console
                    // showed it as not-yet-due while the ladder was already
                    // escalating it. See the plan's §0.5.
                    $planned = $adherenceService->plannedStartFor($schedule, now($tz), $tz);
                    $events = $adherence->get($schedule->id, collect());
                    $declined = $events->firstWhere('type', \App\Models\TripAdherenceEvent::TYPE_DECLINED);

                    $notStarted[] = [
                        'schedule_id' => $schedule->id,
                        'vehicle_number' => $vehicle->vehicle_number,
                        'label' => $schedule->displayLabel(),
                        'route_name' => $schedule->route?->name,
                        'planned_start_time' => $planned->format('h:i A'),
                        'overdue_minutes' => $planned->isPast() ? (int) $planned->diffInMinutes(now()) : null,
                        'declined_reason' => $declined
                            ? str_replace('_', ' ', (string) ($declined->meta['reason'] ?? 'not running'))
                            : null,
                        'declined_note' => $declined->meta['note'] ?? null,
                        // How far up the ladder this run has already gone, so the
                        // office can see the school was told before they ask why
                        // nobody warned them.
                        'escalated_to' => $events->whereIn('stage', ['manager', 'admin'])->pluck('stage')->last(),
                        'alerts_enabled' => (bool) $schedule->alerts_enabled,
                    ];
                }
            }
        }

        // Incidents for the day, unresolved ones first. An SOS has to be the
        // loudest thing on this page — it outranks a late run by a distance.
        $incidents = TripIncident::where('school_id', $schoolId)
            ->whereDate('reported_at', $date)
            ->with(['vehicle:id,vehicle_number', 'driver:id,name,phone'])
            ->orderByRaw('resolved_at IS NOT NULL')
            ->orderByDesc('reported_at')
            ->limit(50)
            ->get()
            ->map(fn (TripIncident $i) => [
                'id' => $i->id,
                'type' => $i->type,
                'label' => $i->label(),
                'severity' => $i->severity,
                'is_sos' => $i->isSos(),
                'vehicle_number' => $i->vehicle?->vehicle_number,
                'driver_name' => $i->driver?->name,
                'driver_phone' => $i->driver?->phone,
                'note' => $i->note,
                'lat' => $i->lat !== null ? (float) $i->lat : null,
                'lng' => $i->lng !== null ? (float) $i->lng : null,
                'reported_at' => $i->reported_at?->format('h:i A'),
                'acknowledged_at' => $i->acknowledged_at?->format('h:i A'),
                'resolved_at' => $i->resolved_at?->format('h:i A'),
            ])
            ->values();

        return response()->json([
            'date' => $date,
            'is_today' => $isToday,
            'rows' => $rows,
            'not_started' => $notStarted,
            'incidents' => $incidents,
            'summary' => [
                'buses' => $vehicles->count(),
                'running' => $rows->where('active_trip', '!=', null)->count(),
                'completed' => $tripsToday->where('status', VehicleTrip::STATUS_COMPLETED)->count(),
                'silent' => $rows->where('is_silent', true)->count(),
                // A declined run is accounted for, not missing — counting it as
                // "not started" would cry wolf and train the office to ignore
                // the banner that matters.
                'not_started' => count(array_filter($notStarted, fn ($r) => $r['declined_reason'] === null)),
                'declined' => count(array_filter($notStarted, fn ($r) => $r['declined_reason'] !== null)),
                'open_incidents' => $incidents->whereNull('resolved_at')->count(),
                'sos' => $incidents->where('is_sos', true)->whereNull('resolved_at')->count(),
            ],
        ]);
    }

    /**
     * "Seen it" / "dealt with it".
     *
     * Acknowledging is separate from resolving because they answer different
     * questions: the driver needs to know a human has read the SOS *now*, while
     * whether the bus is back on the road is a different fact that may be an
     * hour away.
     */
    public function updateIncident(Request $request, TripIncident $incident)
    {
        Gate::authorize('transport.manage');

        abort_unless($incident->school_id === auth()->user()->school_id, 404);

        $action = $request->validate([
            'action' => 'required|in:acknowledge,resolve,reopen',
        ])['action'];

        match ($action) {
            'acknowledge' => $incident->forceFill([
                'acknowledged_at' => $incident->acknowledged_at ?? now(),
                'acknowledged_by' => auth()->id(),
            ])->save(),
            'resolve' => $incident->forceFill([
                // Resolving without an explicit acknowledge still records that
                // somebody saw it — otherwise the audit trail has a hole where
                // the fastest responders are.
                'acknowledged_at' => $incident->acknowledged_at ?? now(),
                'acknowledged_by' => $incident->acknowledged_by ?? auth()->id(),
                'resolved_at' => now(),
            ])->save(),
            'reopen' => $incident->forceFill(['resolved_at' => null])->save(),
        };

        return response()->json(['status' => 'success']);
    }

    protected function tripRow(VehicleTrip $trip): array
    {
        return [
            'id' => $trip->id,
            'status' => $trip->status,
            'direction' => $trip->direction,
            'label' => $trip->schedule?->label ?: ucfirst($trip->direction),
            'route_name' => $trip->route?->name,
            'driver_name' => $trip->driver?->name,
            'driver_phone' => $trip->driver?->phone,
            'started_at' => $trip->started_at?->format('h:i A'),
            'ended_at' => $trip->ended_at?->format('h:i A'),
            'delay_minutes' => $trip->delay_minutes,
            'distance_km' => $trip->distance_km !== null ? (float) $trip->distance_km : null,
            'started_by' => $trip->started_by,
        ];
    }
}

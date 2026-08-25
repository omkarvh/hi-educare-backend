<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverDevice;
use App\Models\School;
use App\Models\TransportRouteSchedule;
use App\Models\TripAdherenceEvent;
use App\Models\Vehicle;
use App\Services\Transport\AdherenceService;
use App\Services\Transport\TripService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Everything the app needs to nag its own driver (§7).
 *
 * The server ladder is a backstop, not the primary alarm: a phone in a dead
 * zone still has to ring at 06:45. So the app is given the next week of
 * schedules up front and registers real OS alarms locally; these endpoints keep
 * that local copy honest and report back what actually happened.
 */
class DriverAdherenceController extends Controller
{
    public function __construct(
        protected AdherenceService $adherence,
        protected TripService $trips
    ) {
    }

    /**
     * The next 7 days of runs, plus the days the school is closed.
     *
     * Sent a week ahead on purpose: a phone that is offline all week must still
     * ring on time every morning, which means the alarms have to already be
     * registered with the OS before the signal goes.
     */
    public function upcoming(Request $request)
    {
        $driver = $request->user();
        $vehicle = $driver->vehicle_id ? Vehicle::withoutGlobalScopes()->find($driver->vehicle_id) : null;

        if (! $vehicle) {
            return response()->json([
                'status' => 'success',
                'data' => ['days' => [], 'message' => 'No bus assigned yet.'],
            ]);
        }

        $school = School::find($driver->school_id);
        $tz = $school?->timezone ?: config('app.timezone');
        $start = Carbon::now($tz)->startOfDay();

        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $operates = $school ? $this->adherence->schoolOperatesOn($school, $date) : true;

            $runs = [];

            if ($operates) {
                foreach ($this->trips->schedulesForVehicle($vehicle, $date) as $schedule) {
                    $runs[] = [
                        'schedule_id' => $schedule->id,
                        'label' => $schedule->displayLabel(),
                        'direction' => $schedule->direction,
                        'route_name' => $schedule->route?->name,
                        'start_time' => Carbon::parse($schedule->start_time)->format('H:i'),
                        'end_time' => $schedule->end_time ? Carbon::parse($schedule->end_time)->format('H:i') : null,
                        'grace_minutes' => (int) $schedule->grace_minutes,
                        // The app must not ring for a run the school has
                        // silenced, nor for one already declined today.
                        'alerts_enabled' => (bool) $schedule->alerts_enabled,
                        'declined' => $this->adherence->isDeclined($schedule, $date->toDateString()),
                    ];
                }
            }

            $days[] = [
                'date' => $date->toDateString(),
                'school_open' => $operates,
                'runs' => $runs,
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => ['timezone' => $tz, 'days' => $days],
        ]);
    }

    /**
     * "I can't run this trip."
     *
     * The single most valuable thing on this screen: it separates *forgot* from
     * *not running today*, which nothing in the system could tell apart before.
     * Stops the local alarm, stops the server ladder, and tells the school —
     * all from one tap, so a driver on leave has no reason to just ignore it.
     */
    public function decline(Request $request, int $scheduleId)
    {
        $driver = $request->user();

        $data = $request->validate([
            'reason' => ['required', Rule::in(['on_leave', 'vehicle_breakdown', 'route_cancelled', 'substitute_driver', 'other'])],
            'note' => 'nullable|string|max:255',
            'trip_date' => 'nullable|date',
        ]);

        $schedule = TransportRouteSchedule::withoutGlobalScopes()
            ->where('school_id', $driver->school_id)
            ->find($scheduleId);

        if (! $schedule) {
            return response()->json(['status' => 'error', 'message' => 'Run not found.'], 404);
        }

        $school = School::find($driver->school_id);
        $tz = $school?->timezone ?: config('app.timezone');

        // The run's own date, resolved exactly as the scan resolves it — a
        // decline dated "today" for a run the scan considers yesterday's would
        // be ignored and the driver chased anyway.
        $date = isset($data['trip_date'])
            ? Carbon::parse($data['trip_date'], $tz)->toDateString()
            : $this->adherence->plannedStartFor($schedule, Carbon::now($tz), $tz)->toDateString();

        // updateOrCreate: declining twice (or re-sending a queued decline from
        // the offline outbox) must not fail on the unique stage index.
        TripAdherenceEvent::withoutGlobalScopes()->updateOrCreate(
            [
                'school_id' => $driver->school_id,
                'transport_route_schedule_id' => $schedule->id,
                'trip_date' => $date,
                'stage' => TripAdherenceEvent::STAGE_DECLINED,
            ],
            [
                'transport_driver_id' => $driver->id,
                'type' => TripAdherenceEvent::TYPE_DECLINED,
                'channel' => 'app',
                'recipient_type' => 'driver',
                'recipient_id' => $driver->id,
                'meta' => ['reason' => $data['reason'], 'note' => $data['note'] ?? null],
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'The school has been told you cannot run this trip.',
        ]);
    }

    /**
     * Liveness + permission state from the background service (§7 Layer 5).
     *
     * This is what turns "the tracking doesn't work" from a mystery ticket into
     * a one-line diagnosis on the Live Operations console — "battery
     * optimisation is ON, this bus will stop reporting".
     */
    public function heartbeat(Request $request)
    {
        $driver = $request->user();

        $data = $request->validate([
            'device_uuid' => 'required|string|max:120',
            'battery_pct' => 'nullable|integer|min:0|max:100',
            'is_charging' => 'nullable|boolean',
            'gps_on' => 'nullable|boolean',
            'mock_detected' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'queued_events' => 'nullable|integer|min:0',
            'app_version' => 'nullable|string|max:30',
        ]);

        $device = DriverDevice::withoutGlobalScopes()
            ->where('transport_driver_id', $driver->id)
            ->where('device_uuid', $data['device_uuid'])
            ->first();

        if (! $device) {
            return response()->json(['status' => 'error', 'message' => 'Unknown device.'], 404);
        }

        $device->forceFill([
            'last_heartbeat_at' => now(),
            'last_seen_at' => now(),
            'app_version' => $data['app_version'] ?? $device->app_version,
            'health_json' => [
                'battery_pct' => $data['battery_pct'] ?? null,
                'is_charging' => $data['is_charging'] ?? null,
                'gps_on' => $data['gps_on'] ?? null,
                'mock_detected' => $data['mock_detected'] ?? null,
                'permissions' => $data['permissions'] ?? null,
                'queued_events' => $data['queued_events'] ?? null,
                'at' => now()->toIso8601String(),
            ],
        ])->save();

        return response()->json(['status' => 'success']);
    }

    /**
     * The app reporting its own alarm outcomes, so the audit trail covers the
     * device side too — "the alarm did fire, the driver snoozed it twice".
     */
    public function report(Request $request)
    {
        $driver = $request->user();

        $data = $request->validate([
            'type' => ['required', Rule::in(TripAdherenceEvent::APP_REPORTABLE)],
            'schedule_id' => 'nullable|integer',
            'trip_date' => 'nullable|date',
            'meta' => 'nullable|array',
        ]);

        $schedule = null;
        if (! empty($data['schedule_id'])) {
            $schedule = TransportRouteSchedule::withoutGlobalScopes()
                ->where('school_id', $driver->school_id)
                ->find($data['schedule_id']);
        }

        // stage stays NULL for app-reported events: MySQL permits many NULLs in
        // a unique index, so an alarm firing twice does not collide with the
        // scan's once-per-day ladder rungs.
        TripAdherenceEvent::withoutGlobalScopes()->create([
            'school_id' => $driver->school_id,
            'transport_route_schedule_id' => $schedule?->id,
            'transport_driver_id' => $driver->id,
            'trip_date' => $data['trip_date'] ?? now()->toDateString(),
            'type' => $data['type'],
            'channel' => 'app',
            'recipient_type' => 'driver',
            'recipient_id' => $driver->id,
            'meta' => $data['meta'] ?? null,
        ]);

        return response()->json(['status' => 'success']);
    }
}

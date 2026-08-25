<?php

namespace App\Services\Transport;

use App\Models\DriverDevice;
use App\Models\Event;
use App\Models\School;
use App\Models\TransportDriver;
use App\Models\TransportRouteSchedule;
use App\Models\TripAdherenceEvent;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleTrip;
use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * "Did the bus actually leave?"
 *
 * A local alarm on the driver's phone (§7 Layer 2) is useless if the phone is
 * off, the app was uninstalled, or the alarm was swiped away. This is the
 * independent server-side ladder that escalates past the driver to the school.
 *
 * Everything is evaluated in each SCHOOL's timezone. A UTC cutoff decides
 * "today" at the wrong moment for everyone else — this codebase has already
 * shipped that bug once, in the daily account summary.
 */
class AdherenceService
{
    public function __construct(protected TripService $trips, protected FcmService $fcm)
    {
    }

    /**
     * The ladder, as offsets in minutes from the schedule's start time.
     *
     * The three escalation rungs are expressed relative to the schedule's own
     * grace_minutes so a school can widen the whole ladder on a route that is
     * legitimately unpredictable, without silencing it.
     */
    public function stagesFor(TransportRouteSchedule $schedule): array
    {
        $grace = max(0, (int) $schedule->grace_minutes);

        return [
            ['stage' => TripAdherenceEvent::STAGE_T30, 'offset' => -30, 'type' => TripAdherenceEvent::TYPE_REMINDER],
            ['stage' => TripAdherenceEvent::STAGE_T10, 'offset' => -10, 'type' => TripAdherenceEvent::TYPE_REMINDER],
            ['stage' => TripAdherenceEvent::STAGE_OVERDUE, 'offset' => $grace, 'type' => TripAdherenceEvent::TYPE_NOT_STARTED],
            ['stage' => TripAdherenceEvent::STAGE_MANAGER, 'offset' => $grace + 4, 'type' => TripAdherenceEvent::TYPE_ESCALATED],
            ['stage' => TripAdherenceEvent::STAGE_ADMIN, 'offset' => $grace + 9, 'type' => TripAdherenceEvent::TYPE_ESCALATED],
            ['stage' => TripAdherenceEvent::STAGE_MISSED, 'offset' => $grace + 12, 'type' => TripAdherenceEvent::TYPE_MISSED],
        ];
    }

    /**
     * Run the ladder for one school. Returns the stages actually fired.
     */
    public function scanSchool(School $school, ?Carbon $now = null): array
    {
        $tz = $school->timezone ?: config('app.timezone');
        $now = ($now ? $now->copy() : Carbon::now())->setTimezone($tz);

        if (! $this->schoolOperatesOn($school, $now)) {
            return [];
        }

        $fired = [];

        foreach ($this->dueSchedules($school, $now) as $schedule) {
            $vehicleId = $schedule->effectiveVehicleId();

            if (! $vehicleId) {
                continue; // no bus attached — nothing to be late with
            }

            $plannedStart = $this->plannedStartFor($schedule, $now, $tz);

            // The run's OWN date, which is not always today: a 23:50 run being
            // chased at 00:10 belongs to yesterday, and its trip and dedupe rows
            // must agree on that.
            $date = $plannedStart->toDateString();

            // Already running (or already run) — nothing to chase.
            if ($this->tripExistsFor($schedule, $vehicleId, $date)) {
                continue;
            }

            if ($this->isDeclined($schedule, $date)) {
                continue;
            }

            $minutesSincePlanned = $plannedStart->diffInMinutes($now, false);

            foreach ($this->stagesFor($schedule) as $stage) {
                if ($minutesSincePlanned < $stage['offset']) {
                    continue; // not due yet
                }

                // Don't fire a rung the day has already run far past — a scan
                // restarted at noon should not replay the whole 6am ladder.
                if ($minutesSincePlanned > $stage['offset'] + 60) {
                    continue;
                }

                if ($this->alreadyFired($schedule, $date, $stage['stage'])) {
                    continue;
                }

                if ($this->fire($school, $schedule, $vehicleId, $date, $stage, $plannedStart, $now)) {
                    $fired[] = $stage['stage'];
                }
            }
        }

        return $fired;
    }

    /**
     * The occurrence of this schedule's start time nearest to now.
     *
     * NOT simply "today at start_time". Just after midnight, a run scheduled at
     * 23:50 is twenty minutes in the PAST — but pinning it to today makes it
     * look 23h40m in the FUTURE, so the ladder never fires and the run is never
     * chased. Any schedule whose today-occurrence is more than 12 hours ahead
     * therefore belongs to yesterday.
     *
     * This matters beyond late-night runs: it is the same arithmetic every stage
     * offset is measured against, so getting it wrong silently disables §7 for
     * whatever slice of the clock happens to straddle midnight.
     */
    public function plannedStartFor(TransportRouteSchedule $schedule, Carbon $now, string $tz): Carbon
    {
        $planned = Carbon::parse($schedule->start_time, $tz)->setDateFrom($now);

        if ($planned->diffInMinutes($now, false) < -720) {
            $planned->subDay();
        }

        return $planned;
    }

    /** Schedules that run today for this school, with alerts on. */
    public function dueSchedules(School $school, Carbon $now): Collection
    {
        return TransportRouteSchedule::withoutGlobalScopes()
            ->with('route')
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->where('alerts_enabled', true)
            ->get()
            ->filter(fn (TransportRouteSchedule $s) => $s->runsOn($now))
            ->values();
    }

    /**
     * Does the school run at all on this date?
     *
     * Checks the weekly off pattern and the holiday calendar. Getting this
     * wrong is not a small bug: it means ringing an alarm on every driver's
     * phone at 6am on Diwali.
     */
    public function schoolOperatesOn(School $school, Carbon $date): bool
    {
        $weeklyOff = $school->weekly_off_days;

        if (is_string($weeklyOff)) {
            $decoded = json_decode($weeklyOff, true);
            $weeklyOff = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $weeklyOff)));
        }

        if (is_array($weeklyOff) && $weeklyOff) {
            $today = strtolower($date->format('l'));
            $shortToday = strtolower($date->format('D'));

            foreach ($weeklyOff as $off) {
                $off = strtolower(trim((string) $off));
                if ($off === $today || $off === $shortToday) {
                    return false;
                }
            }
        }

        $isHoliday = Event::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('type', 'holiday')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $date->toDateString());
            })
            ->exists();

        return ! $isHoliday;
    }

    public function tripExistsFor(TransportRouteSchedule $schedule, int $vehicleId, string $date): bool
    {
        return VehicleTrip::withoutGlobalScopes()
            ->whereDate('trip_date', $date)
            ->where(function ($q) use ($schedule, $vehicleId) {
                // Matched by schedule when the driver picked one, or by bus +
                // direction when the route was inferred (simple mode has no
                // picker, so the schedule id is often absent).
                $q->where('transport_route_schedule_id', $schedule->id)
                    ->orWhere(function ($q2) use ($schedule, $vehicleId) {
                        $q2->where('vehicle_id', $vehicleId)
                            ->where('direction', $schedule->direction)
                            ->whereNull('transport_route_schedule_id');
                    });
            })
            ->exists();
    }

    public function isDeclined(TransportRouteSchedule $schedule, string $date): bool
    {
        return TripAdherenceEvent::withoutGlobalScopes()
            ->where('transport_route_schedule_id', $schedule->id)
            ->whereDate('trip_date', $date)
            ->where('type', TripAdherenceEvent::TYPE_DECLINED)
            ->exists();
    }

    protected function alreadyFired(TransportRouteSchedule $schedule, string $date, string $stage): bool
    {
        return TripAdherenceEvent::withoutGlobalScopes()
            ->where('transport_route_schedule_id', $schedule->id)
            ->whereDate('trip_date', $date)
            ->where('stage', $stage)
            ->exists();
    }

    /**
     * Fire one rung: record it, then notify.
     *
     * The row is written FIRST and inside the unique index, so a scan that
     * crashes mid-notification cannot re-send on the next minute.
     */
    protected function fire(
        School $school,
        TransportRouteSchedule $schedule,
        int $vehicleId,
        string $date,
        array $stage,
        Carbon $plannedStart,
        Carbon $now
    ): bool {
        $driver = $this->driverFor($schedule, $vehicleId);
        $vehicle = Vehicle::withoutGlobalScopes()->find($vehicleId);

        try {
            $event = TripAdherenceEvent::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'transport_route_schedule_id' => $schedule->id,
                'transport_driver_id' => $driver?->id,
                'trip_date' => $date,
                'type' => $stage['type'],
                'stage' => $stage['stage'],
                'offset_minutes' => $stage['offset'],
                'channel' => 'push',
                'meta' => [
                    'route' => $schedule->route?->name,
                    'label' => $schedule->displayLabel(),
                    'vehicle' => $vehicle?->vehicle_number,
                    'planned_start' => $plannedStart->format('H:i'),
                ],
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Another worker won the race for this rung. Correct outcome.
            return false;
        }

        $this->notify($school, $schedule, $vehicle, $driver, $stage, $plannedStart, $event);

        return true;
    }

    protected function notify(
        School $school,
        TransportRouteSchedule $schedule,
        ?Vehicle $vehicle,
        ?TransportDriver $driver,
        array $stage,
        Carbon $plannedStart,
        TripAdherenceEvent $event
    ): void {
        $bus = $vehicle?->vehicle_number ?? 'Bus';
        $label = $schedule->displayLabel();
        $time = $plannedStart->format('h:i A');

        try {
            switch ($stage['stage']) {
                case TripAdherenceEvent::STAGE_T30:
                case TripAdherenceEvent::STAGE_T10:
                    // Data-only-ish reminder. The `rearm_alarms` payload is what
                    // lets the app re-register its local alarms even when it has
                    // been backgrounded for days.
                    $this->pushToDriver($driver, "{$label} starts at {$time}",
                        "{$bus} — remember to start the trip in the app.",
                        ['action' => 'rearm_alarms', 'schedule_id' => (string) $schedule->id]);
                    break;

                case TripAdherenceEvent::STAGE_OVERDUE:
                    $this->pushToDriver($driver, 'Trip not started',
                        "{$bus} — {$label} was due at {$time}. Start the trip or tell the school you cannot run it.",
                        ['action' => 'open_today', 'schedule_id' => (string) $schedule->id]);
                    break;

                case TripAdherenceEvent::STAGE_MANAGER:
                case TripAdherenceEvent::STAGE_ADMIN:
                    $this->notifyStaff($school, $stage['stage'],
                        'Bus trip not started',
                        "{$bus} — {$label} was due at {$time} and has not started"
                        . ($driver ? " (driver: {$driver->name})" : '') . '.');
                    break;

                case TripAdherenceEvent::STAGE_MISSED:
                    // Terminal rung: recorded for the punctuality report. No
                    // further push — everyone who can act has been told twice.
                    break;
            }
        } catch (\Throwable $e) {
            // A failed notification must never abort the scan for other buses.
            Log::warning('[Adherence] notify failed for event ' . $event->id . ': ' . $e->getMessage());
        }
    }

    protected function pushToDriver(?TransportDriver $driver, string $title, string $body, array $data = []): void
    {
        if (! $driver) {
            return;
        }

        $tokens = DriverDevice::withoutGlobalScopes()
            ->where('transport_driver_id', $driver->id)
            ->whereNull('revoked_at')
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (! $tokens) {
            return;
        }

        $this->fcm->sendToTokens($tokens, $title, $body, $data + ['type' => 'trip_adherence']);
    }

    /**
     * Escalate to school staff.
     *
     * Manager rung goes to holders of transport.trips.manage / transport.manage;
     * admin rung widens to school admins. Deliberately in-app + push only: an
     * SMS per late bus would bill the school for something a push already
     * covers, and per-message cost is exactly what the wallet rules exist for.
     */
    protected function notifyStaff(School $school, string $stage, string $title, string $body): void
    {
        $query = User::withoutGlobalScopes()->where('school_id', $school->id);

        if ($stage === TripAdherenceEvent::STAGE_MANAGER) {
            $query->where(fn ($q) => $q->permission(['transport.manage', 'transport.trips.manage']));
        } else {
            $query->where('user_type', 'admin');
        }

        foreach ($query->get() as $user) {
            $this->fcm->sendToUser($user, $school->id, $title, $body, ['type' => 'trip_adherence']);
        }
    }

    /** The driver expected on this run: the schedule's, else the bus's. */
    protected function driverFor(TransportRouteSchedule $schedule, int $vehicleId): ?TransportDriver
    {
        if ($schedule->transport_driver_id) {
            return TransportDriver::withoutGlobalScopes()->find($schedule->transport_driver_id);
        }

        return TransportDriver::withoutGlobalScopes()
            ->where('vehicle_id', $vehicleId)
            ->where('status', TransportDriver::STATUS_ACTIVE)
            ->first();
    }
}

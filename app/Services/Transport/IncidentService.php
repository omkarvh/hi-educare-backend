<?php

namespace App\Services\Transport;

use App\Models\School;
use App\Models\TransportDriver;
use App\Models\TripIncident;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FcmService;
use Illuminate\Support\Facades\Log;

/**
 * Recording and escalating what goes wrong on the road (plan §4.6).
 *
 * The SOS path is the one that matters: one tap on the driver's phone has to
 * reach a human at the school within seconds, with no reason picker, no form
 * and no confirmation dialog standing in the way.
 */
class IncidentService
{
    public function __construct(protected TripService $trips, protected FcmService $fcm)
    {
    }

    /**
     * Record an incident reported by a driver.
     *
     * Idempotent on `client_event_id`: the app queues this through the same
     * offline outbox as everything else, so a replayed SOS returns the original
     * row instead of raising a second alarm at the school. Without that, a
     * driver pressing SOS in a dead zone would set off one alert per retry.
     */
    public function report(TransportDriver $driver, array $data): TripIncident
    {
        $type = $data['type'];

        if (! empty($data['client_event_id'])) {
            $existing = TripIncident::withoutGlobalScopes()
                ->where('school_id', $driver->school_id)
                ->where('client_event_id', $data['client_event_id'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $vehicle = $driver->vehicle_id
            ? Vehicle::withoutGlobalScopes()->find($driver->vehicle_id)
            : null;

        // Attach to the open trip when there is one. When there is not — the
        // bus that will not start — the incident still stands on its own.
        $trip = $vehicle ? $this->trips->openTrip($vehicle) : null;

        $incident = TripIncident::withoutGlobalScopes()->create([
            'school_id' => $driver->school_id,
            'vehicle_trip_id' => $trip?->id,
            'vehicle_id' => $vehicle?->id,
            'transport_driver_id' => $driver->id,
            'type' => $type,
            // SOS is always critical, whatever the request said. The one button
            // whose entire purpose is "drop everything" must not be
            // downgradeable by a malformed payload.
            'severity' => $type === TripIncident::TYPE_SOS
                ? TripIncident::SEVERITY_CRITICAL
                : ($data['severity'] ?? TripIncident::DEFAULT_SEVERITY[$type] ?? TripIncident::SEVERITY_MEDIUM),
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'note' => $data['note'] ?? null,
            'reported_at' => now(),
            'client_event_id' => $data['client_event_id'] ?? null,
        ]);

        $this->escalate($incident, $driver, $vehicle);

        return $incident;
    }

    /**
     * Tell the school.
     *
     * Push + in-app only, exactly like the adherence ladder. Not routed through
     * NotificationType / SchoolNotificationSetting on purpose: those exist so a
     * school can switch a channel off and so billable sends hit the wallet gate,
     * and neither should ever be able to silence an SOS or bill a school for
     * one. A safety event is not a message campaign.
     */
    protected function escalate(TripIncident $incident, TransportDriver $driver, ?Vehicle $vehicle): void
    {
        // Low-severity notes (traffic, detour) are logged for the report and
        // shown on the console; nobody's phone needs to buzz for them.
        if (in_array($incident->severity, [TripIncident::SEVERITY_LOW], true)) {
            return;
        }

        try {
            $school = School::find($driver->school_id);

            if (! $school) {
                return;
            }

            $bus = $vehicle?->vehicle_number ?? 'A bus';
            $title = $incident->isSos()
                ? "🚨 SOS from {$bus}"
                : "{$incident->label()} — {$bus}";

            $body = $incident->isSos()
                ? "{$driver->name} pressed SOS. Call {$driver->phone} now."
                : trim("{$driver->name} reported: {$incident->label()}. " . ($incident->note ?? ''));

            $recipients = User::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where(fn ($q) => $q
                    ->where('user_type', 'admin')
                    ->orWhereHas('roles', fn ($r) => $r->whereHas('permissions',
                        fn ($p) => $p->whereIn('name', ['transport.manage', 'transport.trips.manage']))))
                ->get();

            foreach ($recipients as $user) {
                $this->fcm->sendToUser($user, $school->id, $title, $body, [
                    'type' => 'trip_incident',
                    'incident_id' => (string) $incident->id,
                    'severity' => $incident->severity,
                ]);
            }
        } catch (\Throwable $e) {
            // The row is already written. A failed notification must never lose
            // the incident — the console picks it up on its next poll either
            // way, which is the backstop that makes this safe to swallow.
            Log::warning('[Incident] escalation failed for ' . $incident->id . ': ' . $e->getMessage());
        }
    }
}

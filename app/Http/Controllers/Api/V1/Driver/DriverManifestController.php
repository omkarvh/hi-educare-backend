<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverCallLog;
use App\Models\Student;
use App\Models\TransportSetting;
use App\Models\TripStudentEvent;
use App\Models\VehicleTrip;
use App\Services\Transport\ManifestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The stop-by-stop manifest and student boarding marks.
 *
 * Every write takes a `client_event_id` (UUID). The app writes each action to a
 * local outbox first, updates its own UI immediately, and flushes the queue
 * blindly when signal returns — a unique index on (school_id, client_event_id)
 * is what makes replaying that queue safe rather than duplicating boardings.
 */
class DriverManifestController extends Controller
{
    public function __construct(protected ManifestService $manifest)
    {
    }

    public function show(Request $request, int $tripId)
    {
        $trip = $this->authorisedTrip($request, $tripId);

        if (! $trip instanceof VehicleTrip) {
            return $trip;
        }

        if (! $this->canMarkBoarding($trip)) {
            return $this->modeRefusal();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->manifest->build($trip),
        ]);
    }

    /** Mark one student. */
    public function markStudent(Request $request, int $tripId, int $studentId)
    {
        $trip = $this->authorisedTrip($request, $tripId);

        if (! $trip instanceof VehicleTrip) {
            return $trip;
        }

        if (! $this->canMarkBoarding($trip)) {
            return $this->modeRefusal();
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(TripStudentEvent::DRIVER_SETTABLE)],
            'method' => ['nullable', Rule::in(['manual', 'qr', 'rfid', 'face', 'auto'])],
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'note' => 'nullable|string|max:255',
            'client_event_id' => 'nullable|uuid',
            'event_at' => 'nullable|date',
        ]);

        // NEVER trust a student id from the request. It must be a student
        // assigned to the stops of the route THIS trip is running.
        if (! $this->manifest->studentIsOnTrip($trip, $studentId)) {
            return response()->json([
                'status' => 'error',
                'message' => 'That student is not on this route.',
            ], 404);
        }

        $event = $this->record($trip, $request->user(), $studentId, $data);

        $this->manifest->syncTripCounters($trip);

        return response()->json([
            'status' => 'success',
            'data' => [
                'student_id' => $studentId,
                'status' => $event->status,
                'event_at' => $event->event_at?->toIso8601String(),
                'totals' => $this->manifest->countsFor($trip),
            ],
        ]);
    }

    /**
     * Mark a whole stop in one tap — the difference between usable and not when
     * fourteen children board at once in the dark.
     */
    public function markBulk(Request $request, int $tripId)
    {
        $trip = $this->authorisedTrip($request, $tripId);

        if (! $trip instanceof VehicleTrip) {
            return $trip;
        }

        if (! $this->canMarkBoarding($trip)) {
            return $this->modeRefusal();
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(TripStudentEvent::DRIVER_SETTABLE)],
            'student_ids' => 'required|array|min:1|max:200',
            'student_ids.*' => 'integer',
            'method' => ['nullable', Rule::in(['manual', 'qr', 'rfid', 'face', 'auto'])],
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'client_event_id' => 'nullable|uuid',
        ]);

        $assignments = $this->manifest->assignmentsFor($trip);
        $accepted = [];
        $rejected = [];

        DB::transaction(function () use ($data, $trip, $request, $assignments, &$accepted, &$rejected) {
            foreach ($data['student_ids'] as $i => $studentId) {
                if (! $assignments->has($studentId)) {
                    $rejected[] = $studentId;
                    continue;
                }

                $this->record($trip, $request->user(), $studentId, [
                    'status' => $data['status'],
                    'method' => $data['method'] ?? 'manual',
                    'lat' => $data['lat'] ?? null,
                    'lng' => $data['lng'] ?? null,
                    // Each student needs its OWN idempotency key, otherwise the
                    // second row in the batch would collide with the first on
                    // the unique index and the whole flush would fail.
                    'client_event_id' => isset($data['client_event_id'])
                        ? $this->deriveEventId($data['client_event_id'], $studentId)
                        : null,
                ]);

                $accepted[] = $studentId;
            }
        });

        $this->manifest->syncTripCounters($trip);

        return response()->json([
            'status' => 'success',
            'data' => [
                'marked' => $accepted,
                'not_on_route' => $rejected,
                'totals' => $this->manifest->countsFor($trip),
            ],
        ]);
    }

    /**
     * Log that a guardian's number was revealed, before the app dials it.
     *
     * Deliberately does not return the number: the app already has it from the
     * manifest. This endpoint exists so the school can answer "who called?".
     */
    public function logCall(Request $request, int $tripId, int $studentId)
    {
        $trip = $this->authorisedTrip($request, $tripId);

        if (! $trip instanceof VehicleTrip) {
            return $trip;
        }

        if (! $this->manifest->studentIsOnTrip($trip, $studentId)) {
            return response()->json([
                'status' => 'error',
                'message' => 'That student is not on this route.',
            ], 404);
        }

        $student = Student::withoutGlobalScopes()->find($studentId);

        DriverCallLog::withoutGlobalScopes()->create([
            'school_id' => $trip->school_id,
            'transport_driver_id' => $request->user()->id,
            'student_id' => $studentId,
            'vehicle_trip_id' => $trip->id,
            'phone_masked' => DriverCallLog::mask($student?->parent_phone),
            'called_at' => now(),
        ]);

        return response()->json(['status' => 'success']);
    }

    /**
     * Create or update the student's row for this trip.
     *
     * updateOrCreate on (trip, student) rather than insert: a driver correcting
     * a mis-tap must overwrite, not stack a second contradictory record.
     */
    protected function record(VehicleTrip $trip, $driver, int $studentId, array $data): TripStudentEvent
    {
        $clientEventId = $data['client_event_id'] ?? null;

        // A replayed offline event: already stored, so return it untouched
        // rather than re-applying it over a newer correction.
        if ($clientEventId) {
            $existing = TripStudentEvent::withoutGlobalScopes()
                ->where('school_id', $trip->school_id)
                ->where('client_event_id', $clientEventId)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $assignment = $this->manifest->assignmentsFor($trip)->get($studentId);

        return TripStudentEvent::withoutGlobalScopes()->updateOrCreate(
            [
                'vehicle_trip_id' => $trip->id,
                'student_id' => $studentId,
            ],
            [
                'school_id' => $trip->school_id,
                'route_stop_id' => $assignment?->route_stop_id,
                'status' => $data['status'],
                // The app sends when the driver ACTUALLY tapped, which may be
                // long before this request reached us after an offline spell.
                'event_at' => isset($data['event_at']) ? \Carbon\Carbon::parse($data['event_at']) : now(),
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'method' => $data['method'] ?? 'manual',
                'recorded_by_driver_id' => $driver?->id,
                'client_event_id' => $clientEventId,
                'note' => $data['note'] ?? null,
            ]
        );
    }

    /**
     * A stable per-student key derived from one batch key, so a bulk flush is
     * idempotent without the app having to mint a UUID per child.
     */
    protected function deriveEventId(string $batchId, int $studentId): string
    {
        // Hand-rolled rather than Str::uuid5(): all that is needed is a stable,
        // collision-resistant value in UUID shape, and the same batch + student
        // must always produce the same one so a re-flush is a no-op.
        $hash = md5($batchId . ':' . $studentId);

        return sprintf(
            '%s-%s-5%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            dechex((hexdec(substr($hash, 16, 4)) & 0x3fff) | 0x8000),
            substr($hash, 20, 12)
        );
    }

    /**
     * Resolve the trip and prove it belongs to the calling driver's bus.
     */
    protected function authorisedTrip(Request $request, int $tripId)
    {
        $driver = $request->user();

        $trip = VehicleTrip::withoutGlobalScopes()
            ->with('route.stops')
            ->where('school_id', $driver->school_id)
            ->find($tripId);

        if (! $trip) {
            return response()->json(['status' => 'error', 'message' => 'Trip not found.'], 404);
        }

        // The driver's own bus only. A trip id from another vehicle must not
        // expose that route's students.
        if ($driver->vehicle_id === null || $trip->vehicle_id !== $driver->vehicle_id) {
            return response()->json(['status' => 'error', 'message' => 'Trip not found.'], 404);
        }

        return $trip;
    }

    /** Boarding is a `full` mode feature (§2.1). */
    protected function canMarkBoarding(VehicleTrip $trip): bool
    {
        $driver = request()->user();

        return $driver?->effectiveAppMode() === 'full';
    }

    protected function modeRefusal()
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Student pickup marking is not enabled for your school.',
        ], 403);
    }
}

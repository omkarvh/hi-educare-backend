<?php

namespace App\Services\Transport;

use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\TransportSetting;
use App\Models\TripStudentEvent;
use App\Models\VehicleTrip;
use Illuminate\Support\Collection;

/**
 * The stop-by-stop student list for a trip.
 *
 * The manifest is DERIVED, never stored: it is the students assigned to the
 * stops of the trip's route, in stop order. trip_student_events records only
 * what happened, so adding or moving a student's assignment is reflected
 * immediately rather than needing a manifest to be regenerated.
 *
 * This class is also the privacy boundary. A driver may only ever see students
 * on the stops of the route they are running — never an arbitrary student id
 * from the request (the IDOR class of bug this project has hit before).
 */
class ManifestService
{
    /**
     * Students assigned to the trip's route, keyed by student id.
     *
     * Returns an empty collection when the trip has no route, which is a real
     * case: a bus can be tracked without any timetable configured.
     */
    public function assignmentsFor(VehicleTrip $trip): Collection
    {
        if (! $trip->transport_route_id) {
            return collect();
        }

        return StudentTransport::withoutGlobalScopes()
            ->where('transport_route_id', $trip->transport_route_id)
            ->get()
            ->keyBy('student_id');
    }

    /**
     * Is this student on the trip's route? The gate for every write.
     */
    public function studentIsOnTrip(VehicleTrip $trip, int $studentId): bool
    {
        return $this->assignmentsFor($trip)->has($studentId);
    }

    /**
     * Build the full manifest payload the app renders.
     *
     * Photos and guardian phone numbers are included only when the school
     * allows them — a driver who cannot see a face is worse at the job, so
     * these default ON and schools opt out (§8).
     */
    public function build(VehicleTrip $trip): array
    {
        $trip->loadMissing('route.stops');

        $settings = TransportSetting::forSchool($trip->school_id);
        $assignments = $this->assignmentsFor($trip);

        $students = Student::withoutGlobalScopes()
            ->whereIn('id', $assignments->keys())
            ->get()
            ->keyBy('id');

        $events = TripStudentEvent::withoutGlobalScopes()
            ->where('vehicle_trip_id', $trip->id)
            ->get()
            ->keyBy('student_id');

        // Students grouped by the stop they board at, so each stop knows its
        // own count without a query per stop.
        $byStop = $assignments->groupBy('route_stop_id');

        $stops = ($trip->route?->stops ?? collect())->map(function ($stop) use ($byStop, $students, $events, $settings) {
            $rows = ($byStop->get($stop->id) ?? collect())
                ->map(fn ($assignment) => $this->studentRow(
                    $students->get($assignment->student_id),
                    $events->get($assignment->student_id),
                    $stop->id,
                    $settings
                ))
                ->filter()
                ->sortBy('name')
                ->values();

            return [
                'stop_id' => $stop->id,
                'name' => $stop->name,
                'stop_order' => $stop->stop_order,
                'latitude' => $stop->latitude !== null ? (float) $stop->latitude : null,
                'longitude' => $stop->longitude !== null ? (float) $stop->longitude : null,
                'pickup_time' => $stop->pickup_time,
                'drop_time' => $stop->drop_time,
                'student_total' => $rows->count(),
                'student_done' => $rows->whereIn('status', [
                    TripStudentEvent::STATUS_PICKED,
                    TripStudentEvent::STATUS_DROPPED,
                ])->count(),
                'students' => $rows->all(),
            ];
        })->values();

        // A student assigned to the route but not to any of its stops would
        // otherwise vanish from the manifest entirely — the driver would never
        // be told to collect them.
        $stopIds = ($trip->route?->stops ?? collect())->pluck('id')->all();
        $orphans = $assignments
            ->reject(fn ($a) => in_array($a->route_stop_id, $stopIds, true))
            ->map(fn ($a) => $this->studentRow(
                $students->get($a->student_id),
                $events->get($a->student_id),
                null,
                $settings
            ))
            ->filter()
            ->sortBy('name')
            ->values();

        $counts = $this->countsFor($trip);

        return [
            'trip_id' => $trip->id,
            'status' => $trip->status,
            'direction' => $trip->direction,
            'route_name' => $trip->route?->name,
            'stops' => $stops->all(),
            'unassigned_stop_students' => $orphans->all(),
            'totals' => $counts,
            'capabilities' => [
                'can_view_student_photo' => (bool) $settings->driver_can_view_student_photo,
                'can_view_guardian_phone' => (bool) $settings->driver_can_view_guardian_phone,
            ],
        ];
    }

    /** Live counters for a trip, recomputed from events. */
    public function countsFor(VehicleTrip $trip): array
    {
        $assignments = $this->assignmentsFor($trip);

        $events = TripStudentEvent::withoutGlobalScopes()
            ->where('vehicle_trip_id', $trip->id)
            ->get();

        return [
            'total' => $assignments->count(),
            'picked' => $events->whereIn('status', [
                TripStudentEvent::STATUS_PICKED,
                TripStudentEvent::STATUS_DROPPED,
            ])->count(),
            'absent' => $events->whereIn('status', [
                TripStudentEvent::STATUS_ABSENT,
                TripStudentEvent::STATUS_NO_SHOW,
            ])->count(),
        ];
    }

    /** Push the derived counters onto the trip row for the live console. */
    public function syncTripCounters(VehicleTrip $trip): void
    {
        $counts = $this->countsFor($trip);

        $trip->forceFill([
            'student_total' => $counts['total'],
            'student_picked' => $counts['picked'],
            'student_absent' => $counts['absent'],
        ])->save();
    }

    protected function studentRow(?Student $student, ?TripStudentEvent $event, ?int $stopId, TransportSetting $settings): ?array
    {
        if (! $student) {
            return null;
        }

        $row = [
            'student_id' => $student->id,
            'name' => $student->full_name,
            'admission_no' => $student->admission_no,
            'route_stop_id' => $stopId,
            'status' => $event?->status ?? TripStudentEvent::STATUS_PENDING,
            'event_at' => $event?->event_at?->toIso8601String(),
            'note' => $event?->note,
        ];

        if ($settings->driver_can_view_student_photo) {
            $row['photo_url'] = $student->photo ? \App\Support\Media::url($student->photo) : null;
        }

        // parent_name / parent_phone follow the school's guardian_is setting, so
        // the name and the number always refer to the same person.
        $row['guardian_name'] = $student->parent_name;

        if ($settings->driver_can_view_guardian_phone) {
            $row['guardian_phone'] = $student->parent_phone;
        }

        return $row;
    }
}

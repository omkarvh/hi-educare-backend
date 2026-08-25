<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportRoute;
use App\Models\TripStudentEvent;
use App\Models\Vehicle;
use App\Models\VehicleTrip;
use App\Services\Transport\BoardingAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * What actually happened on the buses on one day.
 *
 * Everything else in the transport module reports on *configuration* — who is
 * assigned to which route, which documents expire when. This is the first
 * report on the record of a day: which runs went out, who boarded, where and
 * at what time.
 *
 * It is also the audit trail for the attendance conversion. The button that
 * writes Present marks lives on this page on purpose: an admin should be
 * looking at the evidence at the moment they decide to trust it.
 */
class BoardingRegisterController extends Controller
{
    public function index(Request $request, BoardingAttendanceService $attendance)
    {
        Gate::authorize('transport.manage');

        $date = $this->resolveDate($request);

        $routes = TransportRoute::orderBy('name')->get();
        $vehicles = Vehicle::orderBy('vehicle_number')->get();

        $trips = $this->tripsFor($date, $request);

        // The confirm dialog's numbers come from the service that does the
        // work, never from a second query written to agree with it.
        $preview = $attendance->preview($date);

        return view('school.transport.reports.boarding_register', [
            'date' => $date,
            'routes' => $routes,
            'vehicles' => $vehicles,
            'trips' => $trips,
            'preview' => $preview,
            'selectedRoute' => $request->input('route_id'),
            'selectedVehicle' => $request->input('vehicle_id'),
            'totals' => $this->totals($trips),
        ]);
    }

    /**
     * Write Present marks for everyone the drivers recorded as boarding.
     *
     * All the safety lives in the service — additive only, never overwriting a
     * row a human already wrote. This just reports what it did, in full: a
     * summary that says only "12 marked" invites an admin to assume the other
     * students were handled somehow.
     */
    public function toAttendance(Request $request, BoardingAttendanceService $attendance)
    {
        Gate::authorize('transport.manage');

        $date = $this->resolveDate($request);

        try {
            $result = $attendance->apply($date, $request->user()?->id);
        } catch (\Throwable $e) {
            Log::error('Boarding to attendance failed', [
                'date' => $date->toDateString(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not write attendance from boarding data. Nothing was changed.');
        }

        if ($result['candidates'] === 0) {
            return back()->with('error', 'No boarding was recorded on ' . $date->format('d M Y') . ', so there is nothing to convert.');
        }

        $parts = [$result['marked'] . ' student(s) marked Present from bus boarding'];

        if ($result['already_marked'] > 0) {
            $parts[] = $result['already_marked'] . ' already had attendance for this date and were left untouched';
        }

        if ($result['no_class'] > 0) {
            $parts[] = $result['no_class'] . ' had no current class and were skipped';
        }

        return back()->with('success', implode('. ', $parts) . '.');
    }

    public function exportCsv(Request $request)
    {
        Gate::authorize('transport.manage');

        $date = $this->resolveDate($request);
        $trips = $this->tripsFor($date, $request);

        $filename = 'boarding-register-' . $date->toDateString() . '.csv';

        $columns = [
            'Date', 'Run', 'Direction', 'Route', 'Vehicle', 'Driver',
            'Admission No', 'Student', 'Class', 'Section', 'Stop', 'Status', 'Time',
        ];

        return response()->stream(function () use ($trips, $columns, $date) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($trips as $trip) {
                foreach ($trip->studentEvents as $event) {
                    $student = $event->student;

                    fputcsv($file, [
                        $date->toDateString(),
                        $trip->schedule?->label ?? 'Run',
                        VehicleTrip::DIRECTIONS[$trip->direction] ?? $trip->direction,
                        $trip->route?->name ?? '',
                        $trip->vehicle?->vehicle_number ?? '',
                        $trip->driver?->name ?? '',
                        $student?->admission_no ?? '',
                        $student ? trim($student->first_name . ' ' . $student->last_name) : '',
                        $student?->currentSession?->schoolClass?->name ?? '',
                        $student?->currentSession?->section?->name ?? '',
                        $event->routeStop?->name ?? '',
                        TripStudentEvent::STATUSES[$event->status] ?? $event->status,
                        $event->event_at ? Carbon::parse($event->event_at)->format('H:i') : '',
                    ]);
                }
            }

            fclose($file);
        }, 200, [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    /**
     * The day being reported on.
     *
     * Defaults to today in the SCHOOL's timezone, not the server's. A school in
     * a different zone from the box opening this just after midnight should see
     * their own day, not yesterday's.
     */
    protected function resolveDate(Request $request): Carbon
    {
        $tz = auth()->user()?->school?->timezone ?: config('app.timezone');

        if ($raw = $request->input('date')) {
            try {
                return Carbon::parse($raw, $tz)->startOfDay();
            } catch (\Throwable) {
                // Fall through to today rather than 500 on a hand-edited query
                // string.
            }
        }

        return Carbon::now($tz)->startOfDay();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, VehicleTrip> */
    protected function tripsFor(Carbon $date, Request $request)
    {
        return VehicleTrip::query()
            ->forDate($date->toDateString())
            ->when($request->filled('route_id'), fn ($q) => $q->where('transport_route_id', $request->input('route_id')))
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->input('vehicle_id')))
            ->with([
                'route',
                'vehicle',
                'driver',
                'schedule',
                'studentEvents.student.currentSession.schoolClass',
                'studentEvents.student.currentSession.section',
                'studentEvents.routeStop',
            ])
            ->orderBy('started_at')
            ->get();
    }

    /** Headline counts across every run shown. */
    protected function totals($trips): array
    {
        $events = $trips->flatMap->studentEvents;

        return [
            'trips' => $trips->count(),
            'boarded' => $events->whereIn('status', BoardingAttendanceService::PRESENT_STATUSES)->count(),
            'absent' => $events->whereIn('status', [
                TripStudentEvent::STATUS_ABSENT,
                TripStudentEvent::STATUS_NO_SHOW,
            ])->count(),
            'students' => $events->pluck('student_id')->unique()->count(),
        ];
    }
}

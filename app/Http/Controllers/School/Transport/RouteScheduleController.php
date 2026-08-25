<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportRoute;
use App\Models\TransportRouteSchedule;
use App\Models\VehicleTrip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * When a route runs — the timetable behind the driver's "today" list.
 *
 * Deliberately nested under a route rather than given its own top-level page:
 * a schedule is meaningless without one, and schools think in terms of
 * "Route 26 runs at 06:45 and 14:30".
 */
class RouteScheduleController extends Controller
{
    public function store(Request $request, TransportRoute $route)
    {
        Gate::authorize('transport.manage');
        $this->assertSameSchool($route);

        $data = $this->validated($request);
        $data['school_id'] = $route->school_id;
        $data['transport_route_id'] = $route->id;

        TransportRouteSchedule::create($data);

        return back()->with('success', 'Schedule added.');
    }

    public function update(Request $request, TransportRouteSchedule $schedule)
    {
        Gate::authorize('transport.manage');
        abort_unless($schedule->school_id === auth()->user()->school_id, 404);

        $schedule->update($this->validated($request));

        return back()->with('success', 'Schedule updated.');
    }

    public function destroy(TransportRouteSchedule $schedule)
    {
        Gate::authorize('transport.manage');
        abort_unless($schedule->school_id === auth()->user()->school_id, 404);

        // Trips already run against this schedule are history and must survive.
        // The FK is nullOnDelete, so they keep their route and simply lose the
        // schedule link rather than disappearing from reports.
        $ranTrips = VehicleTrip::where('transport_route_schedule_id', $schedule->id)->exists();

        $schedule->delete();

        return back()->with(
            'success',
            $ranTrips
                ? 'Schedule removed. Past trips recorded against it are kept.'
                : 'Schedule removed.'
        );
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in([VehicleTrip::DIRECTION_PICKUP, VehicleTrip::DIRECTION_DROP])],
            'label' => 'nullable|string|max:60',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'days_of_week' => 'nullable|array',
            'days_of_week.*' => ['string', Rule::in(TransportRouteSchedule::DAYS)],
            'grace_minutes' => 'nullable|integer|min:0|max:120',
            'vehicle_id' => [
                'nullable',
                Rule::exists('vehicles', 'id')->where('school_id', auth()->user()->school_id),
            ],
            'transport_driver_id' => [
                'nullable',
                Rule::exists('transport_drivers', 'id')->where('school_id', auth()->user()->school_id),
            ],
        ]);

        // Unchecked boxes are absent from the request, which is the intended
        // semantics for both of these.
        $data['alerts_enabled'] = $request->boolean('alerts_enabled');
        $data['is_active'] = $request->boolean('is_active');
        $data['grace_minutes'] = $data['grace_minutes'] ?? 3;

        return $data;
    }

    protected function assertSameSchool(TransportRoute $route): void
    {
        abort_unless($route->school_id === auth()->user()->school_id, 404);
    }
}

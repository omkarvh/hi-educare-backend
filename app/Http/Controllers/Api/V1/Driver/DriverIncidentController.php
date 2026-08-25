<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\TripIncident;
use App\Services\Transport\IncidentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * SOS and incident reporting from the driver app (plan §4.6).
 *
 * Deliberately NOT scoped to a trip id in the route. The most urgent thing a
 * driver can report — the bus will not start, there has been an accident on the
 * way to the depot — happens when no trip is open, and a `/trips/{id}/incidents`
 * URL makes exactly that case unreportable. The service attaches the open trip
 * when there is one.
 */
class DriverIncidentController extends Controller
{
    public function __construct(protected IncidentService $incidents)
    {
    }

    public function store(Request $request)
    {
        $driver = $request->user();

        $data = $request->validate([
            'type' => ['required', Rule::in(TripIncident::DRIVER_REPORTABLE)],
            'severity' => ['nullable', Rule::in(TripIncident::SEVERITIES)],
            'note' => 'nullable|string|max:500',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'client_event_id' => 'nullable|uuid',
        ]);

        $incident = $this->incidents->report($driver, $data);

        return response()->json([
            'status' => 'success',
            'message' => $incident->isSos()
                ? 'The school has been alerted. Stay with the bus.'
                : 'Reported. The school can see it now.',
            'data' => [
                'id' => $incident->id,
                'type' => $incident->type,
                'severity' => $incident->severity,
                'reported_at' => $incident->reported_at?->toIso8601String(),
                'acknowledged_at' => $incident->acknowledged_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Today's reports from this driver, so the app can show "the school has
     * seen this" rather than leaving the driver wondering whether the SOS
     * actually went anywhere.
     */
    public function index(Request $request)
    {
        $driver = $request->user();

        $incidents = TripIncident::withoutGlobalScopes()
            ->where('school_id', $driver->school_id)
            ->where('transport_driver_id', $driver->id)
            ->whereDate('reported_at', now()->toDateString())
            ->orderByDesc('reported_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'incidents' => $incidents->map(fn ($i) => [
                    'id' => $i->id,
                    'type' => $i->type,
                    'label' => $i->label(),
                    'severity' => $i->severity,
                    'note' => $i->note,
                    'reported_at' => $i->reported_at?->toIso8601String(),
                    'acknowledged_at' => $i->acknowledged_at?->toIso8601String(),
                    'resolved_at' => $i->resolved_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }
}

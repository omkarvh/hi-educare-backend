<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use App\Models\StopArrival;
use App\Models\ProximityAlert;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Jobs\SendProximityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DriverTrackingController extends Controller
{
    /**
     * Start or Stop a trip.
     * App sends: { api_token: "...", status: "start" OR "stop" }
     */
    public function toggleTrip(Request $request)
    {
        try {
            $request->validate([
                'api_token' => 'required|string',
                'status' => 'required|in:start,stop'
            ]);

            $vehicle = Vehicle::withoutGlobalScopes()
                ->where('api_token', $request->api_token)
                ->first();

            if (!$vehicle) {
                return response()->json(['status' => 'error', 'message' => 'Invalid API Token'], 401);
            }

            $vehicle->update([
                'is_trip_active' => $request->status === 'start'
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Trip ' . ($request->status === 'start' ? 'started' : 'stopped'),
                'is_trip_active' => $vehicle->is_trip_active
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid request data.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Toggle Trip Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred.'
            ], 500);
        }
    }

    /**
     * Update Location.
     * App hits this endpoint every X seconds in the background.
     */
    public function updateLocation(Request $request)
    {
        try {
            $validated = $request->validate([
                'api_token' => 'required|string',
                'lat' => 'required|numeric',
                'lng' => 'required|numeric',
                'speed' => 'nullable|numeric',
            ]);

            // 1. Validate Token
            $vehicle = Vehicle::withoutGlobalScopes()
                ->where('api_token', $validated['api_token'])
                ->first();

            if (!$vehicle) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Token'], 401);
            }

            // 2. Check if the trip is actually active
            if (!$vehicle->is_trip_active) {
                return response()->json(['status' => 'ignored', 'message' => 'Trip is not active'], 200);
            }

            // 3. Dispatch Job (Scalable background processing)
            \App\Jobs\ProcessGpsPing::dispatch([
                'vehicle_id' => $vehicle->id,
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'speed' => $validated['speed'] ?? 0,
            ]);

            return response()->json(['status' => 'success']);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid location data.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update Location Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process location.'
            ], 500);
        }
    }
}

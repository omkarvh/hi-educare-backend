<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use App\Jobs\ProcessGpsPing;

class GpsTrackingController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'imei' => 'required|string',
            'lat' => 'required|numeric|between:-90,90', // More precise validation
            'lng' => 'required|numeric|between:-180,180', // More precise validation
            'speed' => 'nullable|numeric',
            'api_key' => 'required|string', // Require the API Key
        ]);

        // Find the vehicle by IMEI and check the API Key
        $vehicle = Vehicle::where('gps_device_imei', $validated['imei'])
                          ->where('api_token', $validated['api_key'])
                          ->first();

        if (!$vehicle || !$vehicle->tracking_enabled) {
            // Return 401 Unauthorized for bad keys, 404 for inactive devices
            return response()->json(['status' => 'error', 'message' => 'Unauthorized or inactive device'], $vehicle ? 404 : 401);
        }

        // Dispatch the database work to the background queue
        ProcessGpsPing::dispatch($validated);

        // Immediately return a success response to the device
        return response()->json(['status' => 'success']);
    }
}
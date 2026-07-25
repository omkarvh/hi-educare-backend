<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DriverAuthController extends Controller
{
    /**
     * Handle Driver Login
     */
    public function login(Request $request)
    {
        try {
            $request->validate([
                'school_email' => 'required|email',
                'vehicle_number' => 'required|string',
                'password' => 'required|string',
            ]);

            // 1. Find the School by email
            $school = School::where('email', $request->school_email)->first();

            if (!$school) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid school email. Please check and try again.'
                ], 401);
            }

            // 2. Find the Vehicle belonging to that school
            $vehicle = Vehicle::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('vehicle_number', $request->vehicle_number)
                ->first();

            // 3. Verify Vehicle exists and Password matches
            if (!$vehicle) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid vehicle number. Please check and try again.'
                ], 401);
            }

            if (!$vehicle->driver_password) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No driver password has been set for this vehicle. Please contact your school admin.'
                ], 401);
            }

            if (!Hash::check($request->password, $vehicle->getRawOriginal('driver_password'))) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Incorrect password. Please try again.'
                ], 401);
            }

            // 4. Check if Tracking is enabled by Admin
            if (!$vehicle->tracking_enabled) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tracking is currently disabled for this vehicle. Please contact the school admin.'
                ], 403);
            }

            // 5. Check if API token exists
            if (!$vehicle->api_token) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No API token has been generated for this vehicle. Please contact the school admin.'
                ], 403);
            }

            // 6. Success - Return Token and Details
            return response()->json([
                'status' => 'success',
                'message' => 'Driver logged in successfully',
                'data' => [
                    'vehicle_id' => $vehicle->id,
                    'vehicle_number' => $vehicle->vehicle_number,
                    'driver_name' => $vehicle->driver_name ?? 'Driver',
                    'school_name' => $school->name,
                    'api_token' => $vehicle->api_token,
                ]
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please fill in all required fields.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Driver Login Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred. Please try again later.'
            ], 500);
        }
    }

    /**
     * One-tap demo login for the driver app.
     *
     * Hard-gated on config('app.demo_mode'): on a real deployment this 404s so the
     * app never shows the demo button. Picks the first trackable, token-bearing
     * vehicle in the primary demo school and returns the SAME success payload as
     * login(), so the app's existing navigation code works unchanged.
     */
    public function demoLogin(Request $request)
    {
        if (!config('app.demo_mode')) {
            abort(404);
        }

        $currentSchool = config('app.current_school');
        $schoolId = $currentSchool ? $currentSchool->id : 1;

        $school = School::find($schoolId);
        if (!$school) {
            return response()->json([
                'status' => 'error',
                'message' => 'No demo school is available on this server.'
            ], 404);
        }

        $vehicle = Vehicle::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('tracking_enabled', true)
            ->whereNotNull('api_token')
            ->where('api_token', '!=', '')
            ->first();

        if (!$vehicle) {
            return response()->json([
                'status' => 'error',
                'message' => 'No demo vehicle with tracking enabled is available on this server.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Demo driver logged in successfully',
            'demo' => true,
            'data' => [
                'vehicle_id' => $vehicle->id,
                'vehicle_number' => $vehicle->vehicle_number,
                'driver_name' => $vehicle->driver_name ?? 'Demo Driver',
                'school_name' => $school->name,
                'api_token' => $vehicle->api_token,
            ]
        ]);
    }
}

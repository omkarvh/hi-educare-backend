<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class FcmTokenController extends Controller
{
    /**
     * Store or update an FCM device token for the authenticated user.
     */
    public function store(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'device_id' => 'required|string',
            'device_type' => 'nullable|string|in:android,ios,web',
        ]);

        $user = $request->user();
        $school = $user->school;

        // Optionally, check if FCM is enabled for this school
        if (!$school || !$school->fcm_enabled) {
            return response()->json(['message' => 'FCM is not enabled for this school.'], 403);
        }

        // Use updateOrCreate to handle existing tokens for the same device
        // We use 'token' as the unique identifier since 'device_id' does not exist in schema
        $user->fcmDeviceTokens()->updateOrCreate(
            [
                'token' => $request->token,
            ],
            [
                'school_id' => $school->id,
                'platform' => $request->device_type ?? 'android',
                'device_name' => $request->device_name ?? 'Smartphone',
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json(['message' => 'FCM device token registered successfully.']);
    }

    /**
     * Unregister/deactivate an FCM device token (usually called on logout).
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'device_id' => 'required|string',
        ]);

        $request->user()->fcmDeviceTokens()
            ->where('token', $request->device_id)
            ->update(['is_active' => false]);

        return response()->json(['message' => 'FCM device token unregistered successfully.']);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\DriverDevice;
use App\Models\TransportDriver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the driver API.
 *
 * `auth:sanctum` on its own is NOT enough here: it resolves whatever model the
 * presented token belongs to, so a parent's or a teacher's token would sail
 * straight through to the driver endpoints. This asserts three things:
 *
 *  1. the token belongs to a TransportDriver,
 *  2. the driver is still allowed to sign in (not suspended, not left),
 *  3. the handset the token was issued to has not been revoked by the office.
 *
 * (3) is checked per request rather than trusted to token deletion alone, so a
 * revoked phone cannot keep working on a token that was somehow missed.
 */
class EnsureDriverToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $driver = $request->user();

        if (!$driver instanceof TransportDriver) {
            return response()->json([
                'status' => 'error',
                'message' => 'This endpoint is for the driver app.',
            ], 403);
        }

        if (!$driver->canSignIn()) {
            $driver->tokens()->delete();

            return response()->json([
                'status' => 'error',
                'message' => 'This driver account is no longer active. Please contact your school office.',
            ], 403);
        }

        $token = $driver->currentAccessToken();
        $uuid = $this->deviceUuidFromTokenName($token?->name);

        if ($uuid !== null) {
            $device = DriverDevice::withoutGlobalScopes()
                ->where('transport_driver_id', $driver->id)
                ->where('device_uuid', $uuid)
                ->first();

            if ($device && $device->isRevoked()) {
                $token?->delete();

                return response()->json([
                    'status' => 'error',
                    'message' => 'This device has been signed out by your school office.',
                ], 401);
            }

            if ($device && !$device->last_seen_at?->isCurrentMinute()) {
                $device->forceFill(['last_seen_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }

    /** Tokens are named `driver-device:<uuid>` by DriverAuthController::issueSession(). */
    protected function deviceUuidFromTokenName(?string $name): ?string
    {
        if ($name === null || !str_starts_with($name, 'driver-device:')) {
            return null;
        }

        $uuid = substr($name, strlen('driver-device:'));

        return ($uuid === '' || $uuid === 'unknown') ? null : $uuid;
    }
}

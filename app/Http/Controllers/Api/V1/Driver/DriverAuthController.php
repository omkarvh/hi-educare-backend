<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverDevice;
use App\Models\School;
use App\Models\TransportDriver;
use App\Models\TransportSetting;
use App\Models\Vehicle;
use App\Services\FcmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DriverAuthController extends Controller
{
    /**
     * Driver login.
     *
     * Two shapes are accepted on the same route so that old app builds keep
     * working through the transition:
     *
     *   NEW      { login_code, pin, device? }
     *   LEGACY   { school_email, vehicle_number, password }
     *
     * The legacy shape is gated per school on transport_settings.legacy_driver_login
     * and is scheduled for removal — it forces the school's admin email address
     * into the hands of every driver, and issues a permanent, unrevocable token.
     */
    public function login(Request $request)
    {
        if ($request->filled('login_code')) {
            return $this->loginWithCode($request);
        }

        return $this->legacyLogin($request);
    }

    /**
     * Login ID + PIN. The code is globally unique, so it identifies the school
     * by itself and the app never asks for one.
     */
    protected function loginWithCode(Request $request)
    {
        try {
            $request->validate([
                'login_code' => 'required|string|max:20',
                'pin' => 'required|string|max:64',
                'device.uuid' => 'nullable|string|max:120',
                'device.platform' => 'nullable|string|max:20',
                'device.model' => 'nullable|string|max:120',
                'device.app_version' => 'nullable|string|max:30',
                'device.fcm_token' => 'nullable|string|max:255',
            ]);

            $driver = TransportDriver::withoutGlobalScopes()
                ->where('login_code', $this->normaliseCode($request->input('login_code')))
                ->first();

            // Deliberately identical message for "no such code" and "wrong PIN".
            // The code space is globally enumerable, so distinguishing them would
            // turn this endpoint into an oracle for which codes exist.
            $invalid = response()->json([
                'status' => 'error',
                'message' => 'Incorrect Driver ID or PIN. Please try again.',
            ], 401);

            if (!$driver || !$driver->hasPin()) {
                return $invalid;
            }

            if (!Hash::check($request->input('pin'), $driver->getRawOriginal('pin'))) {
                return $invalid;
            }

            if (!$driver->canSignIn()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $driver->status === TransportDriver::STATUS_LEFT
                        ? 'This driver account is closed. Please contact your school office.'
                        : 'This driver account is suspended. Please contact your school office.',
                ], 403);
            }

            return $this->issueSession($driver, $request);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please enter your Driver ID and PIN.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Driver Login Error: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred. Please try again later.',
            ], 500);
        }
    }

    /**
     * First-run setup from the QR the admin displays or prints.
     *
     * The driver types nothing: they scan, then choose their own PIN. This is the
     * preferred path precisely because a PIN nobody read out cannot be overheard.
     */
    public function enrol(Request $request)
    {
        try {
            $request->validate([
                'enrolment_token' => 'required|string|max:64',
                'pin' => 'required|string|min:4|max:12|confirmed',
                'device.uuid' => 'nullable|string|max:120',
                'device.platform' => 'nullable|string|max:20',
                'device.model' => 'nullable|string|max:120',
                'device.app_version' => 'nullable|string|max:30',
                'device.fcm_token' => 'nullable|string|max:255',
            ]);

            $driver = TransportDriver::withoutGlobalScopes()
                ->where('enrolment_token', $request->input('enrolment_token'))
                ->first();

            if (!$driver || !$driver->enrolmentTokenIsValid()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This setup code has expired. Please ask your school office for a new one.',
                ], 401);
            }

            if (!$driver->canSignIn()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This driver account is not active. Please contact your school office.',
                ], 403);
            }

            $driver->pin = $request->input('pin');
            $driver->save();
            $driver->clearEnrolmentToken();

            return $this->issueSession($driver, $request);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please choose a PIN of at least 4 digits and confirm it.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Driver Enrolment Error: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred. Please try again later.',
            ], 500);
        }
    }

    /**
     * Current driver + the capability set the app renders from (§2.1).
     */
    public function me(Request $request)
    {
        $driver = $request->user();

        return response()->json([
            'status' => 'success',
            'data' => $this->sessionPayload($driver, null),
        ]);
    }

    /** Revokes only the calling device's token, never the driver's other phones. */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['status' => 'success', 'message' => 'Signed out.']);
    }

    public function changePin(Request $request)
    {
        try {
            $request->validate([
                'current_pin' => 'required|string|max:64',
                'pin' => 'required|string|min:4|max:12|confirmed',
            ]);

            $driver = $request->user();

            if (!Hash::check($request->input('current_pin'), $driver->getRawOriginal('pin'))) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Your current PIN is incorrect.',
                ], 422);
            }

            $driver->pin = $request->input('pin');
            $driver->save();

            return response()->json(['status' => 'success', 'message' => 'PIN updated.']);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please choose a PIN of at least 4 digits and confirm it.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /** Refresh push token / app version without a full re-login. */
    public function registerDevice(Request $request)
    {
        $request->validate([
            'device.uuid' => 'required|string|max:120',
            'device.platform' => 'nullable|string|max:20',
            'device.model' => 'nullable|string|max:120',
            'device.app_version' => 'nullable|string|max:30',
            'device.fcm_token' => 'nullable|string|max:255',
        ]);

        $this->touchDevice($request->user(), $request->input('device', []));

        return response()->json(['status' => 'success']);
    }

    /**
     * One-tap demo login for the driver app.
     *
     * Hard-gated on config('app.demo_mode'): on a real deployment this 404s so the
     * app never shows the demo button. Prefers a seeded demo DRIVER; falls back to
     * the legacy vehicle-token payload so the demo keeps working on a server whose
     * demo data predates driver identities.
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
                'message' => 'No demo school is available on this server.',
            ], 404);
        }

        $driver = TransportDriver::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('status', TransportDriver::STATUS_ACTIVE)
            ->first();

        if ($driver) {
            $response = $this->issueSession($driver, $request);
            $data = $response->getData(true);
            $data['demo'] = true;
            $data['message'] = 'Demo driver logged in successfully';

            return response()->json($data, 200);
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
                'message' => 'No demo driver or trackable vehicle is available on this server.',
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
                'school_id' => $school->id,
                'school_name' => $school->name,
                'school' => [
                    'name' => $school->name,
                    'phone' => $school->phone,
                    'email' => $school->email,
                    'address' => $school->address,
                ],
                'api_token' => $vehicle->api_token,
            ],
        ]);
    }

    /**
     * LEGACY: school email + vehicle number + per-vehicle password.
     *
     * Retained only so drivers who have not updated the app are not stranded on
     * upgrade day. It hands the school's admin email to every driver and returns
     * vehicles.api_token — a permanent credential shared with the hardware GPS
     * tracker and impossible to revoke for one phone.
     */
    protected function legacyLogin(Request $request)
    {
        try {
            $request->validate([
                'school_email' => 'required|email',
                'vehicle_number' => 'required|string',
                'password' => 'required|string',
            ]);

            $school = School::where('email', $request->school_email)->first();

            if (!$school) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid school email. Please check and try again.',
                ], 401);
            }

            if (!TransportSetting::forSchool($school->id)->legacy_driver_login) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This school now uses Driver ID sign-in. Please update the app and sign in with the Driver ID and PIN given by your school office.',
                ], 403);
            }

            $vehicle = Vehicle::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('vehicle_number', $request->vehicle_number)
                ->first();

            if (!$vehicle) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid vehicle number. Please check and try again.',
                ], 401);
            }

            if (!$vehicle->driver_password) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No driver password has been set for this vehicle. Please contact your school admin.',
                ], 401);
            }

            if (!Hash::check($request->password, $vehicle->getRawOriginal('driver_password'))) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Incorrect password. Please try again.',
                ], 401);
            }

            if (!$vehicle->tracking_enabled) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tracking is currently disabled for this vehicle. Please contact the school admin.',
                ], 403);
            }

            if (!$vehicle->api_token) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No API token has been generated for this vehicle. Please contact the school admin.',
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Driver logged in successfully',
                'data' => [
                    'vehicle_id' => $vehicle->id,
                    'vehicle_number' => $vehicle->vehicle_number,
                    'driver_name' => $vehicle->driver_name ?? 'Driver',
                    // school_id lets the app ask /branding for THIS school's
                    // driver brand; without it drivers were stuck on the
                    // platform brand forever (per-app-branding-plan.md D4).
                    'school_id' => $school->id,
                    'school_name' => $school->name,
                    // Same block the driver-token path returns, so a school
                    // still on legacy sign-in gets the contact card too.
                    'school' => [
                        'name' => $school->name,
                        'phone' => $school->phone,
                        'email' => $school->email,
                        'address' => $school->address,
                    ],
                    'api_token' => $vehicle->api_token,
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please fill in all required fields.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Driver Login Error: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred. Please try again later.',
            ], 500);
        }
    }

    /**
     * Mint a Sanctum token for this handset and return the session payload.
     *
     * One token per device: signing in on a new phone does not sign the driver
     * out of the old one, but revoking a device kills exactly that phone.
     */
    protected function issueSession(TransportDriver $driver, Request $request)
    {
        $device = $this->touchDevice($driver, $request->input('device', []));

        // A sign-in that carries no device is a degraded session and must not
        // pass unremarked: with no driver_devices row the office cannot revoke
        // the handset, /heartbeat answers 404 so §7 Layer 5 liveness is dead,
        // and every such session shares the token name below — so a second
        // device-less sign-in silently revokes the first. The demo endpoint did
        // exactly this for months and nothing anywhere said so.
        if (! $device) {
            Log::warning('Driver session issued with no device block', [
                'driver_id' => $driver->id,
                'school_id' => $driver->school_id,
                'path' => $request->path(),
            ]);
        }

        // Replace any token previously issued to this same handset so a
        // re-install does not leave a live token behind.
        $tokenName = 'driver-device:' . ($device?->device_uuid ?? 'unknown');
        $driver->tokens()->where('name', $tokenName)->delete();

        $token = $driver->createToken($tokenName, ['driver'])->plainTextToken;

        $driver->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Driver logged in successfully',
            'data' => $this->sessionPayload($driver, $token),
        ]);
    }

    protected function sessionPayload(TransportDriver $driver, ?string $token): array
    {
        $settings = TransportSetting::forSchool($driver->school_id);
        $school = School::find($driver->school_id);
        $mode = $driver->effectiveAppMode();

        $payload = [
            'driver_id' => $driver->id,
            'driver_name' => $driver->name,
            'login_code' => $driver->login_code,
            'phone' => $driver->phone,
            'school_id' => $driver->school_id,
            'school_name' => $school?->name,

            // Who the driver is actually driving for, and how to reach them.
            //
            // Nothing in the app said which school it belonged to — a relief
            // driver holding a handed-over phone had no way to tell, and no way
            // to reach the office from inside the app when a bus broke down.
            // Kept alongside the flat `school_name` rather than replacing it, so
            // an older app build is unaffected.
            'school' => $school ? [
                'name' => $school->name,
                'phone' => $school->phone,
                'email' => $school->email,
                'address' => $school->address,
            ] : null,

            // The app shows this and, more importantly, knows whether tracking
            // can work at all. Null means the office has not assigned a bus yet.
            'vehicle' => $driver->vehicle ? [
                'id' => $driver->vehicle->id,
                'vehicle_number' => $driver->vehicle->vehicle_number,
                'model' => $driver->vehicle->model,
                'tracking_enabled' => (bool) $driver->vehicle->tracking_enabled,
                'is_trip_active' => (bool) $driver->vehicle->is_trip_active,
            ] : null,

            // The app renders from these rather than hardcoding a mode, so a
            // school can change what its drivers see without a new release.
            'capabilities' => [
                'app_mode' => $mode,
                'can_mark_boarding' => $mode === 'full',
                'can_view_student_photo' => (bool) $settings->driver_can_view_student_photo,
                'can_view_guardian_phone' => (bool) $settings->driver_can_view_guardian_phone,
            ],

            // Firebase client config for THIS package.
            //
            // The driver app has no google-services.json — it initialises
            // Firebase from this payload, exactly like the parent app — so
            // without it the handset never obtains an FCM token, and the §7
            // reminder ladder's driver rungs (T-30 re-arm, T-10, overdue) push
            // to an empty token list and vanish silently.
            //
            // 'driver' resolves the driver package's own App ID; a deployment
            // that has not registered one inherits the parent app's config,
            // which is what every install did before this existed.
            'firebase_config' => app(FcmService::class)->appConfigFor($school, 'driver'),
        ];

        if ($token !== null) {
            $payload['token'] = $token;
        }

        return $payload;
    }

    /**
     * Record (or refresh) the handset this driver is signing in from.
     *
     * A device revoked by the office stays revoked: signing in again re-activates
     * it only because that sign-in required a valid PIN, which is the same bar as
     * the original enrolment.
     */
    protected function touchDevice(TransportDriver $driver, array $device): ?DriverDevice
    {
        $uuid = $device['uuid'] ?? null;

        if (blank($uuid)) {
            return null;
        }

        return DriverDevice::withoutGlobalScopes()->updateOrCreate(
            [
                'transport_driver_id' => $driver->id,
                'device_uuid' => $uuid,
            ],
            [
                'school_id' => $driver->school_id,
                'platform' => $device['platform'] ?? null,
                'model' => $device['model'] ?? null,
                'app_version' => $device['app_version'] ?? null,
                'fcm_token' => $device['fcm_token'] ?? null,
                'last_seen_at' => now(),
                'revoked_at' => null,
                'revoked_reason' => null,
            ]
        );
    }

    /** Accepts 48217734, 4821-7734 or "4821 7734" — all the same code. */
    protected function normaliseCode(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw);

        if (strlen($digits) === 8) {
            return substr($digits, 0, 4) . '-' . substr($digits, 4);
        }

        return trim($raw);
    }
}

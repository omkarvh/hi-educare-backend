<?php

namespace App\Http\Controllers\Api\V1\Biometric;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBiometricAttendance;
use App\Models\School\BiometricDevice;
use App\Models\School\BiometricLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class BiometricWebhookController extends Controller
{
    private function authenticateDevice(Request $request): ?BiometricDevice
    {
        // 1. Bearer Token Auth (Existing)
        $token = $request->bearerToken();
        if ($token && strlen($token) >= 16) {
            $device = BiometricDevice::where(function($q) use ($token) {
                    $q->where('api_token', $token)
                      ->orWhere('stream_key', $token);
                })
                ->whereIn('push_mode', ['push', 'camera'])
                ->where('status', 'active')
                ->first();
            if ($device) return $device;
        }

        // 2. HTTP Basic Auth (Manufacturer Format - e.g., TimeWatch)
        // Some machines send UserName/Password in Basic Auth header
        $user = $request->getUser();
        $pass = $request->getPassword();
        if ($user && $pass) {
            // Check if Password matches an API token OR if User matches SerialNo
            $device = BiometricDevice::where(function($q) use ($user, $pass) {
                    $q->where('api_token', $pass)
                      ->orWhere('serial_number', $user);
                })
                ->whereIn('push_mode', ['push', 'camera'])
                ->where('status', 'active')
                ->first();
            if ($device) return $device;
        }

        // 3. Body-based Serialno Auth (Manufacturer Format)
        $serial = $request->input('DeviceSerialno') ?? $request->input('DeviceID') ?? $request->input('deviceSerialno') ?? $request->input('deviceID');
        if ($serial) {
            return BiometricDevice::where('serial_number', $serial)
                ->whereIn('push_mode', ['push', 'camera'])
                ->where('status', 'active')
                ->first();
        }

        return null;
    }

    /**
     * Receive attendance logs from modern biometric devices.
     */
    public function pushLog(Request $request): JsonResponse
    {
        // DEBUG: Log all incoming raw requests to help the user verify connection
        Log::info("BiometricWebhook: Incoming Request", [
            'ip' => $request->ip(),
            'headers' => $request->headers->all(),
            'body' => $request->all()
        ]);

        // 1. Authenticate device
        $device = $this->authenticateDevice($request);

        if (!$device) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid or inactive device identification.',
            ], 401);
        }

        // 2. Detect Format & Normalize
        $isManufacturerFormat = ($request->has('DeviceID') || $request->has('deviceID')) && ($request->has('EmployeeID') || $request->has('employeeID'));
        
        if ($isManufacturerFormat) {
            $employeeId = $request->input('EmployeeID') ?? $request->input('employeeID');
            $date = $request->input('Date') ?? $request->input('date');
            $time = $request->input('Time') ?? $request->input('time');
            $modeOfPunch = $request->input('ModeOfPunch') ?? $request->input('modeofPunch') ?? '1';
            $punchStatus = $request->input('PunchStatus') ?? $request->input('punchStatus') ?? 'true';

            $logs = [[
                'user_id' => $employeeId,
                'timestamp' => $date . ' ' . $time,
                'verify_mode' => strtolower($modeOfPunch) == 'face' ? 4 : 1, // Face or Finger
                'status' => strtolower($punchStatus) === 'true' ? 0 : 1,
            ]];
        } else {
            // Standard bulk logs format
            $validator = Validator::make($request->all(), [
                'logs' => 'required|array|min:1|max:500',
                'logs.*.user_id' => 'required|string|max:50',
                'logs.*.timestamp' => 'required|date',
                'logs.*.verify_mode' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Validation failed.',
                    'details' => $validator->errors(),
                ], 422);
            }
            $logs = $request->input('logs');
        }

        $schoolId = $device->school_id;
        $deviceId = $device->id;

        // 3. Update device last_synced_at
        $device->update(['last_synced_at' => now()]);

        // 4. Insert logs with deduplication
        $newInserted = 0;
        $duplicateSkipped = 0;

        foreach ($logs as $logData) {
            try {
                $userId = trim((string) $logData['user_id']);
                $timestamp = \Carbon\Carbon::parse($logData['timestamp'])->toDateTimeString();

                // Dedup: Atomic 5-minute cache lock to prevent ultra-fast burst punches (bypasses DB lag/concurrency issues)
                $cacheKey = "bio_punch_{$schoolId}_{$deviceId}_{$userId}";

                if (!\Illuminate\Support\Facades\Cache::add($cacheKey, true, now()->addMinutes(5))) {
                    $duplicateSkipped++;
                    continue;
                }

                // Handle optional snapshot evidence from camera-based detections
                $snapshotPath = null;
                if (!empty($logData['snapshot_b64'])) {
                    $imageData = base64_decode($logData['snapshot_b64']);
                    if ($imageData !== false) {
                        $date = now()->format('Y-m-d');
                        $filename = now()->format('His') . '_' . $userId . '_' . uniqid() . '.jpg';
                        $relativePath = "biometric-snapshots/{$schoolId}/{$date}/{$filename}";
                        Storage::disk('public')->put($relativePath, $imageData);
                        $snapshotPath = $relativePath;
                    }
                }

                // Merge extra fields into raw_data for audit trail
                $rawPayload = $isManufacturerFormat ? $request->all() : $logData;
                if ($snapshotPath) {
                    $rawPayload['_snapshot_path'] = $snapshotPath;
                }
                if (isset($logData['confidence'])) {
                    $rawPayload['_confidence'] = $logData['confidence'];
                }
                if (isset($logData['is_live'])) {
                    $rawPayload['_is_live'] = $logData['is_live'];
                }

                BiometricLog::create([
                    'school_id' => $schoolId,
                    'biometric_device_id' => $deviceId,
                    'user_id' => $userId,
                    'timestamp' => $timestamp,
                    'status' => $logData['status'] ?? 0,
                    'verification_mode' => $logData['verify_mode'] ?? 1,
                    'raw_data' => json_encode($rawPayload),
                    'is_processed' => false,
                ]);

                $newInserted++;
            } catch (\Throwable $e) {
                Log::error("BiometricWebhook: Failed to insert log", [
                    'device_id' => $deviceId,
                    'school_id' => $schoolId,
                    'log_data' => $logData,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 5. Dispatch processing job if new logs were inserted
        if ($newInserted > 0) {
            ProcessBiometricAttendance::dispatch();
        }

        // 6. Return specific response format
        if ($isManufacturerFormat) {
            return response()->json([
                'isSuccess' => 'Y',
                'outputMessage' => 'Added Successfuly'
            ]);
        }

        return response()->json([
            'success' => true,
            'total_received' => count($logs),
            'new_inserted' => $newInserted,
            'duplicates_skipped' => $duplicateSkipped,
        ]);
    }
}

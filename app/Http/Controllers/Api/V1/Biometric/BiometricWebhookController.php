<?php

namespace App\Http\Controllers\Api\V1\Biometric;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBiometricAttendance;
use App\Models\School\BiometricDevice;
use App\Models\School\BiometricLog;
use App\Services\Biometric\LogDeduplicator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class BiometricWebhookController extends Controller
{
    private function authenticateDevice(Request $request): ?BiometricDevice
    {
        $device = null;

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
        }

        // 2. HTTP Basic Auth (Manufacturer Format - e.g., TimeWatch)
        // Some machines send UserName/Password in Basic Auth header
        if (!$device) {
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
            }
        }

        // 3. Body-based Serialno Auth (Manufacturer Format)
        if (!$device) {
            $serial = $request->input('DeviceSerialno') ?? $request->input('DeviceID') ?? $request->input('deviceSerialno') ?? $request->input('deviceID');
            if ($serial) {
                $device = BiometricDevice::where('serial_number', $serial)
                    ->whereIn('push_mode', ['push', 'camera'])
                    ->where('status', 'active')
                    ->first();
            }
        }

        // Optional per-device IP allowlist (shared with the iclock path). Empty
        // list = no restriction, so token-authenticated devices are unaffected.
        if ($device && !\App\Http\Controllers\Api\V1\Biometric\IclockController::ipAllowed($request->ip(), $device->allowed_ips)) {
            return null;
        }

        return $device;
    }

    /**
     * Receive attendance logs from modern biometric devices.
     */
    public function pushLog(Request $request): JsonResponse
    {
        // Do NOT log headers at INFO — they carry Bearer tokens / Basic-auth
        // passwords, and this fires on every punch. Full body only at DEBUG,
        // behind the log level, so production logs stay clean and secret-free.
        Log::debug('BiometricWebhook: incoming', [
            'ip' => $request->ip(),
            'body' => $request->all(),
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

        // A device flagged monitoring-only must not silently create attendance.
        if ($device->is_attendance === false) {
            return response()->json([
                'success' => false,
                'error' => 'This device is not configured for attendance capture.',
            ], 422);
        }

        // Dry-run (used by the in-panel API Playground): validate + normalize and
        // report what WOULD happen, without persisting anything.
        if ($request->boolean('dry_run')) {
            return response()->json([
                'success' => true,
                'dry_run' => true,
                'device' => ['id' => $device->id, 'name' => $device->name],
                'format_detected' => $isManufacturerFormat ? 'native_manufacturer' : 'bulk',
                'normalized' => array_map(fn ($l) => [
                    'user_id' => trim((string) ($l['user_id'] ?? '')),
                    'timestamp' => isset($l['timestamp']) ? \Carbon\Carbon::parse($l['timestamp'])->toDateTimeString() : null,
                    'status' => $l['status'] ?? 0,
                    'verify_mode' => $l['verify_mode'] ?? 1,
                ], $logs),
            ]);
        }

        $deduper = app(LogDeduplicator::class);

        \App\Services\Biometric\DeviceHealthService::recordInbound($device->id, [
            'ok' => true,
            'transport' => 'json_push',
            'format' => $isManufacturerFormat ? 'native_manufacturer' : 'bulk',
            'detail' => count($logs) . ' record(s)',
        ]);

        // 3. Update device last_synced_at
        $device->update(['last_synced_at' => now(), 'last_error' => null]);

        // 4. Insert logs with deduplication
        $newInserted = 0;
        $duplicateSkipped = 0;

        foreach ($logs as $logData) {
            try {
                $userId = trim((string) $logData['user_id']);
                $timestamp = \Carbon\Carbon::parse($logData['timestamp'])->toDateTimeString();

                if ($deduper->isDuplicate($schoolId, $deviceId, $userId, $timestamp)) {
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

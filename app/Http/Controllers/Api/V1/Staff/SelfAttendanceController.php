<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\StaffAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SelfAttendanceController extends Controller
{
    /**
     * Get current day attendance status
     */
    public function status(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $staff = $user->staff;
        $school = $user->school;
        
        if (!$staff || !$school) {
            return response()->json(['message' => 'Staff or School profile not found.'], 404);
        }

        $now = Carbon::now($school->timezone ?? config('app.timezone'));
        $today = $now->format('Y-m-d');

        $attendance = StaffAttendance::where('school_id', $school->id)
            ->where('staff_id', $staff->id)
            ->where('attendance_date', $today)
            ->first();

        return response()->json([
            'status' => 'success',
            'data' => $this->presentAttendance($attendance),
            'school_settings' => [
                'geolocation_enabled' => $school->staff_attendance_geolocation_enabled,
                'punch_in_start' => $school->staff_punch_in_start,
                'punch_in_end' => $school->staff_punch_in_end,
                'punch_out_start' => $school->staff_punch_out_start,
                'punch_out_end' => $school->staff_punch_out_end,
                // App renders punch times in this zone instead of the device zone.
                'timezone' => $school->timezone ?? config('app.timezone'),
            ]
        ]);
    }

    /**
     * Handle Staff Punch In / Punch Out
     */
    public function punch(Request $request)
    {
        $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'is_mocked' => 'nullable|boolean',
            'device_uuid' => 'nullable|string|max:64',
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $staff = $user->staff;
        $school = $user->school;

        if (!$staff || !$school) {
            return response()->json(['message' => 'Staff or School profile not found.'], 404);
        }

        $now = Carbon::now($school->timezone ?? config('app.timezone'));
        $today = $now->format('Y-m-d');
        $currentTime = $now->format('H:i:s');

        $isMocked = $request->boolean('is_mocked');
        $deviceUuid = $request->input('device_uuid');
        $accuracy = $request->input('accuracy');

        // 0. Reject spoofed GPS (mock-location apps / developer "set location").
        if ($isMocked) {
            return response()->json([
                'message' => 'Mock/fake location detected. Please turn off developer location spoofing and try again.'
            ], 403);
        }

        // 0b. DEVICE BINDING (enforced at punch only, never at login).
        // A staff member's attendance is locked to the first device they punch
        // from, so one person can't mark attendance for several colleagues on a
        // single phone. An admin clears `bound_device_uuid` (Reset Device button)
        // to authorise a genuine device change. Only enforced when the app sends
        // a device_uuid (older builds keep working).
        if ($deviceUuid) {
            if (empty($user->bound_device_uuid)) {
                // First punch from a device binds it — but only if no other staff
                // has already registered this exact device for attendance.
                $deviceTaken = User::where('bound_device_uuid', $deviceUuid)
                    ->where('id', '!=', $user->id)
                    ->exists();

                if ($deviceTaken) {
                    return response()->json([
                        'message' => 'This device is already registered for another staff member\'s attendance. Contact administration.'
                    ], 403);
                }

                $user->forceFill(['bound_device_uuid' => $deviceUuid])->save();
            } elseif (!hash_equals($user->bound_device_uuid, $deviceUuid)) {
                return response()->json([
                    'message' => 'Attendance can only be marked from your registered device. Contact administration to reset it.'
                ], 403);
            }
        }

        // 1. Check Geolocation (if enabled by school)
        $locationStatus = 'valid';
        if ($school->staff_attendance_geolocation_enabled) {
            if (!$request->latitude || !$request->longitude) {
                return response()->json(['message' => 'Location data is required by your school for attendance.'], 400);
            }

            // Prefer staff-specific override, fallback to global school setting
            $targetLat = $staff->attendance_lat ?? $school->latitude;
            $targetLng = $staff->attendance_lng ?? $school->longitude;
            $allowedRadius = $staff->attendance_radius ?? $school->attendance_radius ?? 500; // Default 500m

            if (!$targetLat || !$targetLng) {
                // If the school enabled the feature but forgot to set the coords, we can't block log, or we block it?
                // Let's log it as missing config but allow, or block. Safer to block to force admin to configure it.
                return response()->json(['message' => 'Campus coordinates not configured by Admin. Please contact the school.'], 400);
            }

            $distance = $this->calculateHaversineDistance(
                (float)$request->latitude, (float)$request->longitude,
                (float)$targetLat, (float)$targetLng
            );

            if ($distance > $allowedRadius) {
                return response()->json([
                    'message' => "You are too far from the campus. Allowed radius is {$allowedRadius}m, but you are " . round($distance) . "m away."
                ], 403);
            }
            $locationStatus = 'verified_gps_' . round($distance) . 'm';
        }

        // 2. Determine Action (Punch In vs Punch Out)
        $attendance = StaffAttendance::where('school_id', $school->id)
            ->where('staff_id', $staff->id)
            ->where('attendance_date', $today)
            ->first();

        if (!$attendance) {
            // --- ACTION: PUNCH IN ---
            // Validate Time Window for Punch In
            if ($school->staff_punch_in_start && $school->staff_punch_in_end) {
                if ($currentTime < $school->staff_punch_in_start || $currentTime > $school->staff_punch_in_end) {
                    return response()->json([
                        'message' => "Punch In is only allowed between " . Carbon::parse($school->staff_punch_in_start)->format('h:i A') . " and " . Carbon::parse($school->staff_punch_in_end)->format('h:i A')
                    ], 403);
                }
            }

            // Create Punch In Record
            $attendance = StaffAttendance::create([
                'school_id' => $school->id,
                'staff_id' => $staff->id,
                'attendance_date' => $today,
                'status' => 'present',
                'method' => 'app',
                'remarks' => 'Self Punched In',
                'punch_in_time' => $now,
                'punch_in_lat' => $request->latitude,
                'punch_in_lng' => $request->longitude,
                'punch_in_ip' => $request->ip(),
                'punch_in_device_uuid' => $deviceUuid,
                'punch_in_is_mocked' => $isMocked,
                'punch_in_accuracy' => $accuracy,
                'location_status' => $locationStatus
            ]);

            return response()->json([
                'message' => 'Punched In successfully!',
                'data' => $this->presentAttendance($attendance)
            ]);

        } else if (!$attendance->punch_out_time) {
            // --- ACTION: PUNCH OUT ---
            // Validate Time Window for Punch Out
            if ($school->staff_punch_out_start && $school->staff_punch_out_end) {
                if ($currentTime < $school->staff_punch_out_start || $currentTime > $school->staff_punch_out_end) {
                    return response()->json([
                        'message' => "Punch Out is only allowed between " . Carbon::parse($school->staff_punch_out_start)->format('h:i A') . " and " . Carbon::parse($school->staff_punch_out_end)->format('h:i A')
                    ], 403);
                }
            }

            // Update Punch Out Record
            $attendance->update([
                'punch_out_time' => $now,
                'punch_out_lat' => $request->latitude,
                'punch_out_lng' => $request->longitude,
                'punch_out_ip' => $request->ip(),
                'punch_out_device_uuid' => $deviceUuid,
                'punch_out_is_mocked' => $isMocked,
                'punch_out_accuracy' => $accuracy,
                'location_status' => $attendance->location_status . ' | out: ' . $locationStatus
            ]);

            return response()->json([
                'message' => 'Punched Out successfully!',
                'data' => $this->presentAttendance($attendance)
            ]);
            
        } else {
            // --- ACTION: ALREADY COMPLETED ---
            return response()->json([
                'message' => 'You have already completed your attendance punch sequence for today.',
                'data' => $this->presentAttendance($attendance)
            ], 400); // Or 200 depending on how app interprets it
        }
    }

    /**
     * Serialize an attendance row for the app, emitting punch timestamps as
     * UTC ISO-8601 (e.g. 2026-06-14T04:00:00+00:00). The app renders these in
     * the school timezone, so the punch time and live shift timer are correct
     * regardless of the device's clock/timezone.
     */
    private function presentAttendance(?StaffAttendance $attendance): ?array
    {
        if (!$attendance) {
            return null;
        }

        $data = $attendance->toArray();
        $data['punch_in_time'] = $attendance->punch_in_time
            ? $attendance->punch_in_time->clone()->utc()->toIso8601String()
            : null;
        $data['punch_out_time'] = $attendance->punch_out_time
            ? $attendance->punch_out_time->clone()->utc()->toIso8601String()
            : null;

        return $data;
    }

    /**
     * Calculates the great-circle distance between two points, with
     * the Haversine formula.
     * @return float Distance in meters
     */
    private function calculateHaversineDistance($latFrom, $lonFrom, $latTo, $lonTo)
    {
        $earthRadius = 6371000; // Radius of the earth in meters

        $latDelta = deg2rad($latTo - $latFrom);
        $lonDelta = deg2rad($lonTo - $lonFrom);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos(deg2rad($latFrom)) * cos(deg2rad($latTo)) *
            sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}


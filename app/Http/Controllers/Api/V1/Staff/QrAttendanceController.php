<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Exceptions\QrResolveException;
use App\Http\Controllers\Controller;
use App\Models\QrAttendanceSetting;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Attendance\QrPunchContext;
use App\Services\Attendance\QrPunchCoordinator;
use App\Services\Attendance\QrTokenService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Staff-app QR / barcode attendance scanner ("Plan B").
 *
 * JSON-only sibling of the web kiosk (School\Attendance\QrAttendanceController). The
 * web version returns rendered Blade (`profile_html`) which is useless to Flutter, so
 * this controller shares the *services* — QrTokenService for identity and
 * QrPunchCoordinator for the who-may-mark-whom decision — not the controller.
 *
 * Security model in §4A of docs/qr-attendance-staff-app-scanner-plan.md. Route
 * middleware only decides "may this user scan at all"; the scope of a punch
 * (whole-school vs own sections, student vs staff, self-mark block, geofence) is
 * enforced by QrPunchCoordinator::authorizeAndPunch().
 */
class QrAttendanceController extends Controller
{
    public function __construct(
        private QrTokenService $tokens,
        private QrPunchCoordinator $coordinator,
    ) {}

    /** Per-school scanner configuration + this operator's capabilities. */
    public function config(Request $request): JsonResponse
    {
        $user    = $request->user();
        $setting = $this->settingOrDefault();
        $school  = $user->school;

        $geofenceRequired = (bool) ($school->staff_attendance_geolocation_enabled ?? false);

        return response()->json([
            'status' => true,
            'data'   => [
                'auto_attendance'       => (bool) $setting->auto_attendance,
                'scan_cooldown_seconds' => (int) $setting->scan_cooldown_seconds,
                'require_signed_token'  => (bool) $setting->require_signed_token,
                'allowed_formats'       => $setting->formats(),
                'school_timezone'       => $school->timezone ?? config('app.timezone'),

                'scan_mode'         => $user->can('qr_attendance.mark') ? 'gate' : 'classroom',
                'can_mark_students' => $user->can('qr_attendance.mark') || $user->can('qr_attendance.mark.own'),
                'can_mark_staff'    => $user->can('qr_attendance.mark.staff'),

                'geofence_required'        => $geofenceRequired,
                'device_binding_required'  => false, // §6.1a — allow-list deferred

                'high_assurance' => (bool) $setting->require_signed_token && $geofenceRequired,
            ],
        ]);
    }

    /**
     * Resolve a scanned code → structured profile + today's state. Read-only: never
     * writes. The app calls punch() with location to actually mark.
     */
    public function resolve(Request $request): JsonResponse
    {
        $request->validate(['code' => 'required|string|max:255']);

        $user     = $request->user();
        $setting  = $this->settingOrDefault();
        $schoolId = (int) $user->school_id;

        try {
            $resolved = $this->tokens->resolve(
                $schoolId,
                (string) $request->input('code'),
                (bool) $setting->require_signed_token
            );
        } catch (QrResolveException $e) {
            return response()->json([
                'status'  => false,
                'reason'  => $e->reason,
                'message' => $this->coordinator->reasonMessage($e->reason),
            ], 422);
        }

        $today = $this->todayState($resolved['type'], $resolved['model'], $schoolId);

        return response()->json([
            'status' => true,
            'data'   => array_merge(
                $this->profile($resolved['type'], $resolved['model']),
                [
                    'type'             => $resolved['type'],
                    'id'               => (int) $resolved['id'],
                    'already_complete' => $today['complete'],
                    'today'            => [
                        'in'     => $today['in'],
                        'out'    => $today['out'],
                        'status' => $today['status'],
                    ],
                    'can_mark' => $this->coordinator->operatorMayMark($user, $resolved['type'], $resolved['model']),
                ]
            ),
        ]);
    }

    /**
     * Mark attendance for a resolved record. Identity + authority are re-derived
     * server-side; the client's type/id are only a lookup key.
     */
    public function punch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type'        => 'required|in:student,staff',
            'id'          => 'required|integer',
            'status'      => 'nullable|in:Present,Late,Half Day,Absent',
            'scanned_at'  => 'nullable|date',
            'latitude'    => 'nullable|numeric|between:-90,90',
            'longitude'   => 'nullable|numeric|between:-180,180',
            'accuracy'    => 'nullable|numeric|min:0',
            'is_mocked'   => 'nullable|boolean',
            'device_uuid' => 'nullable|string|max:64',
        ]);

        $user     = $request->user();
        $schoolId = (int) $user->school_id;

        // Re-load the record within this school — never trust the client's identity.
        $model = $validated['type'] === 'student'
            ? Student::where('school_id', $schoolId)->where('status', 'active')->find($validated['id'])
            : Staff::where('school_id', $schoolId)->find($validated['id']);

        if (!$model) {
            return response()->json([
                'status'  => false,
                'reason'  => QrResolveException::NOT_FOUND,
                'message' => $this->coordinator->reasonMessage(QrResolveException::NOT_FOUND),
            ], 422);
        }

        $ctx = new QrPunchContext(
            operator:       $user,
            latitude:       $request->has('latitude') ? (float) $request->input('latitude') : null,
            longitude:      $request->has('longitude') ? (float) $request->input('longitude') : null,
            accuracy:       $request->has('accuracy') ? (float) $request->input('accuracy') : null,
            isMocked:       $request->boolean('is_mocked'),
            deviceUuid:     $validated['device_uuid'] ?? null,
            scannedAt:      isset($validated['scanned_at']) ? Carbon::parse($validated['scanned_at']) : null,
            statusOverride: $validated['status'] ?? null,
            ip:             $request->ip(),
        );

        $outcome = $this->coordinator->authorizeAndPunch(
            $this->settingOrDefault(),
            ['type' => $validated['type'], 'id' => (int) $model->id, 'model' => $model],
            $ctx
        );

        if (!($outcome['ok'] ?? false)) {
            return response()->json([
                'status'  => false,
                'reason'  => $outcome['reason'],
                'message' => $outcome['message'],
            ], 422);
        }

        return response()->json($this->presentPunch($outcome['punch']));
    }

    // ── helpers ────────────────────────────────────────────────────────────────

    private function settingOrDefault(): QrAttendanceSetting
    {
        return QrAttendanceSetting::first() ?: new QrAttendanceSetting([
            'auto_attendance'       => false,
            'machine_types'         => ['camera'],
            'camera_facing'         => 'environment',
            'require_signed_token'  => false,
            'allowed_formats'       => QrAttendanceSetting::DEFAULT_FORMATS,
            'scan_cooldown_seconds' => 3,
            'enabled'               => true,
        ]);
    }

    /** @return array{name:string,code:?string,subtitle:string,photo_url:?string} */
    private function profile(string $type, Student|Staff $model): array
    {
        if ($type === 'student') {
            $session = $model->currentSession;
            $subtitle = $session
                ? trim(($session->schoolClass->name ?? '') . ' • ' . ($session->section->name ?? ''), ' •')
                : __('No active session');

            return [
                'name'      => $model->full_name,
                'code'      => $model->admission_no,
                'subtitle'  => $subtitle ?: __('Student'),
                'photo_url' => $model->photo_url,
            ];
        }

        return [
            'name'      => $model->user?->name ?? __('Staff'),
            'code'      => $model->staff_id_card ?? $model->employee_code,
            'subtitle'  => $model->designation ?: __('Staff'),
            'photo_url' => $model->photo_url,
        ];
    }

    /** @return array{exists:bool,complete:bool,in:?string,out:?string,status:?string} */
    private function todayState(string $type, Student|Staff $model, int $schoolId): array
    {
        $date = $this->coordinator->schoolNow($schoolId)->format('Y-m-d');

        $row = $type === 'student'
            ? StudentAttendance::where('student_id', $model->id)->where('attendance_date', $date)->first()
            : StaffAttendance::where('staff_id', $model->id)->where('attendance_date', $date)->first();

        if (!$row) {
            return ['exists' => false, 'complete' => false, 'in' => null, 'out' => null, 'status' => null];
        }

        return [
            'exists'   => true,
            'complete' => $row->punch_in_time !== null && $row->punch_out_time !== null,
            'in'       => $row->punch_in_time ? Carbon::parse($row->punch_in_time)->format('h:i A') : null,
            'out'      => $row->punch_out_time ? Carbon::parse($row->punch_out_time)->format('h:i A') : null,
            'status'   => $row->status,
        ];
    }

    /** Map the coordinator's internal punch array to the API's punch response. */
    private function presentPunch(array $punch): array
    {
        // coordinator status: 1 = written, 2 = already-complete / cooldown, 0 = error
        if (($punch['status'] ?? 0) === 1) {
            return [
                'status' => true,
                'data'   => [
                    'result'  => $punch['action'] === 'in' ? 'marked_in' : 'marked_out',
                    'action'  => $punch['action'],
                    'time'    => $punch['time'] ?? null,
                    'message' => $punch['msg'],
                ],
            ];
        }

        return [
            'status'  => false,
            'reason'  => ($punch['action'] ?? null) === 'complete' ? 'already_complete' : 'not_marked',
            'message' => $punch['msg'],
        ];
    }
}

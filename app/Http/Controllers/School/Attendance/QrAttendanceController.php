<?php

namespace App\Http\Controllers\School\Attendance;

use App\Exceptions\QrResolveException;
use App\Http\Controllers\Controller;
use App\Models\QrAttendanceSetting;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Attendance\QrPunchCoordinator;
use App\Services\Attendance\QrTokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QrAttendanceController extends Controller
{
    public function __construct(
        private QrTokenService $tokens,
        private QrPunchCoordinator $coordinator,
    ) {}

    /** Render the scan station UI (camera, gun, or both per settings). */
    public function index()
    {
        $setting = $this->settingOrDefault();
        return view('school.attendance.qr.index', compact('setting'));
    }

    /**
     * Resolve a scanned code → profile card + today's attendance state.
     * Never trusts the client: identity is derived server-side from the code.
     */
    public function resolve(Request $request)
    {
        $request->validate(['code' => 'required|string|max:255']);

        $setting  = $this->settingOrDefault();
        $schoolId = (int) Auth::user()->school_id;

        try {
            $resolved = $this->tokens->resolve(
                $schoolId,
                (string) $request->input('code'),
                (bool) $setting->require_signed_token
            );
        } catch (QrResolveException $e) {
            return response()->json([
                'status' => 0,
                'msg'    => $this->coordinator->reasonMessage($e->reason),
            ]);
        }

        $today = $this->todayState($resolved['type'], $resolved['model']);
        $profile = $this->profileData($resolved['type'], $resolved['model'], $today);

        $html = view('school.attendance.qr._profile', [
            'type'    => $resolved['type'],
            'id'      => $resolved['id'],
            'profile' => $profile,
            'today'   => $today,
            'setting' => $setting,
        ])->render();

        $payload = [
            'status'           => 1,
            'type'             => $resolved['type'],
            'id'               => $resolved['id'],
            'already_complete' => $today['complete'],
            'auto'             => (bool) $setting->auto_attendance,
            'profile_html'     => $html,
        ];

        // Auto mode: mark in the same round-trip. Splitting resolve and punch into
        // two requests left a window where a second scan could interleave between
        // them, and doubled the request rate of a gate scanner.
        //
        // The punch route is gated on `qr_attendance.mark` while resolve also accepts
        // `qr_attendance.view`, so a view-only operator must not be able to write here.
        if ($setting->auto_attendance
            && !$today['complete']
            && Auth::user()->can('qr_attendance.mark')
        ) {
            $payload['punched'] = $this->applyPunch($setting, $resolved['type'], $resolved['id'], null, $request->ip());
        }

        return response()->json($payload);
    }

    /**
     * Write attendance for a resolved record. Re-validates identity server-side
     * and enforces the per-school anti-double-scan cooldown.
     */
    public function punch(Request $request)
    {
        $validated = $request->validate([
            'type'   => 'required|in:student,staff',
            'id'     => 'required|integer',
            'status' => 'nullable|in:Present,Late,Half Day,Absent',
        ]);

        $setting = $this->settingOrDefault();

        return response()->json($this->applyPunch(
            $setting,
            $validated['type'],
            (int) $validated['id'],
            $validated['status'] ?? null,
            $request->ip()
        ));
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    /**
     * Shared write path for both the two-step (manual) and single-step (auto) flows.
     * Delegated to QrPunchCoordinator so the cooldown / timezone / punch mechanics
     * cannot drift between the web kiosk and the staff-app scanner.
     *
     * @return array{status:int,action?:string,msg:string}
     */
    private function applyPunch(QrAttendanceSetting $setting, string $type, int $id, ?string $status, ?string $ip = null): array
    {
        $result = $this->coordinator->applyPunch($setting, (int) Auth::user()->school_id, $type, $id, $status);
        // Record the kiosk decision in the same evidence trail as the app scanner.
        $this->coordinator->auditWebPunch(Auth::user(), $type, $id, $result, $ip);
        return $result;
    }

    /**
     * "Now" in the school's own timezone, so a punch lands on the school's calendar
     * date rather than the server's. Matches SelfAttendanceController.
     */
    private function schoolNow(): Carbon
    {
        return $this->coordinator->schoolNow((int) Auth::user()->school_id);
    }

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

    /** @return array{exists:bool,complete:bool,in:?string,out:?string,status:?string} */
    private function todayState(string $type, Student|Staff $model): array
    {
        // School-local "today" — must agree with the date applyPunch() writes.
        $date = $this->schoolNow()->format('Y-m-d');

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

    private function profileData(string $type, Student|Staff $model, array $today): array
    {
        if ($type === 'student') {
            $session = $model->currentSession;
            $line2 = $session
                ? trim(($session->schoolClass->class ?? '') . ' • ' . ($session->section->section ?? ''), ' •')
                : __('No active session');

            return [
                'name'  => $model->full_name,
                'code'  => $model->admission_no,
                'line2' => $line2,
                'photo' => $model->photo_url,
            ];
        }

        return [
            'name'  => $model->user?->name ?? trim(($model->father_name ?? '')) ?: __('Staff'),
            'code'  => $model->staff_id_card ?? $model->employee_code,
            'line2' => $model->designation ?: __('Staff'),
            'photo' => $model->photo_url,
        ];
    }

}

<?php

namespace App\Http\Controllers\School\Attendance;

use App\Exceptions\QrResolveException;
use App\Http\Controllers\Controller;
use App\Models\QrAttendanceSetting;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Attendance\AttendancePunchService;
use App\Services\Attendance\QrTokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class QrAttendanceController extends Controller
{
    public function __construct(
        private QrTokenService $tokens,
        private AttendancePunchService $punch,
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
                'msg'    => $this->reasonMessage($e->reason),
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

        return response()->json([
            'status'           => 1,
            'type'             => $resolved['type'],
            'id'               => $resolved['id'],
            'already_complete' => $today['complete'],
            'auto'             => (bool) $setting->auto_attendance,
            'profile_html'     => $html,
        ]);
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

        $setting  = $this->settingOrDefault();
        $schoolId = (int) Auth::user()->school_id;
        $id       = (int) $validated['id'];

        // Cooldown guard — ignore a repeat scan of the same person within the window
        // (prevents an accidental double-scan from instantly marking IN then OUT).
        $cooldown = (int) $setting->scan_cooldown_seconds;
        $cacheKey = "qr_punch_cd:{$schoolId}:{$validated['type']}:{$id}";
        if ($cooldown > 0 && Cache::has($cacheKey)) {
            return response()->json(['status' => 2, 'msg' => __('Please wait a moment before scanning again.')]);
        }

        if ($validated['type'] === 'student') {
            $student = Student::where('school_id', $schoolId)->where('status', 'active')->find($id);
            if (!$student) {
                return response()->json(['status' => 0, 'msg' => $this->reasonMessage(QrResolveException::NOT_FOUND)]);
            }
            $result = $this->punch->punchStudent($student, Carbon::now(), 'qr', $validated['status'] ?? null);
        } else {
            $staff = Staff::where('school_id', $schoolId)->find($id);
            if (!$staff) {
                return response()->json(['status' => 0, 'msg' => $this->reasonMessage(QrResolveException::NOT_FOUND)]);
            }
            $result = $this->punch->punchStaff($staff, Carbon::now(), 'qr', $validated['status'] ?? null);
        }

        if ($cooldown > 0) {
            Cache::put($cacheKey, true, $cooldown);
        }

        return response()->json($this->punchResponse($result['result']));
    }

    // ── helpers ──────────────────────────────────────────────────────────────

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
        $date = Carbon::today()->format('Y-m-d');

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

    private function punchResponse(string $result): array
    {
        return match ($result) {
            AttendancePunchService::MARKED_IN       => ['status' => 1, 'action' => 'in',  'msg' => __('Attendance marked: IN.')],
            AttendancePunchService::MARKED_OUT      => ['status' => 1, 'action' => 'out', 'msg' => __('Attendance marked: OUT.')],
            AttendancePunchService::ALREADY_COMPLETE => ['status' => 2, 'action' => 'complete', 'msg' => __('Attendance already complete for today.')],
            AttendancePunchService::NO_SESSION      => ['status' => 0, 'msg' => __('Student has no active session — cannot mark attendance.')],
            default                                 => ['status' => 0, 'msg' => __('Something went wrong.')],
        };
    }

    private function reasonMessage(string $reason): string
    {
        return match ($reason) {
            QrResolveException::INVALID         => __('Invalid QR/barcode. Please try again or contact admin.'),
            QrResolveException::WRONG_SCHOOL    => __('This card belongs to a different school.'),
            QrResolveException::AMBIGUOUS       => __('This code matches more than one record. Please use the secure ID card.'),
            QrResolveException::NOT_FOUND       => __('No matching active record found for this code.'),
            QrResolveException::SIGNED_REQUIRED => __('Only secure ID cards are accepted at this school.'),
            QrResolveException::INACTIVE        => __('This record is not active.'),
            default                            => __('Invalid QR/barcode.'),
        };
    }
}

<?php

namespace App\Services\Attendance;

use App\Models\School;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Synchronous "punch" engine for marking attendance from a single scan/tap.
 *
 * Mirrors the first-in / last-out semantics already used by the biometric job
 * (app/Jobs/ProcessBiometricAttendance.php) so QR and biometric behave identically:
 *   - 1st event of the day  → punch_in  (status auto-derived, or caller override)
 *   - later event           → punch_out (last-out wins)
 *   - both already set       → no-op ("already_complete")
 *
 * Isolation: writes the caller-supplied `method` (e.g. 'qr') and NEVER touches the
 * biometric FK columns, keeping QR attendance separate from the biometric pipeline.
 */
class AttendancePunchService
{
    public const MARKED_IN = 'marked_in';
    public const MARKED_OUT = 'marked_out';
    public const ALREADY_COMPLETE = 'already_complete';
    public const NO_SESSION = 'no_session';

    /**
     * @return array{result:string, attendance:?StudentAttendance}
     */
    public function punchStudent(Student $student, ?Carbon $at = null, string $method = 'qr', ?string $statusOverride = null): array
    {
        $at = $at ?: Carbon::now();
        $date = $at->format('Y-m-d');

        $session = $student->currentSession;
        if (!$session) {
            return ['result' => self::NO_SESSION, 'attendance' => null];
        }

        $school = $this->school($student->school_id);

        return DB::transaction(function () use ($student, $session, $date, $at, $method, $statusOverride, $school) {
            $attendance = StudentAttendance::where('school_id', $student->school_id)
                ->where('student_id', $student->id)
                ->where('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            // First event of the day → punch IN.
            if (!$attendance || $attendance->punch_in_time === null) {
                $status = $statusOverride ?: $this->determineStatus($at, $school);

                $attendance = StudentAttendance::updateOrCreate(
                    [
                        'student_id'      => $student->id,
                        'attendance_date' => $date,
                        'school_id'       => $student->school_id,
                    ],
                    [
                        'school_class_id' => $session->school_class_id,
                        'section_id'      => $session->section_id,
                        'status'          => $status,
                        'method'          => $method,
                        'punch_in_time'   => $at,
                    ]
                );

                return ['result' => self::MARKED_IN, 'attendance' => $attendance];
            }

            // Already fully punched.
            if ($attendance->punch_out_time !== null) {
                return ['result' => self::ALREADY_COMPLETE, 'attendance' => $attendance];
            }

            // Second event → punch OUT.
            $attendance->update(['punch_out_time' => $at]);

            return ['result' => self::MARKED_OUT, 'attendance' => $attendance];
        });
    }

    /**
     * @return array{result:string, attendance:?StaffAttendance}
     */
    public function punchStaff(Staff $staff, ?Carbon $at = null, string $method = 'qr', ?string $statusOverride = null): array
    {
        $at = $at ?: Carbon::now();
        $date = $at->format('Y-m-d');
        $school = $this->school($staff->school_id);

        return DB::transaction(function () use ($staff, $date, $at, $method, $statusOverride, $school) {
            $attendance = StaffAttendance::where('school_id', $staff->school_id)
                ->where('staff_id', $staff->id)
                ->where('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if (!$attendance || $attendance->punch_in_time === null) {
                $status = $statusOverride ?: $this->determineStatus($at, $school);

                $attendance = StaffAttendance::updateOrCreate(
                    [
                        'staff_id'        => $staff->id,
                        'attendance_date' => $date,
                        'school_id'       => $staff->school_id,
                    ],
                    [
                        'status'        => $status,
                        'method'        => $method,
                        'punch_in_time' => $at,
                    ]
                );

                return ['result' => self::MARKED_IN, 'attendance' => $attendance];
            }

            if ($attendance->punch_out_time !== null) {
                return ['result' => self::ALREADY_COMPLETE, 'attendance' => $attendance];
            }

            $attendance->update(['punch_out_time' => $at]);

            return ['result' => self::MARKED_OUT, 'attendance' => $attendance];
        });
    }

    /**
     * Derive Present/Late from the school's start time + grace window.
     * Identical rule to ProcessBiometricAttendance::determineStatus().
     */
    private function determineStatus(Carbon $punchInTime, ?School $school): string
    {
        if (!$school || !$school->school_start_time) {
            return 'Present';
        }

        $graceMinutes = $school->late_grace_minutes ?? 30;
        $lateThreshold = Carbon::parse($punchInTime->format('Y-m-d') . ' ' . $school->school_start_time)
            ->addMinutes($graceMinutes);

        return $punchInTime->gt($lateThreshold) ? 'Late' : 'Present';
    }

    // ── Log-driven punches (biometric / device sources) ──────────────────────
    //
    // These replicate the first-in / last-out state machine that previously lived
    // inline in app/Jobs/ProcessBiometricAttendance.php, with explicit punch-type
    // ('punch_in' | 'punch_out' | 'auto'), a source timestamp, an optional source
    // log id (recorded on the student attendance row — staff has no such column)
    // and an optional remarks string. Behaviour is intentionally identical to the
    // original job so the biometric pipeline is unchanged.

    /**
     * Apply a log-driven punch to a student's attendance.
     *
     * @param object $session The student's resolved session (needs school_class_id, section_id).
     */
    public function applyStudentLogPunch(
        Student $student,
        object $session,
        Carbon $timestamp,
        string $punchType,
        string $method = 'biometric',
        ?string $remarks = null,
        ?int $logId = null
    ): void {
        $date = $timestamp->format('Y-m-d');
        $school = $this->school($student->school_id);

        DB::transaction(function () use ($student, $session, $date, $timestamp, $punchType, $method, $remarks, $logId, $school) {
            $attendance = StudentAttendance::where('school_id', $student->school_id)
                ->where('student_id', $student->id)
                ->where('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if ($punchType === 'punch_in') {
                if ($attendance && $attendance->punch_in_time !== null) {
                    return; // first-in wins
                }
                StudentAttendance::updateOrCreate(
                    ['student_id' => $student->id, 'attendance_date' => $date, 'school_id' => $student->school_id],
                    [
                        'school_class_id'           => $session->school_class_id,
                        'section_id'                => $session->section_id,
                        'status'                    => $this->determineStatus($timestamp, $school),
                        'method'                    => $method,
                        'punch_in_time'             => $timestamp,
                        'punch_in_biometric_log_id' => $logId,
                    ]
                );
                return;
            }

            if ($punchType === 'punch_out') {
                if (!$attendance) {
                    StudentAttendance::create([
                        'student_id'                 => $student->id,
                        'attendance_date'            => $date,
                        'school_id'                  => $student->school_id,
                        'school_class_id'            => $session->school_class_id,
                        'section_id'                 => $session->section_id,
                        'status'                     => 'Present',
                        'method'                     => $method,
                        'remarks'                    => $remarks,
                        'punch_out_time'             => $timestamp,
                        'punch_out_biometric_log_id' => $logId,
                    ]);
                    return;
                }
                if ($attendance->punch_out_time === null || $timestamp->gt($attendance->punch_out_time)) {
                    $attendance->update([
                        'punch_out_time'             => $timestamp,
                        'punch_out_biometric_log_id' => $logId,
                    ]);
                }
                return;
            }

            // 'auto'
            if (!$attendance || $attendance->punch_in_time === null) {
                StudentAttendance::updateOrCreate(
                    ['student_id' => $student->id, 'attendance_date' => $date, 'school_id' => $student->school_id],
                    [
                        'school_class_id'           => $session->school_class_id,
                        'section_id'                => $session->section_id,
                        'status'                    => $this->determineStatus($timestamp, $school),
                        'method'                    => $method,
                        'remarks'                   => $remarks,
                        'punch_in_time'             => $timestamp,
                        'punch_in_biometric_log_id' => $logId,
                    ]
                );
            } elseif ($attendance->punch_out_time === null || $timestamp->gt(Carbon::parse($attendance->punch_out_time))) {
                $currentRemarks = $attendance->remarks ? $attendance->remarks . ' | Out: ' . $remarks : $remarks;
                $attendance->update([
                    'punch_out_time'             => $timestamp,
                    'punch_out_biometric_log_id' => $logId,
                    'remarks'                    => $currentRemarks,
                ]);
            }
        });
    }

    /**
     * Apply a log-driven punch to a staff member's attendance.
     * (staff_attendances has no biometric log id columns, so $logId is not stored.)
     */
    public function applyStaffLogPunch(
        Staff $staff,
        Carbon $timestamp,
        string $punchType,
        string $method = 'biometric',
        ?string $remarks = null
    ): void {
        $date = $timestamp->format('Y-m-d');
        $school = $this->school($staff->school_id);

        DB::transaction(function () use ($staff, $date, $timestamp, $punchType, $method, $remarks, $school) {
            $attendance = StaffAttendance::where('school_id', $staff->school_id)
                ->where('staff_id', $staff->id)
                ->where('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if ($punchType === 'punch_in') {
                if ($attendance && $attendance->punch_in_time !== null) {
                    return; // first-in wins
                }
                StaffAttendance::updateOrCreate(
                    ['staff_id' => $staff->id, 'attendance_date' => $date, 'school_id' => $staff->school_id],
                    [
                        'status'        => $this->determineStatus($timestamp, $school),
                        'method'        => $method,
                        'punch_in_time' => $timestamp,
                    ]
                );
                return;
            }

            if ($punchType === 'punch_out') {
                if (!$attendance) {
                    StaffAttendance::create([
                        'staff_id'        => $staff->id,
                        'attendance_date' => $date,
                        'school_id'       => $staff->school_id,
                        'status'          => 'Present',
                        'method'          => $method,
                        'punch_out_time'  => $timestamp,
                    ]);
                    return;
                }
                if ($attendance->punch_out_time === null || $timestamp->gt(Carbon::parse($attendance->punch_out_time))) {
                    $attendance->update(['punch_out_time' => $timestamp]);
                }
                return;
            }

            // 'auto'
            if (!$attendance || $attendance->punch_in_time === null) {
                StaffAttendance::updateOrCreate(
                    ['staff_id' => $staff->id, 'attendance_date' => $date, 'school_id' => $staff->school_id],
                    [
                        'status'        => $this->determineStatus($timestamp, $school),
                        'method'        => $method,
                        'remarks'       => $remarks,
                        'punch_in_time' => $timestamp,
                    ]
                );
            } elseif ($attendance->punch_out_time === null || $timestamp->gt(Carbon::parse($attendance->punch_out_time))) {
                $currentRemarks = $attendance->remarks ? $attendance->remarks . ' | Out: ' . $remarks : $remarks;
                $attendance->update([
                    'punch_out_time' => $timestamp,
                    'remarks'        => $currentRemarks,
                ]);
            }
        });
    }

    /** @var array<int,?School> */
    private array $schoolCache = [];

    private function school(int $schoolId): ?School
    {
        if (!array_key_exists($schoolId, $this->schoolCache)) {
            $this->schoolCache[$schoolId] = School::find($schoolId);
        }
        return $this->schoolCache[$schoolId];
    }
}

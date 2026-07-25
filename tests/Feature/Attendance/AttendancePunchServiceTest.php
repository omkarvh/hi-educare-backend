<?php

namespace Tests\Feature\Attendance;

use App\Models\StaffAttendance;
use App\Models\StudentAttendance;
use App\Services\Attendance\AttendancePunchService;
use Carbon\Carbon;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Locks the behaviour of the shared AttendancePunchService — both the simple QR
 * punch path (interactive in → out → complete) and the log-driven path that the
 * biometric job now delegates to (punch_in / punch_out / auto, first-in/last-out).
 *
 * Runs against the dev MySQL DB inside a rolled-back transaction (via the parent).
 */
class AttendancePunchServiceTest extends TimetableTestCase
{
    private AttendancePunchService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        // Force deterministic status (no school start time → always "Present").
        $this->school->update(['school_start_time' => null]);
        $this->svc = app(AttendancePunchService::class);
    }

    private function makeEnrolledStudent()
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        return $this->makeStudent($section);
    }

    // ── QR simple path ───────────────────────────────────────────────────────

    public function test_qr_student_in_then_out_then_complete(): void
    {
        $student = $this->makeEnrolledStudent();
        $t = Carbon::parse('2026-06-11 09:00:00');

        $r1 = $this->svc->punchStudent($student, $t, 'qr');
        $this->assertSame(AttendancePunchService::MARKED_IN, $r1['result']);

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('Present', $row->status);
        $this->assertSame('qr', $row->method);
        $this->assertNotNull($row->punch_in_time);
        // Isolation: QR must never populate biometric FK columns.
        $this->assertNull($row->punch_in_biometric_log_id);
        $this->assertNull($row->punch_out_biometric_log_id);

        $r2 = $this->svc->punchStudent($student, $t->copy()->addHours(7), 'qr');
        $this->assertSame(AttendancePunchService::MARKED_OUT, $r2['result']);
        $this->assertNotNull($row->fresh()->punch_out_time);

        $r3 = $this->svc->punchStudent($student, $t->copy()->addHours(8), 'qr');
        $this->assertSame(AttendancePunchService::ALREADY_COMPLETE, $r3['result']);
    }

    public function test_qr_student_without_session_returns_no_session(): void
    {
        // A bare student with no StudentSession row.
        $student = \App\Models\Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => 'ADM-NOSESS-' . strtoupper(uniqid()),
            'roll_no'       => (string) random_int(1, 9999),
            'first_name'    => 'No',
            'last_name'     => 'Session',
            'gender'        => 'Male',
            'date_of_birth' => now()->subYears(8)->toDateString(),
            'father_name'   => 'Father',
            'father_phone'  => '9991112223',
            'status'        => 'active',
        ]);

        $r = $this->svc->punchStudent($student, Carbon::parse('2026-06-11 09:00:00'), 'qr');
        $this->assertSame(AttendancePunchService::NO_SESSION, $r['result']);
    }

    public function test_qr_staff_in_then_out(): void
    {
        $staff = $this->makeTeacher();
        $t = Carbon::parse('2026-06-11 08:30:00');

        $r1 = $this->svc->punchStaff($staff, $t, 'qr');
        $this->assertSame(AttendancePunchService::MARKED_IN, $r1['result']);

        $row = StaffAttendance::where('staff_id', $staff->id)->firstOrFail();
        $this->assertSame('qr', $row->method);
        $this->assertNotNull($row->punch_in_time);

        $r2 = $this->svc->punchStaff($staff, $t->copy()->addHours(8), 'qr');
        $this->assertSame(AttendancePunchService::MARKED_OUT, $r2['result']);
        $this->assertNotNull($row->fresh()->punch_out_time);
    }

    // ── Log-driven path (biometric semantics) ───────────────────────────────

    public function test_log_student_punch_in_first_in_wins(): void
    {
        $student = $this->makeEnrolledStudent();
        $session = $student->currentSession;

        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 09:00:00'), 'punch_in', 'biometric', 'Punch Mode: Face', null);
        // A later punch_in must NOT overwrite the first.
        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 09:05:00'), 'punch_in', 'biometric', 'Punch Mode: Face', null);

        $rows = StudentAttendance::where('student_id', $student->id)->get();
        $this->assertCount(1, $rows);
        $this->assertSame('09:00:00', Carbon::parse($rows->first()->punch_in_time)->format('H:i:s'));
        $this->assertSame('biometric', $rows->first()->method);
    }

    public function test_log_student_punch_out_last_out_wins(): void
    {
        $student = $this->makeEnrolledStudent();
        $session = $student->currentSession;

        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 09:00:00'), 'punch_in', 'biometric', 'm', null);
        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 15:00:00'), 'punch_out', 'biometric', 'm', null);
        // Earlier out must be ignored (last-out wins).
        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 14:00:00'), 'punch_out', 'biometric', 'm', null);

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('15:00:00', Carbon::parse($row->punch_out_time)->format('H:i:s'));
    }

    public function test_log_student_auto_marks_in_then_out_with_appended_remarks(): void
    {
        $student = $this->makeEnrolledStudent();
        $session = $student->currentSession;

        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 09:00:00'), 'auto', 'biometric', 'IN', null);
        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertNotNull($row->punch_in_time);
        $this->assertNull($row->punch_out_time);
        $this->assertSame('IN', $row->remarks);

        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 17:00:00'), 'auto', 'biometric', 'OUT', null);
        $row->refresh();
        $this->assertNotNull($row->punch_out_time);
        $this->assertSame('IN | Out: OUT', $row->remarks);
    }

    public function test_log_staff_punch_in_then_out(): void
    {
        $staff = $this->makeTeacher();

        $this->svc->applyStaffLogPunch($staff, Carbon::parse('2026-06-11 08:00:00'), 'punch_in', 'biometric', 'm');
        $this->svc->applyStaffLogPunch($staff, Carbon::parse('2026-06-11 16:00:00'), 'punch_out', 'biometric', 'm');

        $row = StaffAttendance::where('staff_id', $staff->id)->firstOrFail();
        $this->assertSame('08:00:00', Carbon::parse($row->punch_in_time)->format('H:i:s'));
        $this->assertSame('16:00:00', Carbon::parse($row->punch_out_time)->format('H:i:s'));
        $this->assertSame('biometric', $row->method);
    }

    // ── status derivation (Present vs Late) ──────────────────────────────────

    public function test_status_present_within_grace_and_late_after(): void
    {
        $this->school->update(['school_start_time' => '08:00:00', 'late_grace_minutes' => 15]);

        $onTime = $this->makeEnrolledStudent();
        $late   = $this->makeEnrolledStudent();

        // 08:10 — inside the 15-min grace → Present.
        $this->svc->applyStudentLogPunch($onTime, $onTime->currentSession, Carbon::parse('2026-06-11 08:10:00'), 'punch_in', 'biometric', null, null);
        // 08:30 — past the grace → Late.
        $this->svc->applyStudentLogPunch($late, $late->currentSession, Carbon::parse('2026-06-11 08:30:00'), 'punch_in', 'biometric', null, null);

        $this->assertSame('Present', StudentAttendance::where('student_id', $onTime->id)->value('status'));
        $this->assertSame('Late', StudentAttendance::where('student_id', $late->id)->value('status'));
    }

    public function test_status_present_exactly_at_grace_threshold(): void
    {
        $this->school->update(['school_start_time' => '08:00:00', 'late_grace_minutes' => 15]);
        $student = $this->makeEnrolledStudent();

        // Exactly 08:15:00 — boundary is inclusive (gt threshold = Late), so still Present.
        $this->svc->applyStudentLogPunch($student, $student->currentSession, Carbon::parse('2026-06-11 08:15:00'), 'punch_in', 'biometric', null, null);
        $this->assertSame('Present', StudentAttendance::where('student_id', $student->id)->value('status'));
    }

    // ── QR overrides + completeness ──────────────────────────────────────────

    public function test_qr_status_override_is_applied_on_punch_in(): void
    {
        $student = $this->makeEnrolledStudent();
        $r = $this->svc->punchStudent($student, Carbon::parse('2026-06-11 11:00:00'), 'qr', 'Half Day');

        $this->assertSame(AttendancePunchService::MARKED_IN, $r['result']);
        $this->assertSame('Half Day', StudentAttendance::where('student_id', $student->id)->value('status'));
    }

    public function test_qr_staff_third_scan_is_already_complete(): void
    {
        $staff = $this->makeTeacher();
        $t = Carbon::parse('2026-06-11 08:00:00');

        $this->svc->punchStaff($staff, $t, 'qr');
        $this->svc->punchStaff($staff, $t->copy()->addHours(8), 'qr');
        $r3 = $this->svc->punchStaff($staff, $t->copy()->addHours(9), 'qr');

        $this->assertSame(AttendancePunchService::ALREADY_COMPLETE, $r3['result']);
    }

    public function test_qr_already_complete_does_not_change_times(): void
    {
        $student = $this->makeEnrolledStudent();
        $t = Carbon::parse('2026-06-11 09:00:00');

        $this->svc->punchStudent($student, $t, 'qr');
        $this->svc->punchStudent($student, $t->copy()->addHours(7), 'qr');
        $before = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $inBefore = (string) $before->punch_in_time;
        $outBefore = (string) $before->punch_out_time;

        $this->svc->punchStudent($student, $t->copy()->addHours(9), 'qr');
        $after = StudentAttendance::where('student_id', $student->id)->firstOrFail();

        $this->assertSame($inBefore, (string) $after->punch_in_time);
        $this->assertSame($outBefore, (string) $after->punch_out_time);
    }

    // ── log path edge cases ──────────────────────────────────────────────────

    public function test_log_student_punch_out_without_record_creates_present_row(): void
    {
        $student = $this->makeEnrolledStudent();

        $this->svc->applyStudentLogPunch($student, $student->currentSession, Carbon::parse('2026-06-11 15:00:00'), 'punch_out', 'biometric', 'Punch Mode: Face', null);

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('Present', $row->status);
        $this->assertNull($row->punch_in_time);
        $this->assertNotNull($row->punch_out_time);
        $this->assertSame('Punch Mode: Face', $row->remarks);
    }

    public function test_log_staff_punch_out_without_record_creates_present_row(): void
    {
        $staff = $this->makeTeacher();

        $this->svc->applyStaffLogPunch($staff, Carbon::parse('2026-06-11 16:30:00'), 'punch_out', 'biometric', 'm');

        $row = StaffAttendance::where('staff_id', $staff->id)->firstOrFail();
        $this->assertSame('Present', $row->status);
        $this->assertNull($row->punch_in_time);
        $this->assertNotNull($row->punch_out_time);
    }

    public function test_log_auto_ignores_earlier_out_timestamp(): void
    {
        $student = $this->makeEnrolledStudent();
        $session = $student->currentSession;

        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 09:00:00'), 'auto', 'biometric', 'IN', null);
        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 17:00:00'), 'auto', 'biometric', 'OUT-LATE', null);
        // An earlier "out" event must NOT override the later one (last-out wins).
        $this->svc->applyStudentLogPunch($student, $session, Carbon::parse('2026-06-11 13:00:00'), 'auto', 'biometric', 'OUT-EARLY', null);

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('17:00:00', Carbon::parse($row->punch_out_time)->format('H:i:s'));
        $this->assertSame('IN | Out: OUT-LATE', $row->remarks);
    }

    public function test_log_student_punch_in_does_not_write_remarks(): void
    {
        $student = $this->makeEnrolledStudent();
        // The biometric punch_in branch intentionally leaves remarks null.
        $this->svc->applyStudentLogPunch($student, $student->currentSession, Carbon::parse('2026-06-11 09:00:00'), 'punch_in', 'biometric', 'IGNORED', null);

        $this->assertNull(StudentAttendance::where('student_id', $student->id)->value('remarks'));
    }

    public function test_punch_writes_correct_school_id_and_method(): void
    {
        $student = $this->makeEnrolledStudent();
        $this->svc->punchStudent($student, Carbon::parse('2026-06-11 09:00:00'), 'qr');

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame((int) $this->school->id, (int) $row->school_id);
        $this->assertSame('qr', $row->method);
    }
}

<?php

namespace Tests\Feature\Attendance;

use App\Http\Controllers\School\Attendance\QrAttendanceController;
use App\Http\Controllers\School\Attendance\QrAttendanceReportController;
use App\Models\QrAttendanceSetting;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentSession;
use App\Services\Attendance\AttendancePunchService;
use App\Services\Attendance\QrTokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Endpoint-level coverage of the QR scan controller (resolve/punch) and the report
 * controller, invoked directly so validation, Auth scoping, the Cache cooldown,
 * isolation and JSON/view shaping are all exercised deterministically.
 */
class QrAttendanceControllerTest extends TimetableTestCase
{
    private QrAttendanceController $ctrl;
    private QrTokenService $tokens;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->ctrl = app(QrAttendanceController::class);
        $this->tokens = app(QrTokenService::class);
    }

    private function setting(array $attrs = []): QrAttendanceSetting
    {
        return QrAttendanceSetting::updateOrCreate(
            ['school_id' => $this->school->id],
            array_merge([
                'auto_attendance'       => false,
                'machine_types'         => ['camera', 'gun'],
                'camera_facing'         => 'environment',
                'require_signed_token'  => false,
                'allowed_formats'       => QrAttendanceSetting::DEFAULT_FORMATS,
                'scan_cooldown_seconds' => 0,
                'enabled'               => true,
            ], $attrs)
        );
    }

    private function enrolledStudent(string $adm = null): Student
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $student = Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => $adm ?? ('ADM-CTRL-' . strtoupper(uniqid())),
            'roll_no'       => (string) random_int(1, 99999),
            'first_name'    => 'Ctrl',
            'last_name'     => 'Student',
            'gender'        => 'Male',
            'date_of_birth' => now()->subYears(9)->toDateString(),
            'father_name'   => 'Father',
            'father_phone'  => '9991110000',
            'status'        => 'active',
        ]);
        StudentSession::create([
            'student_id'          => $student->id,
            'academic_session_id' => $this->sessionId,
            'school_class_id'     => $section->school_class_id,
            'section_id'          => $section->id,
            'status'              => 'active',
        ]);
        return $student;
    }

    private function reqPost(array $data): Request
    {
        $r = Request::create('/', 'POST', $data);
        $r->setUserResolver(fn () => $this->admin);
        return $r;
    }

    private function payload($response): array
    {
        return $response->getData(true);
    }

    // ── resolve ──────────────────────────────────────────────────────────────

    public function test_resolve_valid_student_token_returns_profile(): void
    {
        $this->setting();
        $student = $this->enrolledStudent();
        $token = $this->tokens->makeForStudent($student);

        $data = $this->payload($this->ctrl->resolve($this->reqPost(['code' => $token])));

        $this->assertSame(1, $data['status']);
        $this->assertSame('student', $data['type']);
        $this->assertSame((int) $student->id, $data['id']);
        $this->assertFalse($data['already_complete']);
        $this->assertNotEmpty($data['profile_html']);
        $this->assertStringContainsString($student->admission_no, $data['profile_html']);
    }

    public function test_resolve_invalid_code_returns_error(): void
    {
        $this->setting();
        $data = $this->payload($this->ctrl->resolve($this->reqPost(['code' => 'SSQR1:STU:5:42:bad'])));
        $this->assertSame(0, $data['status']);
        $this->assertNotEmpty($data['msg']);
    }

    public function test_resolve_strict_mode_rejects_plain_code(): void
    {
        $this->setting(['require_signed_token' => true]);
        $this->enrolledStudent('PLAINCODE-1');

        $data = $this->payload($this->ctrl->resolve($this->reqPost(['code' => 'PLAINCODE-1'])));
        $this->assertSame(0, $data['status']);
    }

    public function test_resolve_cross_school_token_rejected(): void
    {
        $this->setting();
        $foreignToken = $this->tokens->make('student', $this->school->id + 555, 10);

        $data = $this->payload($this->ctrl->resolve($this->reqPost(['code' => $foreignToken])));
        $this->assertSame(0, $data['status']);
    }

    public function test_resolve_requires_code(): void
    {
        $this->setting();
        $this->expectException(ValidationException::class);
        $this->ctrl->resolve($this->reqPost([]));
    }

    // ── punch ────────────────────────────────────────────────────────────────

    public function test_punch_student_in_out_complete_and_isolation(): void
    {
        $this->setting(['scan_cooldown_seconds' => 0]);
        $student = $this->enrolledStudent();

        $in = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'student', 'id' => $student->id])));
        $this->assertSame(1, $in['status']);
        $this->assertSame('in', $in['action']);

        $out = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'student', 'id' => $student->id])));
        $this->assertSame(1, $out['status']);
        $this->assertSame('out', $out['action']);

        $complete = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'student', 'id' => $student->id])));
        $this->assertSame(2, $complete['status']);

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('qr', $row->method);
        $this->assertNotNull($row->punch_in_time);
        $this->assertNotNull($row->punch_out_time);
        // Isolation: QR must never touch biometric FK columns.
        $this->assertNull($row->punch_in_biometric_log_id);
        $this->assertNull($row->punch_out_biometric_log_id);
    }

    public function test_punch_cooldown_blocks_immediate_rescan(): void
    {
        $this->setting(['scan_cooldown_seconds' => 30]);
        $student = $this->enrolledStudent();

        $in = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'student', 'id' => $student->id])));
        $this->assertSame(1, $in['status']);

        $blocked = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'student', 'id' => $student->id])));
        $this->assertSame(2, $blocked['status']);

        // The blocked re-scan must NOT have recorded an OUT punch.
        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertNull($row->punch_out_time);
    }

    public function test_punch_invalid_type_fails_validation(): void
    {
        $this->setting();
        $this->expectException(ValidationException::class);
        $this->ctrl->punch($this->reqPost(['type' => 'robot', 'id' => 1]));
    }

    public function test_punch_unknown_id_returns_error(): void
    {
        $this->setting();
        $data = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'student', 'id' => 2_000_000_321])));
        $this->assertSame(0, $data['status']);
    }

    public function test_punch_staff_in_then_out(): void
    {
        $this->setting(['scan_cooldown_seconds' => 0]);
        $staff = $this->makeTeacher();

        $in = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'staff', 'id' => $staff->id])));
        $this->assertSame('in', $in['action']);

        $out = $this->payload($this->ctrl->punch($this->reqPost(['type' => 'staff', 'id' => $staff->id])));
        $this->assertSame('out', $out['action']);

        $this->assertNotNull(StaffAttendance::where('staff_id', $staff->id)->value('punch_out_time'));
    }

    // ── report ───────────────────────────────────────────────────────────────

    public function test_report_summary_and_type_filter(): void
    {
        $punch = app(AttendancePunchService::class);
        $s1 = $this->enrolledStudent();
        $s2 = $this->enrolledStudent();
        $staff = $this->makeTeacher();

        $punch->punchStudent($s1, Carbon::today()->setTime(9, 0), 'qr');
        $punch->punchStudent($s2, Carbon::today()->setTime(9, 5), 'qr', 'Late');
        $punch->punchStaff($staff, Carbon::today()->setTime(8, 0), 'qr');

        $report = app(QrAttendanceReportController::class);
        $req = Request::create('/', 'GET', [
            'date_from' => Carbon::today()->toDateString(),
            'date_to'   => Carbon::today()->toDateString(),
            'type'      => 'all',
        ]);
        $req->setUserResolver(fn () => $this->admin);

        $summary = $report->index($req)->getData()['summary'];
        $this->assertSame(3, $summary['total']);
        $this->assertSame(2, $summary['students']);
        $this->assertSame(1, $summary['staff']);
        $this->assertSame(1, $summary['late']);

        // Filter to staff only.
        $reqStaff = Request::create('/', 'GET', [
            'date_from' => Carbon::today()->toDateString(),
            'date_to'   => Carbon::today()->toDateString(),
            'type'      => 'staff',
        ]);
        $reqStaff->setUserResolver(fn () => $this->admin);
        $staffSummary = $report->index($reqStaff)->getData()['summary'];
        $this->assertSame(1, $staffSummary['total']);
        $this->assertSame(0, $staffSummary['students']);
    }

    public function test_report_csv_export_contains_header_and_row(): void
    {
        $punch = app(AttendancePunchService::class);
        $student = $this->enrolledStudent('ADM-CSV-1');
        $punch->punchStudent($student, Carbon::today()->setTime(9, 0), 'qr');

        $report = app(QrAttendanceReportController::class);
        $req = Request::create('/', 'GET', [
            'date_from' => Carbon::today()->toDateString(),
            'date_to'   => Carbon::today()->toDateString(),
        ]);
        $req->setUserResolver(fn () => $this->admin);

        $response = $report->exportCsv($req);
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Date,Name,Type', $csv);
        $this->assertStringContainsString('ADM-CSV-1', $csv);
    }
}

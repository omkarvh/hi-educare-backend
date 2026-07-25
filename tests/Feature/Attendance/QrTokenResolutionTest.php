<?php

namespace Tests\Feature\Attendance;

use App\Exceptions\QrResolveException;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Services\Attendance\QrTokenService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * DB-backed resolution of scanned codes to a student/staff record — the dimensions
 * that the pure unit test cannot reach: plain-code lookup across multiple identifier
 * columns, the student/staff collision guard, active-only filtering, signed-token
 * record loading, and tenant isolation.
 */
class QrTokenResolutionTest extends TimetableTestCase
{
    private QrTokenService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(QrTokenService::class);
    }

    private function student(string $admissionNo, string $status = 'active'): Student
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $student = Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => $admissionNo,
            'roll_no'       => (string) random_int(1, 99999),
            'first_name'    => 'Res',
            'last_name'     => 'Olve',
            'gender'        => 'Male',
            'date_of_birth' => now()->subYears(9)->toDateString(),
            'father_name'   => 'Father',
            'father_phone'  => '9991110000',
            'status'        => $status,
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

    private function staff(array $overrides = []): Staff
    {
        $user = $this->makeUser('teacher', 'res_staff', 'teacher');
        return Staff::create(array_merge([
            'school_id'       => $this->school->id,
            'user_id'         => $user->id,
            'staff_id_card'   => 'SID-' . strtoupper(uniqid()),
            'designation'     => 'Teacher',
            'department'      => 'Academic',
            'gender'          => 'Male',
            'phone'           => '9990001111',
            'date_of_joining' => now()->subYear()->toDateString(),
            'date_of_birth'   => now()->subYears(30)->toDateString(),
            'status'          => 'active',
        ], $overrides));
    }

    private function expectReason(string $reason, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Expected QrResolveException ({$reason}) was not thrown.");
        } catch (QrResolveException $e) {
            $this->assertSame($reason, $e->reason);
        }
    }

    // ── signed tokens ────────────────────────────────────────────────────────

    public function test_signed_student_token_resolves(): void
    {
        $student = $this->student('ADM-SIGNED-1');
        $token = $this->svc->makeForStudent($student);

        $r = $this->svc->resolve($this->school->id, $token);
        $this->assertSame('student', $r['type']);
        $this->assertSame((int) $student->id, $r['id']);
        $this->assertTrue($r['model']->is($student));
    }

    public function test_signed_staff_token_resolves(): void
    {
        $staff = $this->staff();
        $token = $this->svc->makeForStaff($staff);

        $r = $this->svc->resolve($this->school->id, $token);
        $this->assertSame('staff', $r['type']);
        $this->assertSame((int) $staff->id, $r['id']);
    }

    public function test_signed_student_token_inactive_is_rejected(): void
    {
        $student = $this->student('ADM-INACTIVE', 'inactive');
        $token = $this->svc->makeForStudent($student);

        $this->expectReason(QrResolveException::INACTIVE, fn () => $this->svc->resolve($this->school->id, $token));
    }

    public function test_signed_token_for_missing_record_is_not_found(): void
    {
        $token = $this->svc->make('student', $this->school->id, 2_000_000_111);
        $this->expectReason(QrResolveException::NOT_FOUND, fn () => $this->svc->resolve($this->school->id, $token));
    }

    // ── plain codes ──────────────────────────────────────────────────────────

    public function test_plain_admission_no_resolves_student(): void
    {
        $student = $this->student('PLAIN-ADM-1');
        $r = $this->svc->resolve($this->school->id, 'PLAIN-ADM-1');
        $this->assertSame('student', $r['type']);
        $this->assertSame((int) $student->id, $r['id']);
    }

    public function test_plain_inactive_student_is_not_found(): void
    {
        $this->student('PLAIN-INACTIVE', 'inactive');
        $this->expectReason(QrResolveException::NOT_FOUND, fn () => $this->svc->resolve($this->school->id, 'PLAIN-INACTIVE'));
    }

    public function test_plain_staff_resolves_by_staff_id_card(): void
    {
        $staff = $this->staff(['staff_id_card' => 'CARD-XYZ']);
        $r = $this->svc->resolve($this->school->id, 'CARD-XYZ');
        $this->assertSame('staff', $r['type']);
        $this->assertSame((int) $staff->id, $r['id']);
    }

    public function test_plain_staff_resolves_by_employee_code(): void
    {
        $staff = $this->staff(['staff_id_card' => 'SID-A', 'employee_code' => 'EMP-777']);
        $r = $this->svc->resolve($this->school->id, 'EMP-777');
        $this->assertSame('staff', $r['type']);
        $this->assertSame((int) $staff->id, $r['id']);
    }

    public function test_plain_staff_resolves_by_biometric_id(): void
    {
        $staff = $this->staff(['staff_id_card' => 'SID-B', 'biometric_id' => 'BIO-999']);
        $r = $this->svc->resolve($this->school->id, 'BIO-999');
        $this->assertSame('staff', $r['type']);
        $this->assertSame((int) $staff->id, $r['id']);
    }

    public function test_plain_code_matching_both_student_and_staff_is_ambiguous(): void
    {
        // Same code on an active student's admission_no AND a staff card → refuse to guess.
        $this->student('DUP-CODE-1');
        $this->staff(['staff_id_card' => 'DUP-CODE-1']);

        $this->expectReason(QrResolveException::AMBIGUOUS, fn () => $this->svc->resolve($this->school->id, 'DUP-CODE-1'));
    }

    public function test_unknown_plain_code_is_not_found(): void
    {
        $this->expectReason(QrResolveException::NOT_FOUND, fn () => $this->svc->resolve($this->school->id, 'NOPE-' . uniqid()));
    }

    public function test_plain_resolution_is_tenant_scoped(): void
    {
        // A code that exists in THIS school is not resolvable under a different school id.
        $this->student('TENANT-1');
        $this->expectReason(
            QrResolveException::NOT_FOUND,
            fn () => $this->svc->resolve($this->school->id + 987654, 'TENANT-1')
        );
    }

    public function test_strict_mode_rejects_existing_plain_code(): void
    {
        $this->student('STRICT-ADM-1');
        $this->expectReason(
            QrResolveException::SIGNED_REQUIRED,
            fn () => $this->svc->resolve($this->school->id, 'STRICT-ADM-1', true)
        );
    }

    public function test_strict_mode_still_accepts_signed_token(): void
    {
        $student = $this->student('STRICT-ADM-2');
        $token = $this->svc->makeForStudent($student);
        $r = $this->svc->resolve($this->school->id, $token, true);
        $this->assertSame((int) $student->id, $r['id']);
    }
}

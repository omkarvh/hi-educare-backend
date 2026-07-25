<?php

namespace Tests\Feature\Student;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use App\Services\Academic\AcademicYearService;
use App\Services\Student\StudentLifecycleException;
use App\Services\Student\StudentLifecycleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use OwenIt\Auditing\Models\Audit;
use Tests\TestCase;

/**
 * Phase: Student Lifecycle Hardening — Slice 1.
 * The StudentLifecycleService keeps students.status and student_session.status in
 * sync on every transition, guards illegal moves, and audits both. Live MySQL.
 */
class StudentLifecycleServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected StudentLifecycleService $svc;
    protected AcademicSession $session;
    protected SchoolClass $class;
    protected Section $section;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name' => 'LCS', 'email' => 'lcs_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);

        // A controlled current session so the service can resolve "current enrollment".
        $this->session = AcademicSession::create(['school_id' => $this->school->id, 'name' => 'LCS ' . uniqid(), 'is_current' => false]);
        app(AcademicYearService::class)->setCurrent($this->session);
        $this->class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'LCScls ' . uniqid()]);
        $this->section = Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'name' => 'A']);

        $this->svc = new StudentLifecycleService(new AcademicYearService());
    }

    private function makeStudent(): Student
    {
        return Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(),
            'roll_no' => (string) random_int(10000, 99999), 'first_name' => 'T', 'last_name' => 'S',
            'gender' => 'male', 'date_of_birth' => '2015-01-01',
            'father_name' => 'F', 'father_phone' => '9999999999', 'status' => 'active',
        ]);
    }

    private function enroll(Student $s, ?AcademicSession $sess = null, ?SchoolClass $c = null, ?Section $sec = null): StudentSession
    {
        return StudentSession::create([
            'student_id' => $s->id,
            'academic_session_id' => ($sess ?? $this->session)->id,
            'school_class_id' => ($c ?? $this->class)->id,
            'section_id' => ($sec ?? $this->section)->id,
            'status' => 'active',
        ]);
    }

    private function ssStatus(Student $s, AcademicSession $sess): ?string
    {
        return StudentSession::where('student_id', $s->id)->where('academic_session_id', $sess->id)->value('status');
    }

    private function activeCount(): int
    {
        return Student::where('school_id', $this->school->id)->where('status', 'active')->count();
    }

    // ----------------------------------------------------------- the two fixes

    public function test_leave_syncs_person_and_enrollment(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);

        $this->svc->leave($s, 'relocated');
        $s->refresh();

        $this->assertSame(Student::STATUS_LEFT, $s->status);
        $this->assertSame('relocated', $s->reason_for_leaving);
        $this->assertSame(StudentSession::STATUS_LEFT, $this->ssStatus($s, $this->session)); // FIX for gap 1
    }

    public function test_graduate_syncs_person_and_enrollment_and_frees_seat(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);
        $before = $this->activeCount();

        $this->svc->graduate($s);
        $s->refresh();

        $this->assertSame(Student::STATUS_PASSED_OUT, $s->status);                              // FIX for gap 2
        $this->assertSame(StudentSession::STATUS_GRADUATED, $this->ssStatus($s, $this->session));
        $this->assertSame($before - 1, $this->activeCount(), 'A graduate frees a plan seat.');
    }

    // ------------------------------------------------------------- transitions

    public function test_suspend_sets_inactive_but_keeps_enrollment(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);

        $this->svc->suspend($s, 'medical leave');
        $s->refresh();

        $this->assertSame(Student::STATUS_INACTIVE, $s->status);
        // Intentional: suspension is temporary, so the enrollment is preserved.
        $this->assertSame(StudentSession::STATUS_ACTIVE, $this->ssStatus($s, $this->session));
    }

    public function test_reactivate_from_left_restores_enrollment(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);

        $this->svc->leave($s, 'paused');
        $this->svc->reactivate($s);
        $s->refresh();

        $this->assertSame(Student::STATUS_ACTIVE, $s->status);
        $this->assertSame(StudentSession::STATUS_ACTIVE, $this->ssStatus($s, $this->session));
    }

    public function test_transfer_moves_class_and_keeps_active(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);
        $toClass = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'Dest ' . uniqid()]);
        $toSection = Section::create(['school_id' => $this->school->id, 'school_class_id' => $toClass->id, 'name' => 'B']);

        $this->svc->transfer($s, $toClass->id, $toSection->id);

        $row = StudentSession::where('student_id', $s->id)->where('academic_session_id', $this->session->id)->first();
        $this->assertSame($toClass->id, $row->school_class_id);
        $this->assertSame($toSection->id, $row->section_id);
        $this->assertSame(StudentSession::STATUS_ACTIVE, $row->status);
        $this->assertSame(Student::STATUS_ACTIVE, $s->fresh()->status);
    }

    public function test_graduate_accepts_explicit_enrollment_for_rollover_reuse(): void
    {
        // Enroll in a NON-current session and graduate that specific enrollment.
        $other = AcademicSession::create(['school_id' => $this->school->id, 'name' => 'Old ' . uniqid(), 'is_current' => false]);
        $s = $this->makeStudent();
        $enrollment = $this->enroll($s, $other);

        $this->svc->graduate($s, $enrollment);

        $this->assertSame(StudentSession::STATUS_GRADUATED, $this->ssStatus($s, $other));
        $this->assertSame(Student::STATUS_PASSED_OUT, $s->fresh()->status);
    }

    // ------------------------------------------------------------------ guards

    public function test_cannot_graduate_a_left_student(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);
        $this->svc->leave($s, 'gone');

        $this->expectException(StudentLifecycleException::class);
        $this->svc->graduate($s);
    }

    public function test_cannot_transfer_a_passed_out_student(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);
        $this->svc->graduate($s);

        $this->expectException(StudentLifecycleException::class);
        $this->svc->transfer($s, $this->class->id, $this->section->id);
    }

    public function test_cannot_leave_twice_and_cannot_reactivate_passed_out(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);
        $this->svc->leave($s, 'first');

        try {
            $this->svc->leave($s, 'again');
            $this->fail('Leaving an already-left student should be rejected.');
        } catch (StudentLifecycleException $e) {
            // expected
        }

        $g = $this->makeStudent();
        $this->enroll($g);
        $this->svc->graduate($g);

        $this->expectException(StudentLifecycleException::class);
        $this->svc->reactivate($g); // passed-out cannot be reactivated
    }

    public function test_transfer_rejects_foreign_class(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);

        $this->expectException(StudentLifecycleException::class);
        $this->svc->transfer($s, PHP_INT_MAX - 1, PHP_INT_MAX - 1);
    }

    // ------------------------------------------------------- invariant + audit

    public function test_is_consistent_detects_drift(): void
    {
        $s = $this->makeStudent();
        $this->enroll($s);
        $this->svc->graduate($s);
        $this->assertTrue($this->svc->isConsistent($s->fresh()));

        // Manually create drift: person active but enrollment graduated.
        $drift = $this->makeStudent();
        $e = $this->enroll($drift);
        $e->update(['status' => StudentSession::STATUS_GRADUATED]); // person left active
        $this->assertFalse($this->svc->isConsistent($drift->fresh()));
    }

    public function test_transitions_are_audited_on_both_models(): void
    {
        config(['audit.console' => true]); // owen-it skips CLI auditing by default

        $s = $this->makeStudent();
        $this->enroll($s);
        $this->svc->leave($s, 'audit me');

        $personAudit = Audit::where('auditable_id', $s->id)->where('auditable_type', 'like', '%Student')
            ->where('event', 'updated')->exists();
        $enrollAudit = Audit::where('auditable_type', 'like', '%StudentSession')
            ->where('event', 'updated')->exists();

        $this->assertTrue($personAudit, 'Leaving should audit the student.');
        $this->assertTrue($enrollAudit, 'Leaving should audit the enrollment.');
    }
}

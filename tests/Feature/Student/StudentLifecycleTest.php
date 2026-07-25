<?php

namespace Tests\Feature\Student;

use App\Http\Controllers\School\Student\DisableStudentController;
use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use App\Services\Academic\AcademicRolloverService;
use App\Services\Academic\AcademicYearService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Student lifecycle — CURRENT-BEHAVIOR characterization (cross-module + depth).
 *
 * This locks down what the system does TODAY across every status consumer (roster,
 * plan-limit count, siblings, unassigned pool) through the real transition code
 * (admission create, DisableStudentController, AcademicRolloverService). It is GREEN
 * on purpose — it is the regression net to build the Student Lifecycle Hardening on.
 *
 * Where current behavior is a KNOWN GAP (the two status fields drifting), the
 * assertion documents reality and is tagged `GAP:` — those are the asserts the
 * hardening will flip. See docs/student-lifecycle-hardening-plan.md.
 *
 * Runs on the dev MySQL (`backend-webx`) inside a rolled-back transaction.
 */
class StudentLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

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
                'name' => 'Lifecycle', 'email' => 'lc_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);
    }

    // ---------------------------------------------------------------- fixtures

    private function makeSession(): AcademicSession
    {
        return AcademicSession::create(['school_id' => $this->school->id, 'name' => 'LC ' . uniqid(), 'is_current' => false]);
    }

    private function makeClass(): SchoolClass
    {
        return SchoolClass::create(['school_id' => $this->school->id, 'name' => 'LCcls ' . uniqid()]);
    }

    private function makeSection(SchoolClass $c): Section
    {
        return Section::create(['school_id' => $this->school->id, 'school_class_id' => $c->id, 'name' => 'A']);
    }

    private function makeStudent(?string $guardianEmail = null): Student
    {
        return Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(),
            'roll_no' => (string) random_int(10000, 99999), 'first_name' => 'T', 'last_name' => 'S',
            'gender' => 'male', 'date_of_birth' => '2015-01-01',
            'father_name' => 'F', 'father_phone' => '9999999999', 'status' => 'active',
            'guardian_email' => $guardianEmail,
        ]);
    }

    /** Mirrors what StudentController@store does on admission. */
    private function admit(SchoolClass $c, Section $sec, AcademicSession $sess, ?string $guardianEmail = null): Student
    {
        $student = $this->makeStudent($guardianEmail);
        StudentSession::create([
            'student_id' => $student->id, 'academic_session_id' => $sess->id,
            'school_class_id' => $c->id, 'section_id' => $sec->id, 'status' => 'active',
        ]);
        return $student;
    }

    private function leave(Student $s, string $status = 'left', ?string $reason = 'moved'): void
    {
        $req = Request::create('/', 'POST', ['status' => $status, 'reason_for_leaving' => $reason]);
        $req->setUserResolver(fn () => $this->user);
        (new DisableStudentController())->updateStatus($req, $s);
        $s->refresh();
    }

    private function rollover(): AcademicRolloverService
    {
        return new AcademicRolloverService(new AcademicYearService());
    }

    // ------------------------------------------------------- consumer queries

    private function inRoster(Student $s, AcademicSession $sess): bool
    {
        return Student::where('students.status', 'active')->whereKey($s->id)
            ->whereHas('sessions', fn ($q) => $q->where('academic_session_id', $sess->id)->where('status', 'active'))
            ->exists();
    }

    private function inUnassignedPool(Student $s, AcademicSession $sess): bool
    {
        return Student::where('status', 'active')->whereKey($s->id)
            ->whereDoesntHave('sessions', fn ($q) => $q->where('academic_session_id', $sess->id)->where('status', 'active'))
            ->whereDoesntHave('sessions', fn ($q) => $q->where('status', 'graduated'))
            ->exists();
    }

    private function activeCount(): int
    {
        return Student::where('school_id', $this->school->id)->where('status', 'active')->count();
    }

    private function ssStatus(Student $s, AcademicSession $sess): ?string
    {
        return StudentSession::where('student_id', $s->id)->where('academic_session_id', $sess->id)->value('status');
    }

    // ============================================================ ADMISSION

    public function test_admission_creates_active_student_in_roster_and_plan_count(): void
    {
        $sess = $this->makeSession();
        $c = $this->makeClass(); $sec = $this->makeSection($c);

        $before = $this->activeCount();
        $s = $this->admit($c, $sec, $sess);

        $this->assertSame('active', $s->status);
        $this->assertSame('active', $this->ssStatus($s, $sess));
        $this->assertTrue($this->inRoster($s, $sess));
        $this->assertSame($before + 1, $this->activeCount(), 'A new admission consumes a plan seat.');
        $this->assertSame($c->id, $this->ssStatus($s, $sess) ? StudentSession::where('student_id', $s->id)->where('academic_session_id', $sess->id)->value('school_class_id') : null);
    }

    // ============================================================ PROMOTION

    public function test_promotion_moves_enrollment_and_keeps_person_active(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $cA = $this->makeClass(); $secA = $this->makeSection($cA);
        $cB = $this->makeClass(); $secB = $this->makeSection($cB);
        $s = $this->admit($cA, $secA, $source);

        $this->rollover()->commit($this->school->id, $source->id, $target->id, [
            ['from_class_id' => $cA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $cB->id, 'to_section_id' => $secB->id],
        ]);
        $s->refresh();

        $this->assertSame('active', $s->status, 'Promotion keeps the person active.');
        $this->assertSame('promoted', $this->ssStatus($s, $source));
        $this->assertSame('active', $this->ssStatus($s, $target));
        $this->assertTrue($this->inRoster($s, $target));
        $this->assertFalse($this->inRoster($s, $source), 'No longer an active enrollment in the old year.');
    }

    // ============================================================ LEAVING

    public function test_leaving_removes_from_roster_plan_and_siblings_but_enrollment_drifts(): void
    {
        $sess = $this->makeSession();
        $c = $this->makeClass(); $sec = $this->makeSection($c);
        $email = 'guardian_' . uniqid() . '@example.com';
        $a = $this->admit($c, $sec, $sess, $email);
        $b = $this->admit($c, $sec, $sess, $email); // sibling (shared guardian_email)

        $this->assertTrue($a->fresh()->siblings->contains($b->id), 'Same-guardian students are siblings while active.');
        $before = $this->activeCount();

        $this->leave($a, 'left');

        // Person-level effects — all correct.
        $this->assertSame('left', $a->status);
        $this->assertSame('moved', $a->reason_for_leaving);
        $this->assertFalse($this->inRoster($a, $sess), 'A left student drops out of the roster.');
        $this->assertSame($before - 1, $this->activeCount(), 'A left student frees a plan seat.');
        $this->assertFalse($b->fresh()->siblings->contains($a->id), 'A left student is no longer a sibling.');

        // GAP: leaving does NOT sync the enrollment — the student_session stays 'active'.
        // After hardening this should be 'left'.
        $this->assertSame('active', $this->ssStatus($a, $sess),
            'CURRENT BEHAVIOR (drift): student_session is not updated on leave.');
    }

    public function test_reactivation_restores_active_person(): void
    {
        $sess = $this->makeSession();
        $c = $this->makeClass(); $sec = $this->makeSection($c);
        $s = $this->admit($c, $sec, $sess);

        $this->leave($s, 'left');
        $this->assertSame('left', $s->status);

        $this->leave($s, 'active', null); // re-enable via the same controller
        $this->assertSame('active', $s->status);
        // Enrollment was never touched, so the student is immediately back in the roster.
        $this->assertTrue($this->inRoster($s, $sess));
    }

    // ============================================================ GRADUATION

    public function test_graduation_marks_enrollment_but_person_status_drifts(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $cTerminal = $this->makeClass(); $secT = $this->makeSection($cTerminal);
        $s = $this->admit($cTerminal, $secT, $source);

        $before = $this->activeCount();
        $this->rollover()->commit($this->school->id, $source->id, $target->id, [
            ['from_class_id' => $cTerminal->id, 'from_section_id' => $secT->id, 'action' => 'graduate'],
        ]);
        $s->refresh();

        // Enrollment-level effect — correct.
        $this->assertSame('graduated', $this->ssStatus($s, $source));
        $this->assertNull($this->ssStatus($s, $target), 'A graduate gets no new enrollment.');
        $this->assertFalse($this->inUnassignedPool($s, $target), 'Graduates are excluded from the unassigned pool (Phase 2).');

        // GAP: graduation does NOT update the person — they stay 'active' and keep consuming a plan seat.
        // After hardening this should be 'passed_out' and the seat should free.
        $this->assertSame('active', $s->status,
            'CURRENT BEHAVIOR (drift): students.status is not set to passed_out on graduation.');
        $this->assertSame($before, $this->activeCount(),
            'CURRENT BEHAVIOR (drift): a graduate still counts toward the active/plan-limit total.');
    }

    // ============================================================ DEPTH

    public function test_cannot_double_enroll_in_one_session(): void
    {
        $sess = $this->makeSession();
        $c = $this->makeClass(); $sec = $this->makeSection($c);
        $s = $this->admit($c, $sec, $sess);

        $this->expectException(QueryException::class);
        StudentSession::create([
            'student_id' => $s->id, 'academic_session_id' => $sess->id,
            'school_class_id' => $c->id, 'section_id' => $sec->id, 'status' => 'active',
        ]);
    }

    public function test_unenrolled_student_is_null_safe(): void
    {
        $s = $this->makeStudent(); // admitted as a person but never enrolled
        $this->assertNull($s->currentClassId());
        $this->assertNull($s->currentSectionId());
        $this->assertNull($s->currentSessionId());
    }

    // ============================================================ SUSPEND

    public function test_suspend_inactive_path(): void
    {
        $sess = $this->makeSession();
        $c = $this->makeClass(); $sec = $this->makeSection($c);
        $s = $this->admit($c, $sec, $sess);
        $before = $this->activeCount();

        $this->leave($s, 'inactive', 'medical break');

        $this->assertSame('inactive', $s->status);
        $this->assertFalse($this->inRoster($s, $sess), 'A suspended student is off the roster.');
        $this->assertSame($before - 1, $this->activeCount(), 'A suspended student frees a plan seat (status != active).');
        // GAP: same drift — the enrollment is untouched.
        $this->assertSame('active', $this->ssStatus($s, $sess),
            'CURRENT BEHAVIOR (drift): student_session is not updated on suspend.');
    }

    public function test_leaving_an_already_left_student_is_harmless(): void
    {
        $sess = $this->makeSession();
        $c = $this->makeClass(); $sec = $this->makeSection($c);
        $s = $this->admit($c, $sec, $sess);

        $this->leave($s, 'left', 'first');
        $this->leave($s, 'left', 'second'); // current behavior: just overwrites reason

        $this->assertSame('left', $s->status);
        $this->assertSame('second', $s->reason_for_leaving);
    }

    // ============================================================ MULTI-YEAR DEPTH

    public function test_multi_year_journey_preserves_full_enrollment_history(): void
    {
        $y1 = $this->makeSession(); $y2 = $this->makeSession();
        $y3 = $this->makeSession(); $y4 = $this->makeSession();
        $cA = $this->makeClass(); $secA = $this->makeSection($cA);
        $cB = $this->makeClass(); $secB = $this->makeSection($cB);
        $cC = $this->makeClass(); $secC = $this->makeSection($cC);

        $s = $this->admit($cA, $secA, $y1);

        $this->rollover()->commit($this->school->id, $y1->id, $y2->id, [
            ['from_class_id' => $cA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $cB->id, 'to_section_id' => $secB->id],
        ]);
        $this->rollover()->commit($this->school->id, $y2->id, $y3->id, [
            ['from_class_id' => $cB->id, 'from_section_id' => $secB->id, 'action' => 'promote', 'to_class_id' => $cC->id, 'to_section_id' => $secC->id],
        ]);
        $this->rollover()->commit($this->school->id, $y3->id, $y4->id, [
            ['from_class_id' => $cC->id, 'from_section_id' => $secC->id, 'action' => 'graduate'],
        ]);

        // Every year's enrollment is preserved as immutable history (no cascade/overwrite).
        $this->assertSame('promoted', $this->ssStatus($s, $y1));
        $this->assertSame('promoted', $this->ssStatus($s, $y2));
        $this->assertSame('graduated', $this->ssStatus($s, $y3));
        $this->assertNull($this->ssStatus($s, $y4), 'A graduate gets no enrollment in the following year.');
        $this->assertSame(3, StudentSession::where('student_id', $s->id)->count(), 'Three years of enrollment history retained.');
    }

    // ============================================================ LIFECYCLE x RESOLVER

    public function test_current_session_resolves_to_promoted_enrollment_after_activation(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $cA = $this->makeClass(); $secA = $this->makeSection($cA);
        $cB = $this->makeClass(); $secB = $this->makeSection($cB);
        $s = $this->admit($cA, $secA, $source);

        // Roll forward AND activate the target as the current session.
        $this->rollover()->commit($this->school->id, $source->id, $target->id, [
            ['from_class_id' => $cA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $cB->id, 'to_section_id' => $secB->id],
        ], ['activate_target' => true]);

        // currentClassId resolves via the now-current session → the NEW class.
        $fresh = Student::find($s->id);
        $this->assertSame($cB->id, $fresh->currentClassId());
        $this->assertSame($secB->id, $fresh->currentSectionId());
        $this->assertSame($target->id, $fresh->currentSessionId());
    }
}

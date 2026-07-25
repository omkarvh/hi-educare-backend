<?php

namespace Tests\Feature\Academics;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Support\AcademicContext;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Roster vs Register — the rule that a student's presence in a session's records
 * is decided by `student_session.academic_session_id` and NOTHING ELSE.
 *
 * The bug these tests exist to prevent: treating `student_session.status` as a
 * visibility flag. It is an OUTCOME ("how did this year end?"), frozen forever.
 * Filtering a past session on `status = active` throws away everyone who was
 * promoted out of it — i.e. almost the entire year — which is why browsing a
 * closed session showed an empty student list.
 *
 * See docs/session-history-design.md.
 */
class StudentRegisterScopeTest extends TimetableTestCase
{
    private SchoolClass $class;
    private Section $sec;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = $this->makeClass();
        $this->sec   = $this->makeSection($this->class);
    }

    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function newSession(string $label, bool $isCurrent = false): AcademicSession
    {
        return AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => $label . ' ' . uniqid(),
            'is_current' => $isCurrent,
        ]);
    }

    private function newStudent(string $personStatus = 'active'): Student
    {
        return Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => 'REG-' . strtoupper(uniqid()),
            'roll_no'       => (string) random_int(1, 9999),
            'first_name'    => 'Reg', 'last_name' => 'Student', 'gender' => 'Male',
            'date_of_birth' => now()->subYears(12)->toDateString(),
            'father_name'   => 'Father', 'father_phone' => '9990001112',
            'status'        => $personStatus,
        ]);
    }

    private function enrollIn(Student $s, AcademicSession $session, string $outcome): StudentSession
    {
        return StudentSession::create([
            'student_id'          => $s->id,
            'academic_session_id' => $session->id,
            'school_class_id'     => $this->class->id,
            'section_id'          => $this->sec->id,
            'status'              => $outcome,
        ]);
    }

    /**
     * The headline case: a student studies in the past year, is promoted out of
     * it, and must still appear on that year's register — with the class they
     * actually sat in that year.
     */
    public function test_a_promoted_student_stays_on_the_register_of_the_year_they_left(): void
    {
        $past    = $this->newSession('Past');
        $current = $this->newSession('Current', true);

        $promoted = $this->newStudent();
        $this->enrollIn($promoted, $past, StudentSession::STATUS_PROMOTED);
        $this->enrollIn($promoted, $current, StudentSession::STATUS_ACTIVE);

        $stayed = $this->newStudent();
        $this->enrollIn($stayed, $past, StudentSession::STATUS_ACTIVE);

        // The register of the past year holds BOTH — that is what a register is.
        $register = Student::onRegister($past->id)->pluck('students.id');
        $this->assertTrue($register->contains($promoted->id), 'A promoted student vanished from the register of the year they were promoted out of.');
        $this->assertTrue($register->contains($stayed->id));

        // The roster of the past year holds only the one still marked active.
        $roster = Student::onRoster($past->id)->pluck('students.id');
        $this->assertFalse($roster->contains($promoted->id));
        $this->assertTrue($roster->contains($stayed->id));
    }

    /**
     * A graduated batch must not disappear from the years they studied in.
     * `students.status` is a fact about TODAY; it must never filter history.
     */
    public function test_a_passed_out_student_stays_on_the_register(): void
    {
        $past = $this->newSession('Past');

        $alumnus = $this->newStudent(Student::STATUS_PASSED_OUT);
        $this->enrollIn($alumnus, $past, StudentSession::STATUS_GRADUATED);

        $this->assertTrue(
            Student::onRegister($past->id)->pluck('students.id')->contains($alumnus->id),
            'A passed-out student vanished from the register of a year they studied in — old marksheets and TCs become unprintable.'
        );

        $this->assertFalse(Student::onRoster($past->id)->pluck('students.id')->contains($alumnus->id));
    }

    /** A student who left mid-year was still on that year's register. */
    public function test_a_student_who_left_stays_on_the_register(): void
    {
        $past = $this->newSession('Past');

        $leaver = $this->newStudent(Student::STATUS_LEFT);
        $this->enrollIn($leaver, $past, StudentSession::STATUS_LEFT);

        $this->assertTrue(Student::onRegister($past->id)->pluck('students.id')->contains($leaver->id));
        $this->assertFalse(Student::onRoster($past->id)->pluck('students.id')->contains($leaver->id));
    }

    /** The scopes follow the pin, so screens get history for free. */
    public function test_the_scopes_follow_the_pinned_session(): void
    {
        $past    = $this->newSession('Past');
        $current = $this->newSession('Current', true);

        $promoted = $this->newStudent();
        $this->enrollIn($promoted, $past, StudentSession::STATUS_PROMOTED);
        $this->enrollIn($promoted, $current, StudentSession::STATUS_ACTIVE);

        AcademicContext::setSession($past->id);
        $this->assertTrue(AcademicContext::isHistorical());
        $this->assertTrue(Student::onRegister()->pluck('students.id')->contains($promoted->id));

        AcademicContext::reset();
        $this->assertFalse(AcademicContext::isHistorical());
    }

    /**
     * The enrollment row exposed by the join is the one for the session being
     * viewed — so a past year shows the class the student sat in THAT year, not
     * the class they are in now.
     */
    public function test_the_register_exposes_that_years_class_and_outcome(): void
    {
        $past = $this->newSession('Past');

        $student = $this->newStudent();
        $this->enrollIn($student, $past, StudentSession::STATUS_PROMOTED);

        $row = Student::onRegister($past->id)->where('students.id', $student->id)->first();

        $this->assertSame(StudentSession::STATUS_PROMOTED, $row->enrollment_status);
        $this->assertSame($this->class->id, (int) $row->enrollment_class_id);
        $this->assertSame($this->sec->id, (int) $row->enrollment_section_id);
        $this->assertSame('Promoted', StudentSession::outcomeLabel($row->enrollment_status));
    }

    /**
     * The unique index on (student_id, academic_session_id) is what makes the
     * JOIN safe. If it ever disappears, the scopes would silently duplicate
     * students — so assert the invariant the design leans on.
     */
    public function test_the_join_cannot_duplicate_a_student(): void
    {
        $past = $this->newSession('Past');

        $student = $this->newStudent();
        $this->enrollIn($student, $past, StudentSession::STATUS_ACTIVE);

        $this->assertSame(1, Student::onRegister($past->id)->where('students.id', $student->id)->count());
    }

    /**
     * A session's register contains that session and nothing else. If the join
     * ever lost its session predicate it would quietly return every student of
     * every year — which would look "fixed" on the screen that was empty, while
     * silently corrupting every count in the system. So pin it down.
     */
    public function test_a_register_never_leaks_students_from_another_year(): void
    {
        $yearOne = $this->newSession('Year One');
        $yearTwo = $this->newSession('Year Two');

        $onlyInYearTwo = $this->newStudent();
        $this->enrollIn($onlyInYearTwo, $yearTwo, StudentSession::STATUS_ACTIVE);

        // Year One has an enrollment of its own, so the query is not trivially empty.
        $this->enrollIn($this->newStudent(), $yearOne, StudentSession::STATUS_ACTIVE);

        $this->assertFalse(
            Student::onRegister($yearOne->id)->pluck('students.id')->contains($onlyInYearTwo->id),
            "A student enrolled only in Year Two appeared on Year One's register."
        );
    }

    /**
     * The predicate-only scopes must select the same people as the joined ones, and
     * must survive DISTINCT/GROUP BY.
     *
     * The joined scopes set `select students.*, enr.*`, and Laravel's pluck() only
     * fills the column list when it is empty — so `onRegister()->distinct()->pluck()`
     * quietly returns one row per STUDENT instead of one per value. That bug shipped
     * a religion filter with 276 "distinct religions" in it. Hence whereOnRegister().
     */
    public function test_the_predicate_scopes_agree_with_the_joined_ones_and_survive_distinct(): void
    {
        $past = $this->newSession('Past');

        foreach (['Hindu', 'Hindu', 'Muslim'] as $religion) {
            $student = $this->newStudent();
            $student->update(['religion' => $religion]);
            $this->enrollIn($student, $past, StudentSession::STATUS_PROMOTED);
        }

        $this->assertSame(
            Student::onRegister($past->id)->count(),
            Student::whereOnRegister($past->id)->count(),
            'The joined and predicate register scopes disagree about who is on the register.'
        );

        $religions = Student::whereOnRegister($past->id)
            ->whereNotNull('religion')
            ->distinct()
            ->pluck('religion');

        $this->assertSame(
            ['Hindu', 'Muslim'],
            $religions->sort()->values()->all(),
            'DISTINCT collapsed over the wrong columns — it returned one row per student, not per religion.'
        );
    }

    /** An unresolvable session yields nothing — never "every student, every year". */
    public function test_an_unresolvable_session_returns_empty(): void
    {
        $this->enrollIn($this->newStudent(), $this->newSession('Past'), StudentSession::STATUS_ACTIVE);

        $this->assertSame(0, Student::onRegister(0)->count());
        $this->assertSame(0, Student::onRoster(0)->count());
    }
}

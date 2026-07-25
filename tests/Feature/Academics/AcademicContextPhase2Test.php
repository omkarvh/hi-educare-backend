<?php

namespace Tests\Feature\Academics;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\StudentSession;
use App\Support\AcademicContext;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 2 (bypass migration) — model-level `is_current` call sites must honor
 * the AcademicContext pin while staying byte-identical in Live mode:
 *   - School::currentSession() now delegates to AcademicYearService.
 *   - Section::students() resolves the roster for the pinned session.
 */
class AcademicContextPhase2Test extends TimetableTestCase
{
    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function makePastSession(): AcademicSession
    {
        return AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => 'P2 Past ' . uniqid(),
            'is_current' => false,
        ]);
    }

    private function enroll(AcademicSession $session, int $classId, int $sectionId): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => 'P2-' . strtoupper(uniqid()),
            'roll_no' => (string) random_int(1, 9999),
            'first_name' => 'P2', 'last_name' => 'Student', 'gender' => 'Male',
            'date_of_birth' => now()->subYears(9)->toDateString(),
            'father_name' => 'Father', 'father_phone' => '9991112223', 'status' => 'active',
        ]);
        StudentSession::create([
            'student_id' => $student->id, 'academic_session_id' => $session->id,
            'school_class_id' => $classId, 'section_id' => $sectionId, 'status' => 'active',
        ]);

        return $student;
    }

    public function test_school_current_session_is_live_identical_without_a_pin(): void
    {
        AcademicContext::reset();

        $resolved = $this->school->currentSession();

        $this->assertNotNull($resolved);
        $this->assertSame($this->sessionId, $resolved->id, 'Live mode must resolve the is_current session');
    }

    public function test_school_current_session_follows_the_pin(): void
    {
        $past = $this->makePastSession();

        AcademicContext::setSession($past->id);
        app(\App\Services\Academic\AcademicYearService::class)->flush();

        $this->assertSame($past->id, $this->school->currentSession()?->id);
    }

    public function test_section_students_follows_the_pin(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $past = $this->makePastSession();

        $currentStudent = $this->enroll(AcademicSession::findOrFail($this->sessionId), $class->id, $section->id);
        $pastStudent = $this->enroll($past, $class->id, $section->id);

        // Live mode: only the current-session enrollment is on the roster.
        AcademicContext::reset();
        $liveIds = $section->students()->pluck('students.id')->all();
        $this->assertContains($currentStudent->id, $liveIds);
        $this->assertNotContains($pastStudent->id, $liveIds);

        // Pinned: the past session's enrollment, and only it.
        AcademicContext::setSession($past->id);
        $pinnedIds = $section->students()->pluck('students.id')->all();
        $this->assertContains($pastStudent->id, $pinnedIds);
        $this->assertNotContains($currentStudent->id, $pinnedIds);
    }
}

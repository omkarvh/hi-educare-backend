<?php

namespace Tests\Feature\Exam;

use App\Http\Controllers\School\Exam\ExamMarksController;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamMarkDistribution;
use App\Models\ExamType;
use App\Models\Student;
use App\Models\StudentSession;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 6 (consistency hardening) — exam controllers must scope their student
 * roster to the session the user is actually WORKING IN (AcademicContext), not
 * blindly to the `is_current` session. With multi-session support a school can
 * operate inside a past/future session; previously marks-entry / admit-cards /
 * marksheets silently pulled the is_current roster instead.
 *
 * This drives ExamMarksController::marksData (which resolves via workingSession()):
 * a student enrolled ONLY in a non-current session is invisible by default but
 * appears once that session is the active AcademicContext.
 */
class ExamWorkingSessionTest extends TimetableTestCase
{
    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    /** A student enrolled in a specific (non-default) session + class/section. */
    private function studentInSession(int $sessionId, int $classId, int $sectionId): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-' . strtoupper(uniqid()),
            'roll_no' => (string) random_int(1, 9999),
            'first_name' => 'Ctx', 'last_name' => 'Student', 'gender' => 'Male',
            'date_of_birth' => now()->subYears(9)->toDateString(),
            'father_name' => 'Father', 'father_phone' => '9991112223', 'status' => 'active',
        ]);
        StudentSession::create([
            'student_id' => $student->id, 'academic_session_id' => $sessionId,
            'school_class_id' => $classId, 'section_id' => $sectionId, 'status' => 'active',
        ]);
        return $student;
    }

    private function marksDataCount(int $examId, int $classId, int $sectionId, int $subjectId): int
    {
        $req = Request::create('/', 'GET', [
            'exam_id' => $examId, 'class_id' => $classId, 'section_id' => $sectionId, 'subject_id' => $subjectId,
        ]);
        $req->setUserResolver(fn () => $this->admin);

        $resp = (new ExamMarksController())->marksData($req);
        return (int) (json_decode($resp->getContent())->recordsTotal ?? 0);
    }

    public function test_marks_roster_follows_academic_context_session(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $type = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);
        $exam = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Term ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
        ExamMarkDistribution::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id,
            'subject_id' => $subject->id, 'exam_type_id' => $type->id, 'max_marks' => 100, 'passing_marks' => 33,
        ]);

        // A second, NON-current session with a student enrolled only there.
        $otherSession = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'Prior Year ' . uniqid(), 'is_current' => false,
        ]);
        $this->studentInSession($otherSession->id, $class->id, $section->id);

        // Default: workingSession() falls back to is_current → the other-session
        // student is NOT in this class/section roster.
        AcademicContext::reset();
        $this->assertSame(0, $this->marksDataCount($exam->id, $class->id, $section->id, $subject->id),
            'Without an override the roster uses the is_current session');

        // Override the working session → the same student now appears.
        AcademicContext::setSession($otherSession->id);
        $this->assertSame(1, $this->marksDataCount($exam->id, $class->id, $section->id, $subject->id),
            'With an AcademicContext override the roster follows that session');
    }
}

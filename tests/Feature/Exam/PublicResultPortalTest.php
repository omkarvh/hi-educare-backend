<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamResultPublication;
use App\Models\ExamStudentHold;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\Student;
use App\Services\PublicResultService;
use App\Services\ResultComputationService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 5 — school-scoped public result portal.
 *
 * Focus: the security-critical lookup — only public + published + un-restricted
 * results are returned, two-factor (admission no + DOB), no enumeration.
 */
class PublicResultPortalTest extends TimetableTestCase
{
    private PublicResultService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(PublicResultService::class);
        foreach ([['A', 80, 100], ['B', 60, 79.99], ['C', 33, 59.99], ['F', 0, 32.99]] as [$n, $min, $max]) {
            Grade::firstOrCreate(['school_id' => $this->school->id, 'name' => $n], ['min_percentage' => $min, 'max_percentage' => $max]);
        }
    }

    /** Build a published, public exam with one snapshotted student. */
    private function setupExam(bool $isPublic = true, bool $toppers = false): array
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $type = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);
        $exam = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Term ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
        $dist = ExamMarkDistribution::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id,
            'subject_id' => $subject->id, 'exam_type_id' => $type->id, 'max_marks' => 100, 'passing_marks' => 33,
        ]);
        $student = $this->makeStudent($section);
        ExamMark::create(['school_id' => $this->school->id, 'exam_mark_distribution_id' => $dist->id, 'student_id' => $student->id, 'marks_obtained' => 85, 'attendance_status' => 'present']);

        app(ResultComputationService::class)->compute($exam, $class->id, $section->id, publish: true);

        $pub = ExamResultPublication::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => null, 'section_id' => null,
            'is_published' => true, 'is_public' => $isPublic, 'show_public_toppers' => $toppers, 'display_rank' => 'total',
        ]);

        return compact('exam', 'student', 'pub');
    }

    private function dob(Student $s): string
    {
        return $s->date_of_birth->format('Y-m-d');
    }

    public function test_successful_lookup_returns_result(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam();

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, $this->dob($student));

        $this->assertTrue($res['ok']);
        $this->assertEquals(85.0, $res['result']['percentage']);
        $this->assertSame('pass', $res['result']['result_status']);
    }

    public function test_non_public_exam_is_not_looked_up(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam(isPublic: false);

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, $this->dob($student));
        $this->assertFalse($res['ok']);
        $this->assertSame('exam_not_public', $res['reason']);
    }

    public function test_wrong_dob_fails_uniformly(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam();

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, '1990-01-01');
        $this->assertFalse($res['ok']);
        $this->assertSame('dob_mismatch', $res['reason']);
    }

    public function test_unknown_admission_fails(): void
    {
        ['exam' => $exam] = $this->setupExam();

        $res = $this->svc->lookup($this->school, $exam->id, 'NOPE-999', '2015-01-01');
        $this->assertFalse($res['ok']);
        $this->assertSame('student_not_found', $res['reason']);
    }

    public function test_result_hold_blocks_public_lookup(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam();
        ExamStudentHold::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'student_id' => $student->id,
            'scope' => 'result', 'reason' => 'Fees',
        ]);

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, $this->dob($student));
        $this->assertFalse($res['ok']);
        $this->assertStringStartsWith('gate:', $res['reason']);
    }

    public function test_summary_toppers_gated_by_flag(): void
    {
        ['exam' => $hidden] = $this->setupExam(toppers: false);
        $data = $this->svc->summary($this->school, $hidden->id);
        $this->assertFalse($data['show_toppers']);
        $this->assertEmpty($data['toppers']);

        ['exam' => $shown] = $this->setupExam(toppers: true);
        $data2 = $this->svc->summary($this->school, $shown->id);
        $this->assertTrue($data2['show_toppers']);
        $this->assertNotEmpty($data2['toppers']);
    }
}

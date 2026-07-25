<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamResult;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultComputationService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 2 — immutable result snapshot engine.
 */
class ResultComputationServiceTest extends TimetableTestCase
{
    private ResultComputationService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(ResultComputationService::class);
        // Grading scale (idempotent for the school).
        foreach ([['A', 80, 100], ['B', 60, 79.99], ['C', 33, 59.99], ['F', 0, 32.99]] as [$n, $min, $max]) {
            Grade::firstOrCreate(
                ['school_id' => $this->school->id, 'name' => $n],
                ['min_percentage' => $min, 'max_percentage' => $max]
            );
        }
    }

    private function distribution(Exam $exam, SchoolClass $class, Subject $subject, ExamType $type): ExamMarkDistribution
    {
        return ExamMarkDistribution::create([
            'school_id'      => $this->school->id,
            'exam_id'        => $exam->id,
            'school_class_id'=> $class->id,
            'subject_id'     => $subject->id,
            'exam_type_id'   => $type->id,
            'max_marks'      => 100,
            'passing_marks'  => 33,
        ]);
    }

    private function mark(ExamMarkDistribution $dist, Student $student, ?float $obtained, string $status = 'present'): void
    {
        ExamMark::create([
            'school_id'                 => $this->school->id,
            'exam_mark_distribution_id' => $dist->id,
            'student_id'                => $student->id,
            'marks_obtained'            => $status === 'absent' ? null : $obtained,
            'attendance_status'         => $status,
        ]);
    }

    public function test_computes_totals_grade_status_and_rank(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $sci   = $this->makeSubject($class, 'Science');
        $type  = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);

        $exam = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Term ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);

        $dMaths = $this->distribution($exam, $class, $maths, $type);
        $dSci   = $this->distribution($exam, $class, $sci, $type);

        $top = $this->makeStudent($section);   // 80 + 90 = 170 / 200 = 85% -> A, pass, rank 1
        $this->mark($dMaths, $top, 80);
        $this->mark($dSci, $top, 90);

        $comp = $this->makeStudent($section);  // 20(fail) + 70 = 90 / 200 = 45% -> compartment, rank 2
        $this->mark($dMaths, $comp, 20);
        $this->mark($dSci, $comp, 70);

        $written = $this->svc->compute($exam, $class->id, $section->id, publish: true);
        $this->assertSame(2, $written);

        $topResult = ExamResult::where('exam_id', $exam->id)->where('student_id', $top->id)->current()->first();
        $this->assertNotNull($topResult);
        $this->assertEquals(170, (float) $topResult->total_obtained);
        $this->assertEquals(200, (float) $topResult->total_max);
        $this->assertEquals(85.0, (float) $topResult->percentage);
        $this->assertSame('A', $topResult->overall_grade);
        $this->assertSame('pass', $topResult->result_status);
        $this->assertSame('First', $topResult->division);
        $this->assertSame(1, $topResult->rank_total);
        $this->assertTrue($topResult->published);

        $compResult = ExamResult::where('exam_id', $exam->id)->where('student_id', $comp->id)->current()->first();
        $this->assertSame('compartment', $compResult->result_status);
        $this->assertSame(2, $compResult->rank_total);
        $this->assertCount(2, $compResult->subjects_json);
    }

    public function test_locked_snapshot_recompute_creates_new_version(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'English');
        $type = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);
        $exam = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Final ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
        $dist = $this->distribution($exam, $class, $subject, $type);
        $student = $this->makeStudent($section);
        $this->mark($dist, $student, 50);

        // Publish + lock the first snapshot.
        $this->svc->compute($exam, $class->id, $section->id, publish: true, lock: true);
        $v1 = ExamResult::where('exam_id', $exam->id)->where('student_id', $student->id)->current()->first();
        $this->assertSame(1, $v1->version);
        $this->assertTrue($v1->locked);

        // Correct the marks and recompute -> a new current version.
        ExamMark::where('exam_mark_distribution_id', $dist->id)->where('student_id', $student->id)
            ->update(['marks_obtained' => 90]);
        $this->svc->compute($exam, $class->id, $section->id, publish: true, lock: true, revisedReason: 'Re-eval');

        $current = ExamResult::where('exam_id', $exam->id)->where('student_id', $student->id)->current()->first();
        $this->assertSame(2, $current->version);
        $this->assertEquals(90, (float) $current->total_obtained);
        $this->assertSame('Re-eval', $current->revised_reason);

        // Old version preserved but no longer current.
        $this->assertSame(1, ExamResult::where('exam_id', $exam->id)->where('student_id', $student->id)
            ->where('is_current', false)->count());
    }
}

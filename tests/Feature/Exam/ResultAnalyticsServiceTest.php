<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultAnalyticsService;
use App\Services\ResultComputationService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 4 — class-wise analytics derived from frozen snapshots.
 */
class ResultAnalyticsServiceTest extends TimetableTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([['A', 80, 100], ['B', 60, 79.99], ['C', 33, 59.99], ['F', 0, 32.99]] as [$n, $min, $max]) {
            Grade::firstOrCreate(
                ['school_id' => $this->school->id, 'name' => $n],
                ['min_percentage' => $min, 'max_percentage' => $max]
            );
        }
    }

    public function test_class_analytics_summary_merit_and_subjects(): void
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

        $dM = ExamMarkDistribution::create(['school_id'=>$this->school->id,'exam_id'=>$exam->id,'school_class_id'=>$class->id,'subject_id'=>$maths->id,'exam_type_id'=>$type->id,'max_marks'=>100,'passing_marks'=>33]);
        $dS = ExamMarkDistribution::create(['school_id'=>$this->school->id,'exam_id'=>$exam->id,'school_class_id'=>$class->id,'subject_id'=>$sci->id,'exam_type_id'=>$type->id,'max_marks'=>100,'passing_marks'=>33]);

        $mark = function ($dist, $student, $val) {
            ExamMark::create(['school_id'=>$this->school->id,'exam_mark_distribution_id'=>$dist->id,'student_id'=>$student->id,'marks_obtained'=>$val,'attendance_status'=>'present']);
        };

        $a = $this->makeStudent($section); $mark($dM,$a,90); $mark($dS,$a,80); // 170 -> 85% First, rank 1
        $b = $this->makeStudent($section); $mark($dM,$b,60); $mark($dS,$b,50); // 110 -> 55% Second, rank 2
        $c = $this->makeStudent($section); $mark($dM,$c,20); $mark($dS,$c,40); // 60 -> 30% (Maths fail) compartment

        app(ResultComputationService::class)->compute($exam, $class->id, $section->id, publish: true);

        $data = app(ResultAnalyticsService::class)->classAnalytics($exam, $class->id, $section->id);

        $this->assertSame(3, $data['summary']['total']);
        $this->assertSame(3, $data['summary']['appeared']);
        $this->assertSame(85.0, $data['summary']['highest_pct']);
        // 2 of 3 passed.
        $this->assertEqualsWithDelta(66.7, $data['summary']['pass_pct'], 0.2);

        // Merit list ordered by rank — top student is A.
        $this->assertSame($a->id, $data['merit'][0]['student']['id']);
        $this->assertSame(1, $data['merit'][0]['rank']);

        // Division spread has 1 First + 1 Second.
        $this->assertSame(1, $data['division_spread']['First']);
        $this->assertSame(1, $data['division_spread']['Second']);

        // Subject averages present for both subjects.
        $subjects = collect($data['subject_averages'])->pluck('subject')->all();
        $this->assertContains('Maths', $subjects);
        $this->assertContains('Science', $subjects);

        // Individual snapshot.
        $one = app(ResultAnalyticsService::class)->studentResult($exam, $a->id);
        $this->assertSame(85.0, $one['percentage']);
        $this->assertSame(1, $one['rank_total']);
        $this->assertCount(2, $one['subjects']);
    }
}

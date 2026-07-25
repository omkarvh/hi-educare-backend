<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamResultPublication;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\PublicResultService;
use App\Services\ResultComputationService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 5 — deeper public-portal coverage.
 *
 * Complements PublicResultPortalTest with: the public exam listing (only opt-in
 * publications), scheduled-release still gating a public lookup, the eligibility
 * guard at the public edge, and the weighted-rank summary path. All lookups must
 * keep failing UNIFORMLY (a distinct reason for logs, never leaked to the user).
 */
class PublicResultDeepTest extends TimetableTestCase
{
    private PublicResultService $svc;
    private ExamType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(PublicResultService::class);
        foreach ([['A', 80, 100], ['B', 60, 79.99], ['C', 33, 59.99], ['F', 0, 32.99]] as [$n, $min, $max]) {
            Grade::firstOrCreate(['school_id' => $this->school->id, 'name' => $n], ['min_percentage' => $min, 'max_percentage' => $max]);
        }
        $this->type = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);
    }

    /**
     * Build a snapshotted exam. Returns the exam, its first student, publication.
     *
     * @param array<int,float> $marks  one mark value per student to create
     */
    private function setupExam(array $pubAttrs = [], array $marks = [85]): array
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $exam = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Term ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
        $dist = ExamMarkDistribution::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id,
            'subject_id' => $subject->id, 'exam_type_id' => $this->type->id, 'max_marks' => 100, 'passing_marks' => 33,
        ]);

        $students = [];
        foreach ($marks as $m) {
            $s = $this->makeStudent($section);
            ExamMark::create(['school_id' => $this->school->id, 'exam_mark_distribution_id' => $dist->id, 'student_id' => $s->id, 'marks_obtained' => $m, 'attendance_status' => 'present']);
            $students[] = $s;
        }

        app(ResultComputationService::class)->compute($exam, $class->id, $section->id, publish: true);

        $pub = ExamResultPublication::create(array_merge([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => null, 'section_id' => null,
            'is_published' => true, 'is_public' => true, 'show_public_toppers' => false, 'display_rank' => 'total',
        ], $pubAttrs));

        return ['exam' => $exam, 'student' => $students[0], 'students' => $students, 'pub' => $pub, 'class' => $class, 'section' => $section];
    }

    private function dob(Student $s): string
    {
        return $s->date_of_birth->format('Y-m-d');
    }

    /** publicExams lists only exams with a public + published publication. */
    public function test_public_exams_lists_only_opted_in(): void
    {
        ['exam' => $publicExam] = $this->setupExam(['is_public' => true]);
        ['exam' => $privateExam] = $this->setupExam(['is_public' => false]);

        $ids = $this->svc->publicExams($this->school)->pluck('id')->all();
        $this->assertContains($publicExam->id, $ids);
        $this->assertNotContains($privateExam->id, $ids);
    }

    /** A future scheduled release blocks the public lookup via the gate overlay. */
    public function test_scheduled_future_release_blocks_public_lookup(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam([
            'scheduled_release_at' => now()->addDay(),
        ]);

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, $this->dob($student));
        $this->assertFalse($res['ok']);
        $this->assertSame('gate:not_released', $res['reason']);
    }

    /** A past scheduled release lets the public lookup through. */
    public function test_scheduled_past_release_allows_public_lookup(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam([
            'scheduled_release_at' => now()->subMinute(),
        ]);

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, $this->dob($student));
        $this->assertTrue($res['ok']);
    }

    /** A withdrawn student cannot be looked up publicly (eligibility guard). */
    public function test_withdrawn_student_blocked_at_public_edge(): void
    {
        ['exam' => $exam, 'student' => $student] = $this->setupExam();
        $student->update(['status' => Student::STATUS_LEFT]);

        $res = $this->svc->lookup($this->school, $exam->id, $student->admission_no, $this->dob($student));
        $this->assertFalse($res['ok']);
        $this->assertSame('gate:not_eligible', $res['reason']);
    }

    /** Weighted display_rank surfaces the by-percentage rank + label in the result. */
    public function test_weighted_display_rank_is_used(): void
    {
        ['exam' => $exam, 'students' => $students] = $this->setupExam(
            ['display_rank' => 'weighted'],
            [90, 50], // topper + lower
        );
        $top = $students[0];

        $res = $this->svc->lookup($this->school, $exam->id, $top->admission_no, $this->dob($top));
        $this->assertTrue($res['ok']);
        $this->assertSame(1, $res['result']['rank']);
        $this->assertSame('Rank (by %)', $res['result']['rank_label']);
    }

    /** Public summary aggregate is present even when toppers are hidden. */
    public function test_summary_aggregate_present_without_toppers(): void
    {
        ['exam' => $exam] = $this->setupExam(['show_public_toppers' => false], [90, 70, 40]);

        $data = $this->svc->summary($this->school, $exam->id);
        $this->assertNotNull($data);
        $this->assertSame(3, $data['summary']['total']);
        $this->assertFalse($data['show_toppers']);
        $this->assertEmpty($data['toppers']);
        // Aggregate division spread is still exposed.
        $this->assertArrayHasKey('First', $data['division']);
    }

    /** A non-public exam yields no summary at all. */
    public function test_summary_null_for_non_public_exam(): void
    {
        ['exam' => $exam] = $this->setupExam(['is_public' => false]);
        $this->assertNull($this->svc->summary($this->school, $exam->id));
    }
}

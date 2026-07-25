<?php

namespace Tests\Feature\Exam;

use App\Models\Certificate;
use App\Models\Exam;
use App\Models\ExamResultPublication;
use App\Models\ExamStudentHold;
use App\Models\FeeGroup;
use App\Models\ReportCardSetup;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\ExamGateService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 2 — result restriction overlay (ExamGateService::result + resultForSetup).
 *
 * The overlay can only further RESTRICT a result that a channel has published:
 * holds, explicit withhold, scheduled (future) release, and fee lock.
 */
class ExamResultGateTest extends TimetableTestCase
{
    private ExamGateService $gate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gate = app(ExamGateService::class);
    }

    private function makeExam(): Exam
    {
        return Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Term ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
    }

    private function student(): Student
    {
        $class = $this->makeClass();
        return $this->makeStudent($this->makeSection($class));
    }

    private function publication(Exam $exam, array $attrs): ExamResultPublication
    {
        return ExamResultPublication::create(array_merge([
            'school_id' => $this->school->id, 'exam_id' => $exam->id,
            'school_class_id' => null, 'section_id' => null, 'is_published' => true,
        ], $attrs));
    }

    public function test_no_publication_means_no_extra_restriction(): void
    {
        $this->assertTrue($this->gate->result($this->student(), $this->makeExam())->allowed);
    }

    public function test_explicit_withhold_denies(): void
    {
        $exam = $this->makeExam();
        $this->publication($exam, ['is_published' => false]);
        $r = $this->gate->result($this->student(), $exam);
        $this->assertFalse($r->allowed);
        $this->assertSame('withheld', $r->code);
    }

    public function test_scheduled_future_denies_and_past_allows(): void
    {
        $student = $this->student();

        $future = $this->makeExam();
        $this->publication($future, ['scheduled_release_at' => now()->addDay()]);
        $r = $this->gate->result($student, $future);
        $this->assertFalse($r->allowed);
        $this->assertSame('not_released', $r->code);

        $past = $this->makeExam();
        $this->publication($past, ['scheduled_release_at' => now()->subMinute()]);
        $this->assertTrue($this->gate->result($student, $past)->allowed);
    }

    public function test_result_hold_blocks_then_release_allows(): void
    {
        $exam = $this->makeExam();
        $this->publication($exam, []); // published, no other restriction
        $student = $this->student();

        $hold = ExamStudentHold::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'student_id' => $student->id,
            'scope' => 'result', 'reason' => 'Fees',
        ]);
        $blocked = $this->gate->result($student, $exam);
        $this->assertFalse($blocked->allowed);
        $this->assertSame('on_hold', $blocked->code);

        $hold->update(['released_at' => now()]);
        $this->assertTrue($this->gate->result($student, $exam)->allowed);
    }

    public function test_fee_hard_lock_denies(): void
    {
        $exam = $this->makeExam();
        $this->publication($exam, ['fee_lock_mode' => 'hard', 'max_allowed_due' => 0]);
        $student = $this->student();
        $fg = FeeGroup::create(['school_id' => $this->school->id, 'name' => 'FG ' . uniqid()]);
        StudentFee::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'fee_group_id' => $fg->id,
            'total_amount' => 500, 'paid_amount' => 0, 'due_amount' => 500, 'status' => 'unpaid',
        ]);

        $r = $this->gate->result($student, $exam);
        $this->assertFalse($r->allowed);
        $this->assertSame('fee_due_hard', $r->code);
    }

    public function test_result_for_setup_denied_if_any_exam_restricted(): void
    {
        $student = $this->student();
        $ok = $this->makeExam();
        $blocked = $this->makeExam();
        $this->publication($blocked, ['is_published' => false]);

        $template = Certificate::create([
            'school_id' => $this->school->id, 'name' => 'tpl ' . uniqid(), 'content' => '<p>x</p>', 'type' => 'marksheet',
        ]);
        $setup = ReportCardSetup::create(['school_id' => $this->school->id, 'name' => 'RC ' . uniqid(), 'template_id' => $template->id]);
        $setup->exams()->attach([$ok->id => ['weightage' => 50], $blocked->id => ['weightage' => 50]]);

        $r = $this->gate->resultForSetup($student, $setup);
        $this->assertFalse($r->allowed);
        $this->assertSame('withheld', $r->code);
    }
}

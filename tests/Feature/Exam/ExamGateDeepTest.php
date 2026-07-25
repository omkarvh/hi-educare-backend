<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamResultPublication;
use App\Models\ExamStudentHold;
use App\Models\FeeGroup;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\ExamGateService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Deep edge-case coverage for ExamGateService — the single visibility authority
 * shared by admin print, parent web/API, and the public portal.
 *
 * Complements ExamAdmitCardGateTest / ExamResultGateTest with: the eligibility
 * guard (withdrawn/passed-out), publication specificity resolution (class beats
 * school-wide, section beats class), 'both'-scope holds, the soft fee-lock on
 * the RESULT gate, and the max_allowed_due threshold boundary.
 */
class ExamGateDeepTest extends TimetableTestCase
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
            'name' => 'Exam ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
    }

    /** @return array{0:Student,1:\App\Models\SchoolClass,2:\App\Models\Section} */
    private function studentAndPlace(): array
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        return [$this->makeStudent($section), $class, $section];
    }

    private function giveDue(Student $student, float $due): void
    {
        $fg = FeeGroup::create(['school_id' => $this->school->id, 'name' => 'FG ' . uniqid()]);
        StudentFee::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'fee_group_id' => $fg->id,
            'total_amount' => $due, 'paid_amount' => 0, 'due_amount' => $due, 'status' => 'unpaid',
        ]);
    }

    private function publication(Exam $exam, array $attrs): ExamResultPublication
    {
        return ExamResultPublication::create(array_merge([
            'school_id' => $this->school->id, 'exam_id' => $exam->id,
            'school_class_id' => null, 'section_id' => null, 'is_published' => true,
        ], $attrs));
    }

    // ── eligibility guard ──────────────────────────────────────────────────────

    public function test_withdrawn_student_is_ineligible_for_both_gates(): void
    {
        [$student] = $this->studentAndPlace();
        $student->update(['status' => Student::STATUS_LEFT]);
        $exam = $this->makeExam();

        $ac = $this->gate->admitCard($student, $exam);
        $this->assertFalse($ac->allowed);
        $this->assertSame('not_eligible', $ac->code);

        $res = $this->gate->result($student, $exam);
        $this->assertFalse($res->allowed);
        $this->assertSame('not_eligible', $res->code);
    }

    public function test_passed_out_student_is_ineligible(): void
    {
        [$student] = $this->studentAndPlace();
        $student->update(['status' => Student::STATUS_PASSED_OUT]);
        $exam = $this->makeExam();

        $this->assertSame('not_eligible', $this->gate->admitCard($student, $exam)->code);
    }

    // ── publication specificity resolution ─────────────────────────────────────

    public function test_class_publication_overrides_schoolwide_withhold(): void
    {
        [$student, $class] = $this->studentAndPlace();
        $exam = $this->makeExam();

        // School-wide says "withheld", but the student's class says "published".
        $this->publication($exam, ['is_published' => false]); // school-wide
        $this->publication($exam, ['school_class_id' => $class->id, 'is_published' => true]);

        $r = $this->gate->result($student, $exam);
        $this->assertTrue($r->allowed, 'The more-specific class publication must win');
    }

    public function test_section_publication_overrides_class(): void
    {
        [$student, $class, $section] = $this->studentAndPlace();
        $exam = $this->makeExam();

        // Class says published, but the student's section says withheld → withheld wins.
        $this->publication($exam, ['school_class_id' => $class->id, 'is_published' => true]);
        $this->publication($exam, ['school_class_id' => $class->id, 'section_id' => $section->id, 'is_published' => false]);

        $r = $this->gate->result($student, $exam);
        $this->assertFalse($r->allowed, 'The section-level publication is most specific and wins');
        $this->assertSame('withheld', $r->code);
    }

    // ── 'both'-scope hold ──────────────────────────────────────────────────────

    public function test_both_scope_hold_blocks_admit_card_and_result(): void
    {
        [$student] = $this->studentAndPlace();
        $exam = $this->makeExam();
        $exam->admitCardSetting()->create(['exam_id' => $exam->id, 'is_released' => true]);
        $this->publication($exam, []);

        ExamStudentHold::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'student_id' => $student->id,
            'scope' => 'both', 'reason' => 'Disciplinary',
        ]);

        $this->assertSame('on_hold', $this->gate->admitCard($student, $exam->fresh('admitCardSetting'))->code);
        $this->assertSame('on_hold', $this->gate->result($student, $exam)->code);
    }

    // ── soft fee lock on the RESULT gate ───────────────────────────────────────

    public function test_result_soft_fee_lock_denies_without_override_allows_with(): void
    {
        [$student] = $this->studentAndPlace();
        $this->giveDue($student, 500);
        $exam = $this->makeExam();
        $this->publication($exam, ['fee_lock_mode' => 'soft', 'max_allowed_due' => 0]);

        $this->assertFalse($this->gate->result($student, $exam, false)->allowed);
        $this->assertSame('fee_due_soft', $this->gate->result($student, $exam, false)->code);

        $allowed = $this->gate->result($student, $exam, true);
        $this->assertTrue($allowed->allowed);
        $this->assertSame('fee_due_override', $allowed->code);
    }

    // ── max_allowed_due threshold boundary ─────────────────────────────────────

    public function test_due_at_or_below_threshold_is_allowed(): void
    {
        [$student] = $this->studentAndPlace();
        $this->giveDue($student, 100);
        $exam = $this->makeExam();

        // Threshold 100, due 100 → at threshold → allowed even under a HARD lock.
        $atThreshold = $this->makeExam();
        $atThreshold->admitCardSetting()->create([
            'exam_id' => $atThreshold->id, 'is_released' => true,
            'fee_lock_mode' => 'hard', 'max_allowed_due' => 100,
        ]);
        $this->assertTrue($this->gate->admitCard($student, $atThreshold->fresh('admitCardSetting'))->allowed,
            'Due exactly at the allowed threshold must pass');

        // Threshold 99, due 100 → above threshold → hard block.
        $aboveThreshold = $this->makeExam();
        $aboveThreshold->admitCardSetting()->create([
            'exam_id' => $aboveThreshold->id, 'is_released' => true,
            'fee_lock_mode' => 'hard', 'max_allowed_due' => 99,
        ]);
        $this->assertSame('fee_due_hard',
            $this->gate->admitCard($student, $aboveThreshold->fresh('admitCardSetting'))->code);
    }

    /** off mode ignores dues entirely. */
    public function test_fee_lock_off_ignores_dues(): void
    {
        [$student] = $this->studentAndPlace();
        $this->giveDue($student, 99999);
        $exam = $this->makeExam();
        $exam->admitCardSetting()->create(['exam_id' => $exam->id, 'is_released' => true, 'fee_lock_mode' => 'off']);

        $this->assertTrue($this->gate->admitCard($student, $exam->fresh('admitCardSetting'))->allowed);
    }
}

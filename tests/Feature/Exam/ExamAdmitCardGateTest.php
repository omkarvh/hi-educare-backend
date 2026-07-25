<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamStudentHold;
use App\Models\FeeGroup;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\ExamGateService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 1 — Admit Card release & lock gate.
 *
 * Verifies ExamGateService::admitCard() across the lifecycle states:
 * legacy default, release toggle, availability window, fee-defaulter lock
 * (off/soft/hard + override), and per-student holds.
 */
class ExamAdmitCardGateTest extends TimetableTestCase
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
            'school_id'           => $this->school->id,
            'academic_session_id' => $this->sessionId,
            'name'                => 'Unit Test ' . uniqid(),
            'start_date'          => now()->addDays(10)->toDateString(),
            'end_date'            => now()->addDays(15)->toDateString(),
        ]);
    }

    private function studentInNewClass(): Student
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        return $this->makeStudent($section);
    }

    public function test_no_settings_row_means_released_by_default(): void
    {
        $exam = $this->makeExam();
        $student = $this->studentInNewClass();

        $this->assertTrue($this->gate->admitCard($student, $exam)->allowed);
    }

    public function test_not_released_is_denied(): void
    {
        $exam = $this->makeExam();
        $exam->admitCardSetting()->create(['exam_id' => $exam->id, 'is_released' => false]);
        $student = $this->studentInNewClass();

        $result = $this->gate->admitCard($student, $exam->fresh('admitCardSetting'));
        $this->assertFalse($result->allowed);
        $this->assertSame('not_released', $result->code);
    }

    public function test_release_window_not_yet_open(): void
    {
        $exam = $this->makeExam();
        $exam->admitCardSetting()->create([
            'exam_id'      => $exam->id,
            'is_released'  => true,
            'release_from' => now()->addDay(),
        ]);
        $student = $this->studentInNewClass();

        $result = $this->gate->admitCard($student, $exam->fresh('admitCardSetting'));
        $this->assertFalse($result->allowed);
        $this->assertSame('not_yet', $result->code);
    }

    public function test_release_window_expired(): void
    {
        $exam = $this->makeExam();
        $exam->admitCardSetting()->create([
            'exam_id'         => $exam->id,
            'is_released'     => true,
            'available_until' => now()->subDay(),
        ]);
        $student = $this->studentInNewClass();

        $result = $this->gate->admitCard($student, $exam->fresh('admitCardSetting'));
        $this->assertFalse($result->allowed);
        $this->assertSame('expired', $result->code);
    }

    public function test_active_hold_blocks_then_release_allows(): void
    {
        $exam = $this->makeExam();
        $exam->admitCardSetting()->create(['exam_id' => $exam->id, 'is_released' => true]);
        $student = $this->studentInNewClass();

        $hold = ExamStudentHold::create([
            'school_id'  => $this->school->id,
            'exam_id'    => $exam->id,
            'student_id' => $student->id,
            'scope'      => 'admit_card',
            'reason'     => 'Disciplinary',
        ]);

        $blocked = $this->gate->admitCard($student, $exam->fresh('admitCardSetting'));
        $this->assertFalse($blocked->allowed);
        $this->assertSame('on_hold', $blocked->code);

        $hold->update(['released_at' => now()]);

        $this->assertTrue($this->gate->admitCard($student, $exam->fresh('admitCardSetting'))->allowed);
    }

    public function test_fee_hard_lock_blocks_and_soft_allows_with_override(): void
    {
        $student = $this->studentInNewClass();
        $feeGroup = FeeGroup::create(['school_id' => $this->school->id, 'name' => 'TG ' . uniqid()]);
        StudentFee::create([
            'school_id'    => $this->school->id,
            'student_id'   => $student->id,
            'fee_group_id' => $feeGroup->id,
            'total_amount' => 1000,
            'paid_amount'  => 200,
            'due_amount'   => 800,
            'status'       => 'partial',
        ]);

        // Hard lock — blocked, no override possible.
        $hardExam = $this->makeExam();
        $hardExam->admitCardSetting()->create([
            'exam_id' => $hardExam->id, 'is_released' => true,
            'fee_lock_mode' => 'hard', 'max_allowed_due' => 0,
        ]);
        $hard = $this->gate->admitCard($student, $hardExam->fresh('admitCardSetting'), true);
        $this->assertFalse($hard->allowed, 'Hard lock must block even with override');
        $this->assertSame('fee_due_hard', $hard->code);

        // Soft lock — blocked without override, allowed with override.
        $softExam = $this->makeExam();
        $softExam->admitCardSetting()->create([
            'exam_id' => $softExam->id, 'is_released' => true,
            'fee_lock_mode' => 'soft', 'max_allowed_due' => 0,
        ]);
        $this->assertFalse($this->gate->admitCard($student, $softExam->fresh('admitCardSetting'), false)->allowed);
        $this->assertTrue($this->gate->admitCard($student, $softExam->fresh('admitCardSetting'), true)->allowed);
    }
}

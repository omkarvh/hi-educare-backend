<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamResultPublication;
use App\Models\ExamStudentHold;
use App\Models\ReportCardSetup;
use App\Models\Student;
use App\Support\GateResult;
use Illuminate\Support\Carbon;

/**
 * Single source of truth for "may this student see this exam document?".
 *
 * The same rules are reused by the admin bulk-print screen, the parent web
 * portal, the parent API, and (later) the public result portal — so visibility
 * can never drift between channels.
 *
 * Backward-compatibility: an exam with NO admit-card settings row is treated as
 * "released, no lock", preserving existing behaviour until a school opts in.
 */
class ExamGateService
{
    /**
     * May the student download/view the ADMIT CARD for this exam?
     *
     * @param bool $allowOverride  caller holds exam.admit_card.override — lets
     *                             office staff bypass a *soft* fee lock (never a
     *                             hard lock, and never an explicit student hold).
     */
    public function admitCard(Student $student, Exam $exam, bool $allowOverride = false): GateResult
    {
        if ($ineligible = $this->eligibilityGuard($student)) {
            return $ineligible;
        }

        if ($hold = $this->activeHold($exam, $student, 'admit_card')) {
            return GateResult::deny('on_hold', $hold->reason
                ? "On hold: {$hold->reason}. Please contact the school office."
                : 'Your admit card is on hold. Please contact the school office.');
        }

        $setting = $exam->admitCardSetting;

        // No settings row → legacy behaviour: released, no lock.
        if (!$setting) {
            return GateResult::allow();
        }

        if (!$setting->is_released) {
            return GateResult::deny('not_released',
                'Admit cards have not been released yet. Please check back later.');
        }

        $now = Carbon::now();
        if ($setting->release_from && $now->lt($setting->release_from)) {
            return GateResult::deny('not_yet',
                'Admit cards will be available from ' . $setting->release_from->format('d M Y, h:i A') . '.');
        }
        if ($setting->available_until && $now->gt($setting->available_until)) {
            return GateResult::deny('expired',
                'The admit card download window closed on ' . $setting->available_until->format('d M Y, h:i A') . '.');
        }

        return $this->feeLockGate(
            $student,
            $setting->fee_lock_mode,
            (float) ($setting->max_allowed_due ?? 0),
            $allowOverride,
        );
    }

    /**
     * Restriction overlay for viewing an exam RESULT.
     *
     * This layers ON TOP of the channel's own release flag
     * (ReportCardSetup.is_published / StudentUploadedMarksheet.is_published):
     * callers show a result only when the channel says "ready" AND this gate
     * allows. The gate can only further RESTRICT — via a per-student hold, an
     * explicit withhold, a scheduled (future) release, or a fee lock. When no
     * publication row is configured for the exam, there is no extra restriction.
     */
    public function result(Student $student, Exam $exam, bool $allowOverride = false): GateResult
    {
        if ($ineligible = $this->eligibilityGuard($student)) {
            return $ineligible;
        }

        if ($hold = $this->activeHold($exam, $student, 'result')) {
            return GateResult::deny('on_hold', $hold->reason
                ? "Result withheld: {$hold->reason}. Please contact the school office."
                : 'Your result is withheld. Please contact the school office.');
        }

        $publication = $this->resolvePublication($student, $exam);

        // No restriction layer configured → defer entirely to the channel flag.
        if (!$publication) {
            return GateResult::allow();
        }

        if (!$publication->is_published) {
            return GateResult::deny('withheld', 'Results are currently withheld. Please contact the school office.');
        }

        if ($publication->scheduled_release_at && Carbon::now()->lt($publication->scheduled_release_at)) {
            return GateResult::deny('not_released',
                'Results will be released on ' . $publication->scheduled_release_at->format('d M Y, h:i A') . '.');
        }

        return $this->feeLockGate(
            $student,
            $publication->fee_lock_mode,
            (float) ($publication->max_allowed_due ?? 0),
            $allowOverride,
        );
    }

    /**
     * Result restriction overlay for a (possibly multi-exam) report card setup:
     * denied if ANY component exam is restricted for the student.
     */
    public function resultForSetup(Student $student, ReportCardSetup $setup, bool $allowOverride = false): GateResult
    {
        $setup->loadMissing('exams');
        foreach ($setup->exams as $exam) {
            $r = $this->result($student, $exam, $allowOverride);
            if ($r->denied()) {
                return $r;
            }
        }
        return GateResult::allow();
    }

    /**
     * Resolve the most specific result publication for the student's enrolment:
     * exam+class+section → exam+class → exam (school-wide).
     */
    public function resolvePublication(Student $student, Exam $exam): ?ExamResultPublication
    {
        $classId   = $student->currentClassId();
        $sectionId = $student->currentSectionId();

        return ExamResultPublication::where('exam_id', $exam->id)
            ->where(function ($q) use ($classId, $sectionId) {
                $q->where(function ($s) use ($classId, $sectionId) {
                    $s->where('school_class_id', $classId)->where('section_id', $sectionId);
                })->orWhere(function ($s) use ($classId) {
                    $s->where('school_class_id', $classId)->whereNull('section_id');
                })->orWhere(function ($s) {
                    $s->whereNull('school_class_id')->whereNull('section_id');
                });
            })
            // Most specific first: section match, then class match, then school-wide.
            ->orderByRaw('(school_class_id IS NOT NULL) DESC')
            ->orderByRaw('(section_id IS NOT NULL) DESC')
            ->first();
    }

    // ── internals ────────────────────────────────────────────────────────────

    private function eligibilityGuard(Student $student): ?GateResult
    {
        // Withdrawn / passed-out students are not eligible for live documents.
        if (in_array($student->status, [Student::STATUS_LEFT, Student::STATUS_PASSED_OUT], true)) {
            return GateResult::deny('not_eligible',
                'This student is not enrolled in the current session.');
        }
        return null;
    }

    private function activeHold(Exam $exam, Student $student, string $scope): ?ExamStudentHold
    {
        return ExamStudentHold::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->active()
            ->forScope($scope)
            ->first();
    }

    private function feeLockGate(Student $student, string $mode, float $threshold, bool $allowOverride): GateResult
    {
        if ($mode === 'off') {
            return GateResult::allow();
        }

        $due = (float) $student->studentFees()->sum('due_amount');
        if ($due <= $threshold) {
            return GateResult::allow();
        }

        $symbol = config('school.currency_symbol', '₹');
        $amount = $symbol . number_format($due, 2);

        if ($mode === 'hard') {
            return GateResult::deny('fee_due_hard',
                "Outstanding dues of {$amount} must be cleared before this document can be issued.");
        }

        // soft
        if ($allowOverride) {
            return GateResult::allow('fee_due_override',
                "Issued despite outstanding dues of {$amount}.");
        }

        return GateResult::deny('fee_due_soft',
            "Outstanding dues of {$amount}. Please clear them or contact the school office.");
    }
}

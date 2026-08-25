<?php

namespace App\Services\Student;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Scopes\SchoolScope;
use App\Services\Academic\AcademicYearService;
use Illuminate\Support\Facades\DB;

/**
 * StudentLifecycleService — the single owner of every student state transition.
 *
 * The core problem it fixes: `students.status` (the person) and
 * `student_session.status` (the per-year enrollment) were maintained by different
 * code and drifted apart. Every transition here updates BOTH in one transaction,
 * guards illegal moves, and (because both models are Auditable) leaves a trail.
 *
 * Transitions: leave, suspend, reactivate, graduate, transfer.
 * (Admission and bulk promotion stay where they are; Slice 2 routes the existing
 * leave/graduate flows through this service. See docs/student-lifecycle-hardening-plan.md.)
 */
class StudentLifecycleService
{
    public function __construct(private AcademicYearService $years) {}

    /**
     * Withdraw a student permanently. Person → left; current enrollment → left.
     */
    public function leave(Student $student, ?string $reason = null): void
    {
        $this->assertNotTerminal($student);

        DB::transaction(function () use ($student, $reason) {
            $this->currentActiveEnrollment($student)?->update(['status' => StudentSession::STATUS_LEFT]);
            $student->update(['status' => Student::STATUS_LEFT, 'reason_for_leaving' => $reason]);
        });
    }

    /**
     * Temporarily suspend a student (expected to return). Person → inactive;
     * the enrollment is intentionally KEPT so they can be reactivated in place.
     */
    public function suspend(Student $student, ?string $reason = null): void
    {
        $this->assertNotTerminal($student);

        $student->update(['status' => Student::STATUS_INACTIVE, 'reason_for_leaving' => $reason]);
    }

    /**
     * Bring a student back. Person → active; if they had left, restore their
     * current-session enrollment to active.
     */
    public function reactivate(Student $student): void
    {
        if ($student->status === Student::STATUS_PASSED_OUT) {
            throw new StudentLifecycleException('A passed-out student cannot be reactivated.');
        }
        if ($student->status === Student::STATUS_ACTIVE) {
            return; // already active — no-op
        }

        DB::transaction(function () use ($student) {
            $current = $this->years->currentOrNull($student->school_id);
            if ($current) {
                StudentSession::where('student_id', $student->id)
                    ->where('academic_session_id', $current->id)
                    ->where('status', StudentSession::STATUS_LEFT)
                    ->update(['status' => StudentSession::STATUS_ACTIVE]);
            }
            $student->update(['status' => Student::STATUS_ACTIVE]);
        });
    }

    /**
     * Graduate a student (final year complete). Enrollment → graduated; person → passed_out.
     *
     * @param StudentSession|null $enrollment Specific enrollment to graduate (used by the
     *        rollover engine); defaults to the current-session active enrollment.
     */
    public function graduate(Student $student, ?StudentSession $enrollment = null): void
    {
        if (in_array($student->status, [Student::STATUS_LEFT, Student::STATUS_PASSED_OUT], true)) {
            throw new StudentLifecycleException('Only an active student can graduate.');
        }

        $enrollment ??= $this->currentActiveEnrollment($student);
        if (! $enrollment) {
            throw new StudentLifecycleException('No active enrollment to graduate from.');
        }

        DB::transaction(function () use ($student, $enrollment) {
            $enrollment->update(['status' => StudentSession::STATUS_GRADUATED]);
            $student->update(['status' => Student::STATUS_PASSED_OUT]);
        });

        // Alumni hook (deferred): an AlumniConversionService::graduate($student) call
        // slots in here when the Alumni module is built.
    }

    /**
     * Move an active student to a different class/section within the SAME (current)
     * session — the sanctioned mid-year transfer. Edits the existing enrollment
     * (the unique (student, session) constraint forbids a second row).
     */
    public function transfer(Student $student, int $toClassId, int $toSectionId): void
    {
        if ($student->status !== Student::STATUS_ACTIVE) {
            throw new StudentLifecycleException('Only an active student can be transferred.');
        }

        $enrollment = $this->currentActiveEnrollment($student);
        if (! $enrollment) {
            throw new StudentLifecycleException('No active enrollment to transfer.');
        }

        $this->assertClassSection($student->school_id, $toClassId, $toSectionId);

        $enrollment->update(['school_class_id' => $toClassId, 'section_id' => $toSectionId]);
    }

    /**
     * Record a student's exit — the single entry point for "this child has left".
     *
     * Wraps leave()/graduate() and adds the paperwork the register needs (why,
     * when, from which class, under which TC number). The TC itself is printed
     * by the certificate engine exactly as before; this only records that it was.
     *
     * ORDER MATTERS: the class/session snapshot is taken from the live enrollment
     * BEFORE leave() closes it. Reversing these two steps produces a register
     * full of blank classes, and the enrollment is already gone by the time you
     * notice. @see docs/student-exit-tc-plan.md §7
     */
    public function recordExit(Student $student, StudentExitData $data): void
    {
        $this->assertNotTerminal($student);

        if ($data->leavingDate->isAfter(now()->endOfDay())) {
            throw new StudentLifecycleException('The leaving date cannot be in the future.');
        }

        if ($student->admission_date && $data->leavingDate->lt($student->admission_date)) {
            throw new StudentLifecycleException('The leaving date cannot be before the admission date.');
        }

        // Snapshot FIRST — see the note above.
        $enrollment = $this->currentActiveEnrollment($student);
        $exitClassId = $enrollment?->school_class_id;
        $exitSessionId = $enrollment?->academic_session_id
            ?? $this->years->currentOrNull($student->school_id)?->id;

        DB::transaction(function () use ($student, $data, $exitClassId, $exitSessionId) {
            // Delegate the status transition so both status fields stay in sync.
            if ($data->isGraduation()) {
                $this->graduate($student);
                if ($data->reason !== null) {
                    $student->reason_for_leaving = $data->reason;
                }
            } else {
                $this->leave($student, $data->reason);
            }

            $student->forceFill([
                'exit_type'       => $data->exitType,
                'leaving_date'    => $data->leavingDate->toDateString(),
                'exit_class_id'   => $exitClassId,
                'exit_session_id' => $exitSessionId,
                'exited_by'       => auth()->id(),
                'tc_number'       => $data->tcNumber,
                'tc_issued_on'    => $data->tcIssuedOn?->toDateString(),
                'tc_document_id'  => $data->tcDocumentId,
            ])->save();
        });
    }

    /**
     * Undo an exit recorded in error. The student comes back on roll and the
     * exit columns are cleared — except `tc_number`, which is deliberately kept.
     *
     * A TC that was physically printed and handed to a parent exists in the
     * world whether or not we later changed our mind. Freeing the number for
     * reuse would let two children hold the same TC number, which is precisely
     * what an auditor looks for.
     */
    public function cancelExit(Student $student, ?string $reason = null): void
    {
        if (! $student->hasExited()) {
            throw new StudentLifecycleException('This student has not been marked as exited.');
        }

        DB::transaction(function () use ($student, $reason) {
            if ($student->status === Student::STATUS_PASSED_OUT) {
                // reactivate() refuses graduates by design, so undo the graduation
                // on the enrollment first, then bring the person back.
                $current = $this->years->currentOrNull($student->school_id);
                if ($current) {
                    StudentSession::where('student_id', $student->id)
                        ->where('academic_session_id', $current->id)
                        ->where('status', StudentSession::STATUS_GRADUATED)
                        ->update(['status' => StudentSession::STATUS_ACTIVE]);
                }
                $student->update(['status' => Student::STATUS_ACTIVE]);
            } else {
                $this->reactivate($student);
            }

            $student->forceFill([
                'exit_type'          => null,
                'leaving_date'       => null,
                'exit_class_id'      => null,
                'exit_session_id'    => null,
                'exited_by'          => null,
                'tc_issued_on'       => null,
                'tc_document_id'     => null,
                'reason_for_leaving' => $reason,   // why the exit was cancelled
                // tc_number intentionally retained — see the docblock.
            ])->save();
        });
    }

    /**
     * Invariant check (for tests + a future student:doctor): the person's status
     * must be consistent with their latest enrollment.
     */
    public function isConsistent(Student $student): bool
    {
        $latest = $student->sessions()->orderByDesc('id')->first();
        if (! $latest) {
            return true; // no enrollment → any non-enrolled person state is acceptable
        }

        return match ($latest->status) {
            StudentSession::STATUS_GRADUATED => $student->status === Student::STATUS_PASSED_OUT,
            StudentSession::STATUS_LEFT      => $student->status !== Student::STATUS_ACTIVE,
            default                          => $student->status !== Student::STATUS_PASSED_OUT,
        };
    }

    // ----------------------------------------------------------------- internals

    private function currentActiveEnrollment(Student $student): ?StudentSession
    {
        $current = $this->years->currentOrNull($student->school_id);
        if (! $current) {
            return null;
        }

        return StudentSession::where('student_id', $student->id)
            ->where('academic_session_id', $current->id)
            ->where('status', StudentSession::STATUS_ACTIVE)
            ->first();
    }

    private function assertNotTerminal(Student $student): void
    {
        if (in_array($student->status, [Student::STATUS_LEFT, Student::STATUS_PASSED_OUT], true)) {
            throw new StudentLifecycleException("Student is already '{$student->status}'.");
        }
    }

    private function assertClassSection(int $schoolId, int $classId, int $sectionId): void
    {
        $classOk = SchoolClass::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->whereKey($classId)->exists();

        $sectionOk = Section::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->whereKey($sectionId)
            ->where('school_class_id', $classId)->exists();

        if (! $classOk || ! $sectionOk) {
            throw new StudentLifecycleException("Target class/section ({$classId}/{$sectionId}) is invalid for this school.");
        }
    }
}

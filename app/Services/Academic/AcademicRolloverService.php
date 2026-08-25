<?php

namespace App\Services\Academic;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Scopes\SchoolScope;
use App\Services\Student\StudentLifecycleService;
use Illuminate\Support\Facades\DB;

/**
 * AcademicRolloverService — the year-end rollover engine.
 *
 * Fixes the original "killer" loophole (L2) at its source: instead of flipping
 * the current-session pointer and leaving the new year empty (which detonated
 * the app), this *provisions* the new year — promoting each class into the next
 * and graduating the terminal class — and only then (optionally) activates it.
 *
 * Because school_classes has no progression/ordering field, the class→next-class
 * mapping is supplied explicitly by the caller as $rules (mirrors the existing
 * per-class PromoteStudentController, but orchestrated for the whole school with
 * a dry-run preview and a single transaction).
 *
 * $rules: a list of per-(class, section) instructions in the SOURCE session:
 *   ['from_class_id'=>int, 'from_section_id'=>int, 'action'=>'promote'|'graduate',
 *    'to_class_id'=>int, 'to_section_id'=>int]   // to_* required only for 'promote'
 *
 * Eligibility = students with an *active* enrollment in the source class/section.
 * Idempotent: a second run finds nothing eligible (rows are now promoted/graduated).
 *
 * Slice 1 scope: promote + graduate + optional activate-target. Dues carry-forward,
 * structure cloning and source-archival are deliberately left for later slices.
 */
class AcademicRolloverService
{
    public function __construct(
        private AcademicYearService $years,
        private ?StudentLifecycleService $lifecycle = null,
    ) {
        // Optional so the existing `new AcademicRolloverService(new AcademicYearService())`
        // call sites keep working; the container injects the real one in the app.
        $this->lifecycle ??= new StudentLifecycleService($this->years);
    }

    /** Compute what a rollover WOULD do, writing nothing. */
    public function preview(int $schoolId, int $sourceSessionId, int $targetSessionId, array $rules): array
    {
        $this->assertSessions($schoolId, $sourceSessionId, $targetSessionId);

        return $this->plan($schoolId, $sourceSessionId, $targetSessionId, $rules, commit: false);
    }

    /**
     * Execute the rollover in a single transaction.
     *
     * @param array $options ['activate_target' => bool]  // make the new year current after provisioning
     */
    public function commit(int $schoolId, int $sourceSessionId, int $targetSessionId, array $rules, array $options = []): array
    {
        $this->assertSessions($schoolId, $sourceSessionId, $targetSessionId);

        $result = DB::transaction(
            fn () => $this->plan($schoolId, $sourceSessionId, $targetSessionId, $rules, commit: true)
        );

        // Activate the new year only after it has been fully provisioned — this is
        // the safe ordering that fixes L2 (provision, THEN switch).
        if (! empty($options['activate_target'])) {
            $target = AcademicSession::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)->findOrFail($targetSessionId);
            $this->years->setCurrent($target);
        }

        return $result;
    }

    // ----------------------------------------------------------------- internals

    private function plan(int $schoolId, int $sourceSessionId, int $targetSessionId, array $rules, bool $commit): array
    {
        $lines = [];
        $totals = ['promote' => 0, 'graduate' => 0];

        foreach ($rules as $rule) {
            $action = $rule['action'] ?? null;
            $fromClass = (int) ($rule['from_class_id'] ?? 0);
            $fromSection = (int) ($rule['from_section_id'] ?? 0);

            if (! in_array($action, ['promote', 'graduate'], true)) {
                throw new RolloverException("Invalid rollover action: " . var_export($action, true));
            }

            // Eligible = active enrollments in the source class/section. The source
            // session is already validated as the school's, so these are its students.
            //
            // The person must ALSO be active. Transitions now keep both fields in
            // sync, but rows written by the pre-service disable flow can still have
            // a `left` person sitting on an `active` enrollment — promoting or
            // graduating one of those would drag a departed student into the new
            // year. The global scope is dropped because the rollover legitimately
            // runs unauthenticated (console/queue), where it would filter nothing,
            // and this filter must never depend on that.
            $eligible = StudentSession::where('academic_session_id', $sourceSessionId)
                ->where('school_class_id', $fromClass)
                ->where('section_id', $fromSection)
                ->where('status', 'active')
                ->whereHas('student', fn ($q) => $q
                    ->withoutGlobalScope(SchoolScope::class)
                    ->where('students.status', Student::STATUS_ACTIVE))
                ->with(['student' => fn ($q) => $q->withoutGlobalScope(SchoolScope::class)])
                ->get();

            $count = $eligible->count();
            $line = [
                'from_class_id' => $fromClass,
                'from_section_id' => $fromSection,
                'action' => $action,
                'count' => $count,
            ];

            if ($action === 'promote') {
                $toClass = (int) ($rule['to_class_id'] ?? 0);
                $toSection = (int) ($rule['to_section_id'] ?? 0);
                $this->assertClassSection($schoolId, $toClass, $toSection);
                $line['to_class_id'] = $toClass;
                $line['to_section_id'] = $toSection;

                if ($commit) {
                    foreach ($eligible as $ss) {
                        $ss->update(['status' => 'promoted']);
                        StudentSession::updateOrCreate(
                            ['student_id' => $ss->student_id, 'academic_session_id' => $targetSessionId],
                            ['school_class_id' => $toClass, 'section_id' => $toSection, 'status' => 'active']
                        );
                    }
                }
                $totals['promote'] += $count;
            } else { // graduate
                if ($commit) {
                    foreach ($eligible as $ss) {
                        // Graduation is a LIFECYCLE transition, not an enrollment edit.
                        // Updating the enrollment alone (as this did) left the person
                        // `active`, so a passed-out batch kept counting toward the
                        // plan's max_students and kept showing up as current students.
                        // The service moves both fields and leaves the alumni hook
                        // in one place. @see docs/student-exit-tc-plan.md §7
                        $this->lifecycle->graduate($ss->student, $ss);
                    }
                }
                $totals['graduate'] += $count;
            }

            $lines[] = $line;
        }

        return ['lines' => $lines, 'totals' => $totals];
    }

    /** Validate the source/target sessions belong to the school and differ. */
    private function assertSessions(int $schoolId, int $sourceSessionId, int $targetSessionId): void
    {
        if ($sourceSessionId === $targetSessionId) {
            throw new RolloverException('Source and target sessions must be different.');
        }

        $owned = AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->whereIn('id', [$sourceSessionId, $targetSessionId])
            ->count();

        if ($owned !== 2) {
            throw new RolloverException('Both sessions must exist and belong to this school.');
        }
    }

    /** Validate a target class/section belongs to the school and the section is in the class. */
    private function assertClassSection(int $schoolId, int $classId, int $sectionId): void
    {
        $classOk = SchoolClass::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->whereKey($classId)->exists();

        $sectionOk = Section::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->whereKey($sectionId)
            ->where('school_class_id', $classId)->exists();

        if (! $classOk || ! $sectionOk) {
            throw new RolloverException("Target class/section ({$classId}/{$sectionId}) is invalid for this school.");
        }
    }
}

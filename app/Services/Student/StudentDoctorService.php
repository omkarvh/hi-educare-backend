<?php

declare(strict_types=1);

namespace App\Services\Student;

use App\Models\Student;
use App\Models\StudentSession;
use Illuminate\Support\Facades\DB;

/**
 * Audits — and optionally repairs — the student lifecycle invariant:
 * a person's `students.status` must agree with their enrollments.
 *
 * The two fields were maintained by different code for a long time and drifted
 * apart. Every transition now goes through StudentLifecycleService, so new drift
 * cannot be created — but rows written before that are still sitting in every
 * production database, invisible, because nothing ever looks at both fields at
 * once. This is the thing that looks.
 *
 * Mirrors AcademicDoctor: report by default, repair only when asked.
 *
 * @see docs/student-exit-tc-plan.md §4
 */
class StudentDoctorService
{
    /**
     * The drift classes, in the order they are repaired. Order matters: legacy
     * status values are normalised FIRST, so the later checks compare against
     * the canonical vocabulary rather than `disabled`/`graduated`.
     */
    public const CHECKS = [
        'legacy_status'      => 'Legacy status value (disabled / graduated)',
        'open_enrollment'    => 'Person has left but their enrollment is still open',
        'unclosed_graduate'  => 'Enrollment graduated but the person is still active',
        'unrecorded_exit'    => 'Left with no exit recorded (reported only)',
    ];

    /** Legacy person statuses → the canonical value that replaced them. */
    private const LEGACY_MAP = [
        'disabled'  => Student::STATUS_INACTIVE,
        'graduated' => Student::STATUS_PASSED_OUT,
    ];

    /**
     * @return array{legacy_status:int, open_enrollment:int, unclosed_graduate:int, unrecorded_exit:int}
     */
    public function diagnose(int $schoolId): array
    {
        return [
            'legacy_status'     => $this->legacyStatusQuery($schoolId)->count(),
            'open_enrollment'   => $this->openEnrollmentQuery($schoolId)->count(),
            'unclosed_graduate' => $this->unclosedGraduateQuery($schoolId)->count(),
            'unrecorded_exit'   => $this->unrecordedExitQuery($schoolId)->count(),
        ];
    }

    /**
     * Repair everything repairable for one school.
     *
     * `unrecorded_exit` is deliberately NOT repaired — see the method below.
     *
     * @return array<string, int> rows changed per check
     */
    public function repair(int $schoolId): array
    {
        return DB::transaction(function () use ($schoolId) {
            return [
                'legacy_status'     => $this->repairLegacyStatus($schoolId),
                'open_enrollment'   => $this->repairOpenEnrollments($schoolId),
                'unclosed_graduate' => $this->repairUnclosedGraduates($schoolId),
                'unrecorded_exit'   => 0,
            ];
        });
    }

    // ------------------------------------------------------------------ queries

    /** Persons still carrying a pre-taxonomy status word. */
    private function legacyStatusQuery(int $schoolId)
    {
        return DB::table('students')
            ->where('school_id', $schoolId)
            ->whereIn('status', array_keys(self::LEGACY_MAP));
    }

    /**
     * The classic drift: the old disable flow set `students.status = 'left'` and
     * never touched the enrollment, so the student stayed in their class, on the
     * roster, and counted against the plan limit while appearing to have gone.
     */
    private function openEnrollmentQuery(int $schoolId)
    {
        return DB::table('students')
            ->where('school_id', $schoolId)
            ->whereIn('status', [Student::STATUS_LEFT, Student::STATUS_PASSED_OUT])
            ->whereExists(fn ($q) => $q
                ->select(DB::raw(1))
                ->from('student_session')
                ->whereColumn('student_session.student_id', 'students.id')
                ->where('student_session.status', StudentSession::STATUS_ACTIVE));
    }

    /**
     * The mirror image: the rollover graduated the enrollment but left the person
     * `active`, so a passed-out batch kept occupying seats.
     *
     * Requires that they have NO active enrollment anywhere — a student with a
     * graduated year AND a live one is re-admitted, not drifted.
     */
    private function unclosedGraduateQuery(int $schoolId)
    {
        return DB::table('students')
            ->where('school_id', $schoolId)
            ->where('status', Student::STATUS_ACTIVE)
            ->whereExists(fn ($q) => $q
                ->select(DB::raw(1))
                ->from('student_session')
                ->whereColumn('student_session.student_id', 'students.id')
                ->where('student_session.status', StudentSession::STATUS_GRADUATED))
            ->whereNotExists(fn ($q) => $q
                ->select(DB::raw(1))
                ->from('student_session')
                ->whereColumn('student_session.student_id', 'students.id')
                ->where('student_session.status', StudentSession::STATUS_ACTIVE));
    }

    /**
     * Students who left before the exit workflow existed: the status is right,
     * but there is no date, no reason and no class on record.
     *
     * Reported, never repaired. There is no honest way to invent a leaving date
     * for a student who left three years ago, and a guess would be indistinguishable
     * from a fact once written. The office reclassifies these from the Exited tab.
     */
    private function unrecordedExitQuery(int $schoolId)
    {
        return DB::table('students')
            ->where('school_id', $schoolId)
            ->whereIn('status', [Student::STATUS_LEFT, Student::STATUS_PASSED_OUT])
            ->whereNull('exit_type');
    }

    // ------------------------------------------------------------------ repairs

    private function repairLegacyStatus(int $schoolId): int
    {
        $changed = 0;

        foreach (self::LEGACY_MAP as $legacy => $canonical) {
            $changed += DB::table('students')
                ->where('school_id', $schoolId)
                ->where('status', $legacy)
                ->update(['status' => $canonical, 'updated_at' => now()]);
        }

        return $changed;
    }

    /**
     * Close the stale enrollments. A passed-out person's open year is a
     * graduation; anyone else's is a departure.
     */
    private function repairOpenEnrollments(int $schoolId): int
    {
        $changed = 0;

        $map = [
            Student::STATUS_PASSED_OUT => StudentSession::STATUS_GRADUATED,
            Student::STATUS_LEFT       => StudentSession::STATUS_LEFT,
        ];

        foreach ($map as $personStatus => $enrollmentStatus) {
            $ids = DB::table('students')
                ->where('school_id', $schoolId)
                ->where('status', $personStatus)
                ->pluck('id');

            if ($ids->isEmpty()) {
                continue;
            }

            $changed += DB::table('student_session')
                ->whereIn('student_id', $ids)
                ->where('status', StudentSession::STATUS_ACTIVE)
                ->update(['status' => $enrollmentStatus, 'updated_at' => now()]);
        }

        return $changed;
    }

    private function repairUnclosedGraduates(int $schoolId): int
    {
        $ids = $this->unclosedGraduateQuery($schoolId)->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return DB::table('students')
            ->whereIn('id', $ids)
            ->update(['status' => Student::STATUS_PASSED_OUT, 'updated_at' => now()]);
    }
}

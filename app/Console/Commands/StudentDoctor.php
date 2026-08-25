<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Student\StudentDoctorService;
use Illuminate\Console\Command;

/**
 * Audits — and optionally repairs — the student lifecycle invariant: a person's
 * `students.status` must agree with their enrollments.
 *
 * Before the TC & Exit work, the two fields were written by different code and
 * never compared, so a "left" student could still hold an open enrollment (on
 * the roster, occupying a plan seat) and a graduated batch could still be
 * "active". New transitions cannot drift, but rows written earlier still can.
 *
 * REPORTS BY DEFAULT — the opposite of academic:doctor, because these repairs
 * change student standing rather than a single session pointer. Pass --fix.
 *
 *   php artisan student:doctor              # report only
 *   php artisan student:doctor --fix        # repair everything repairable
 *   php artisan student:doctor --school=5   # limit to one school
 *
 * @see docs/student-exit-tc-plan.md §4
 */
class StudentDoctor extends Command
{
    protected $signature = 'student:doctor
        {--fix : Apply the repairs (without this the command only reports)}
        {--school= : Limit the check to a single school id}';

    protected $description = 'Audit and repair student status drift (person vs enrollment).';

    public function handle(StudentDoctorService $doctor): int
    {
        $fix = (bool) $this->option('fix');
        $onlySchool = $this->option('school');

        $schools = School::query()
            ->when($onlySchool, fn ($q) => $q->whereKey($onlySchool))
            ->orderBy('id')
            ->get(['id', 'name']);

        if ($schools->isEmpty()) {
            $this->warn('No schools found to check.');
            return self::SUCCESS;
        }

        $this->info(($fix ? '' : '[REPORT ONLY] ') . "Checking student lifecycle drift for {$schools->count()} school(s)...");

        $rows = [];
        $totals = array_fill_keys(array_keys(StudentDoctorService::CHECKS), 0);
        $affectedSchools = 0;

        foreach ($schools as $school) {
            $found = $doctor->diagnose((int) $school->id);

            if (array_sum($found) === 0) {
                if ($this->getOutput()->isVerbose()) {
                    $rows[] = [$school->id, $school->name, 'OK', '', '', ''];
                }
                continue;
            }

            $affectedSchools++;

            if ($fix) {
                $doctor->repair((int) $school->id);
            }

            foreach ($found as $check => $count) {
                $totals[$check] += $count;
            }

            $rows[] = [
                $school->id,
                $school->name,
                $found['legacy_status'] ?: '—',
                $found['open_enrollment'] ?: '—',
                $found['unclosed_graduate'] ?: '—',
                $found['unrecorded_exit'] ?: '—',
            ];
        }

        if ($rows) {
            $this->table(
                ['School', 'Name', 'Legacy status', 'Open enrollment', 'Unclosed graduate', 'Unrecorded exit'],
                $rows
            );
        }

        return $this->summarise($totals, $affectedSchools, $fix);
    }

    private function summarise(array $totals, int $affectedSchools, bool $fix): int
    {
        $repairable = $totals['legacy_status'] + $totals['open_enrollment'] + $totals['unclosed_graduate'];

        if ($repairable === 0 && $totals['unrecorded_exit'] === 0) {
            $this->info('No drift found — every student status agrees with their enrollments.');
            return self::SUCCESS;
        }

        foreach (StudentDoctorService::CHECKS as $check => $label) {
            if ($totals[$check] > 0) {
                $this->line("  • {$totals[$check]} — {$label}");
            }
        }

        if ($repairable > 0) {
            $fix
                ? $this->info("Repaired {$repairable} row(s) across {$affectedSchools} school(s).")
                : $this->warn("{$repairable} row(s) across {$affectedSchools} school(s) can be repaired. Re-run with --fix.");
        }

        if ($totals['unrecorded_exit'] > 0) {
            // Not a fault and not fixable: these students really did leave, we just
            // have no record of when or why. Inventing one would look like a fact.
            $this->line('');
            $this->comment(
                "{$totals['unrecorded_exit']} student(s) left before the exit workflow existed and have no "
                . 'date, reason or class on record. These are NOT repaired — reclassify them from '
                . 'Student Information → TC & Exit → Exited.'
            );
        }

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Academic\AcademicYearService;
use Illuminate\Console\Command;

/**
 * Audits — and optionally repairs — the core academic-session invariant:
 * every school must have exactly one current session.
 *
 * Zero current sessions cause app-wide 500s (every `firstOrFail` on the current
 * session blows up); multiple current sessions make `currentSession` ambiguous.
 * Run after deploys/imports, or schedule daily as cheap insurance.
 *
 *   php artisan academic:doctor            # repair all schools
 *   php artisan academic:doctor --dry-run  # report only, change nothing
 *   php artisan academic:doctor --school=5 # limit to one school
 */
class AcademicDoctor extends Command
{
    protected $signature = 'academic:doctor
        {--dry-run : Report problems without changing anything}
        {--school= : Limit the check to a single school id}';

    protected $description = 'Audit and repair the academic-session invariant (exactly one current session per school).';

    public function handle(AcademicYearService $svc): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $onlySchool = $this->option('school');

        $schools = School::query()
            ->when($onlySchool, fn ($q) => $q->whereKey($onlySchool))
            ->orderBy('id')
            ->get(['id', 'name', 'onboarding_completed_at']);

        if ($schools->isEmpty()) {
            $this->warn('No schools found to check.');
            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Checking academic-session invariant for {$schools->count()} school(s)...");

        $rows = [];
        $problems = 0;
        $pending = 0;

        foreach ($schools as $school) {
            $action = $svc->repairSchool((int) $school->id, $dryRun);

            // A school that hasn't finished onboarding legitimately has no session yet.
            // That's an expected pending state, not a fault — don't flag it as broken.
            $isPending = $action === 'no-sessions' && ! $school->onboarding_completed_at;

            if ($isPending) {
                $pending++;
            } elseif ($action !== 'ok') {
                $problems++;
            }

            // Show problems always; show pending/healthy rows only in verbose mode.
            if ((! $isPending && $action !== 'ok') || $this->getOutput()->isVerbose()) {
                $rows[] = [$school->id, $school->name, $this->label($action, $dryRun, $isPending)];
            }
        }

        if ($rows) {
            $this->table(['School', 'Name', 'Result'], $rows);
        }

        $pendingNote = $pending > 0 ? " ({$pending} still in onboarding — no session yet, which is expected.)" : '';

        if ($problems === 0) {
            $this->info('All onboarded schools healthy — exactly one current session each.' . $pendingNote);
        } elseif ($dryRun) {
            $this->warn("{$problems} school(s) need attention. Re-run without --dry-run to repair." . $pendingNote);
        } else {
            $this->info("Done. {$problems} school(s) processed for repair." . $pendingNote);
        }

        return self::SUCCESS;
    }

    private function label(string $action, bool $dryRun, bool $isPending = false): string
    {
        if ($isPending) {
            return 'PENDING ONBOARDING — no session yet (expected)';
        }

        return match ($action) {
            'ok'             => 'OK',
            'no-sessions'    => 'BROKEN: onboarded but has no session — re-run onboarding or create one',
            'fixed-zero'     => $dryRun ? 'NEEDS FIX: no current session' : 'FIXED: set most-recent session as current',
            'fixed-multiple' => $dryRun ? 'NEEDS FIX: multiple current sessions' : 'FIXED: kept most-recent, demoted the rest',
            default          => $action,
        };
    }
}

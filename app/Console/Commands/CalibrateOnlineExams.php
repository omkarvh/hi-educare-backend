<?php

namespace App\Console\Commands;

use App\Models\OnlineExam;
use App\Services\OnlineExam\DifficultyCalibrationService;
use Illuminate\Console\Command;

/**
 * Recompute question calibration (observed difficulty, discrimination, state)
 * from attempt data.
 *
 * Calibration also runs on the re-grade button, but that only fires when a
 * teacher corrects a key. Attempts trickle in continuously, so this batch keeps
 * every published paper's verdicts current without recomputing on every single
 * submit (which would be O(n²) over a sitting). Schedule it nightly.
 */
class CalibrateOnlineExams extends Command
{
    protected $signature = 'online-exam:calibrate
                            {--exam= : Only this exam id}
                            {--published : Only published papers (default: all with attempts)}';

    protected $description = 'Recompute online-exam question calibration from graded attempts.';

    public function handle(DifficultyCalibrationService $calibration): int
    {
        // withoutGlobalScope so a CLI run (no authenticated school) still sees
        // every tenant's papers — the service writes back per-question school_id
        // so nothing crosses tenants.
        $query = OnlineExam::withoutGlobalScope(\App\Scopes\SchoolScope::class)
            ->whereHas('attempts', fn ($q) => $q->graded());

        if ($id = $this->option('exam')) {
            $query->whereKey($id);
        }

        if ($this->option('published')) {
            $query->where('publish_state', 'published');
        }

        $exams = $query->get();

        if ($exams->isEmpty()) {
            $this->info('No papers with graded attempts to calibrate.');

            return self::SUCCESS;
        }

        $totalQuestions = 0;

        foreach ($exams as $exam) {
            $updated = $calibration->recalibrateExam($exam);
            $totalQuestions += $updated;
            $this->line("  #{$exam->id} {$exam->title} — {$updated} question(s)");
        }

        $this->info("Calibrated {$totalQuestions} question(s) across {$exams->count()} paper(s).");

        return self::SUCCESS;
    }
}

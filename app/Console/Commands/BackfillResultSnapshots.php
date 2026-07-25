<?php

namespace App\Console\Commands;

use App\Models\Exam;
use App\Models\ReportCardSetup;
use App\Services\ResultComputationService;
use Illuminate\Console\Command;

/**
 * One-off / idempotent backfill: freeze a result snapshot for every exam that
 * belongs to an already-published report card. Safe to re-run.
 */
class BackfillResultSnapshots extends Command
{
    protected $signature = 'exams:backfill-result-snapshots {--exam= : Only this exam id}';

    protected $description = 'Compute frozen result snapshots for exams that already have published report cards.';

    public function handle(ResultComputationService $results): int
    {
        if ($examId = $this->option('exam')) {
            $exams = Exam::where('id', $examId)->get();
        } else {
            $examIds = ReportCardSetup::where('is_published', true)
                ->with('exams:id')
                ->get()
                ->pluck('exams')
                ->flatten()
                ->pluck('id')
                ->unique()
                ->values();
            $exams = Exam::whereIn('id', $examIds)->get();
        }

        $this->info("Backfilling snapshots for {$exams->count()} exam(s)…");
        $total = 0;

        foreach ($exams as $exam) {
            try {
                $n = $results->compute($exam, publish: true);
                $total += $n;
                $this->line("  • {$exam->name}: {$n} student result(s)");
            } catch (\Throwable $e) {
                $this->warn("  • {$exam->name}: failed — {$e->getMessage()}");
            }
        }

        $this->info("Done. {$total} snapshot(s) written.");
        return self::SUCCESS;
    }
}

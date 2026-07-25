<?php

namespace App\Console\Commands;

use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RepairFeeData extends Command
{
    protected $signature = 'fees:repair-data
                            {--dry-run : Show what would change without modifying data}
                            {--school-id= : Limit repair to a specific school}';

    protected $description = 'Reset corrupted fine_amount on student_fee_items and recalculate all StudentFee summaries. Run this once after the fine accumulation bug fix.';

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $schoolId = $this->option('school-id');

        if ($isDryRun) {
            $this->warn('DRY RUN MODE — no data will be modified.');
        }

        // Phase 1: Find items with non-zero fine_amount (these were corrupted by the bug)
        $query = StudentFeeItem::where('fine_amount', '>', 0);
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        $corruptedItems = $query->get();
        $this->info("Found {$corruptedItems->count()} student_fee_items with non-zero fine_amount.");

        if ($corruptedItems->isEmpty()) {
            $this->info('No corrupted records found. Nothing to repair.');
            return self::SUCCESS;
        }

        $affectedSummaryIds = [];

        foreach ($corruptedItems as $item) {
            $oldFine = $item->fine_amount;
            $oldDue = $item->due_amount;

            // Recalculate due without the stored fine
            $newDue = max(0, $item->amount - ($item->paid_amount + $item->discount_amount));
            $newStatus = 'unpaid';
            if ($newDue <= 0.01) {
                $newStatus = 'paid';
            } elseif ($item->paid_amount > 0) {
                $newStatus = 'partial';
            }

            $this->line(
                "  Item #{$item->id}: fine_amount {$oldFine} → 0, " .
                "due_amount {$oldDue} → {$newDue}, " .
                "status → {$newStatus}"
            );

            if (!$isDryRun) {
                $item->fine_amount = 0;
                $item->due_amount = $newDue;
                $item->status = $newStatus;
                $item->save();
            }

            $affectedSummaryIds[$item->student_fee_id] = true;
        }

        // Phase 2: Recalculate all affected parent StudentFee summaries
        $summaryIds = array_keys($affectedSummaryIds);
        $summaryCount = count($summaryIds);
        $this->info("Recalculating {$summaryCount} parent StudentFee summaries...");

        if (!$isDryRun) {
            $summaries = StudentFee::whereIn('id', $summaryIds)->get();
            foreach ($summaries as $summary) {
                $summary->recalculate();
                $this->line("  StudentFee #{$summary->id}: due_amount → {$summary->due_amount}, status → {$summary->status}");
            }
        }

        $this->info($isDryRun ? 'Dry run complete. Use without --dry-run to apply.' : 'Data repair complete.');
        Log::info("RepairFeeData: Processed {$corruptedItems->count()} items, " . count($summaryIds) . " summaries.");

        return self::SUCCESS;
    }
}

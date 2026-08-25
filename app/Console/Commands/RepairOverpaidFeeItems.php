<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Repairs fee items whose paid_amount + discount_amount exceeds their own amount.
 *
 * Cause: before the fine/principal split landed in CollectFeeController::store,
 * a payment of "principal + fine" was written wholly into paid_amount, leaving
 * fine_amount at 0. Item-level due clamps at max(0, ...) so it looked settled,
 * but StudentFee::recalculate() derived a NEGATIVE group balance — which then
 * netted against other students and made the Fees Dashboard's "Total Due"
 * under-report against Search Due Fees' "Outstanding".
 *
 * Fix: the deposit ledger is the source of truth (it recorded the fine
 * correctly all along). Shift the excess out of paid_amount and into
 * fine_amount, up to what deposit_items actually booked as fine. Cash totals
 * are untouched — this only corrects how one receipt is split across columns.
 *
 * NOT part of fees:repair-data: that command zeroes every non-zero fine_amount
 * and would undo this. Keep them separate.
 */
class RepairOverpaidFeeItems extends Command
{
    protected $signature = 'fees:repair-overpaid
                            {--dry-run : Show what would change without modifying data}
                            {--school-id= : Limit repair to a specific school}';

    protected $description = 'Reclassify over-booked paid_amount as fine_amount on fee items, then refloor the parent group balances.';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $schoolId = $this->option('school-id');

        if ($isDryRun) {
            $this->warn('DRY RUN MODE — no data will be modified.');
        }

        $query = StudentFeeItem::whereRaw('paid_amount + discount_amount > amount + 0.01');
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        $items = $query->get();
        $this->info("Found {$items->count()} fee item(s) where paid + discount exceeds the item amount.");

        if ($items->isEmpty()) {
            $this->info('Nothing to repair.');

            return self::SUCCESS;
        }

        $affectedSummaryIds = [];
        $unexplained = 0;

        foreach ($items as $item) {
            $excess = round((float) $item->paid_amount + (float) $item->discount_amount - (float) $item->amount, 2);

            // What the receipts say was collected as fine on this item.
            $ledgerFine = (float) DB::table('deposit_items')
                ->where('student_fee_item_id', $item->id)
                ->sum('fine_amount');

            // Only reclassify what the deposit ledger can actually account for.
            $shift = round(min($excess, max(0.0, $ledgerFine - (float) $item->fine_amount)), 2);

            $this->line("  Item #{$item->id} (student_fee #{$item->student_fee_id})");
            $this->line("    amount {$item->amount} | paid {$item->paid_amount} | discount {$item->discount_amount} | fine {$item->fine_amount}");
            $this->line("    excess {$excess} | fine booked on receipts {$ledgerFine} | shifting {$shift} from paid_amount to fine_amount");

            if ($shift < $excess) {
                $remainder = round($excess - $shift, 2);
                $unexplained++;
                $this->warn("    ! {$remainder} of the excess is NOT explained by the deposit ledger — left as-is for manual review.");
            }

            if (!$isDryRun && $shift > 0) {
                $item->paid_amount = round((float) $item->paid_amount - $shift, 2);
                $item->fine_amount = round((float) $item->fine_amount + $shift, 2);
                $item->due_amount = max(0, round((float) $item->amount - ((float) $item->paid_amount + (float) $item->discount_amount), 2));
                $item->status = ($item->due_amount <= 0.01) ? 'paid' : ((float) $item->paid_amount > 0 ? 'partial' : 'unpaid');
                $item->save();
                $this->line("    → paid {$item->paid_amount} | fine {$item->fine_amount} | due {$item->due_amount} | {$item->status}");
            }

            $affectedSummaryIds[$item->student_fee_id] = true;
        }

        $summaryIds = array_keys($affectedSummaryIds);
        $this->info('Recalculating ' . count($summaryIds) . ' parent StudentFee summarie(s)...');

        if (!$isDryRun) {
            foreach (StudentFee::whereIn('id', $summaryIds)->get() as $summary) {
                $before = $summary->due_amount;
                $summary->recalculate();
                $this->line("  StudentFee #{$summary->id}: due_amount {$before} → {$summary->due_amount}, status → {$summary->status}");
            }
        }

        if ($unexplained > 0) {
            $this->warn("{$unexplained} item(s) had excess the receipts could not explain. The parent floor keeps the reports correct, but review those receipts.");
        }

        $this->info($isDryRun ? 'Dry run complete. Re-run without --dry-run to apply.' : 'Repair complete.');
        Log::info('RepairOverpaidFeeItems: processed ' . $items->count() . ' items, ' . count($summaryIds) . ' summaries.');

        return self::SUCCESS;
    }
}

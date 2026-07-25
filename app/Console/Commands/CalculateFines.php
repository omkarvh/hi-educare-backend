<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CalculateFines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fees:calculate-fines';
    protected $description = 'Calculate and apply late fines to unpaid student fees based on defined rules.';

    public function handle()
    {
        // ---------------------------------------------------------------------
        // RETIRED — DO NOT RE-ENABLE without redesign.
        //
        // Late fines in this system are DYNAMIC: they are computed on the fly by
        // StudentFeeItem::calculateFine() and shown as `calculated_fine`, then
        // charged at collection time. They are NEVER stored as an amount "owed".
        //
        // By contract (see StudentFee::recalculate() and CollectFeeController):
        //   - `fine_amount`  = fine actually COLLECTED (audit trail)
        //   - `due_amount`   = amount - paid - discount   (fine EXCLUDED)
        //
        // The original body below violated both: it overwrote `fine_amount` with
        // the "owed" fine and baked the fine into `due_amount`. Run nightly, it
        // permanently inflated due_amount while the UI added calculateFine() on
        // top — so fines appeared twice and "re-applied" on every cron run.
        //
        // This command is now a no-op. To clean historical pollution it caused,
        // run: php artisan fees:repair-data
        // ---------------------------------------------------------------------
        $this->warn('fees:calculate-fines is RETIRED and does nothing. Late fines are dynamic.');
        $this->line('To clean up old fine pollution, run: php artisan fees:repair-data');

        return self::SUCCESS;

        // @phpstan-ignore-next-line (unreachable — preserved for reference only)
        $this->info('Starting fine calculation...');

        $today = \Carbon\Carbon::now()->startOfDay();

        // 1. Get all Fee Groups that have Fine Rules
        $feeGroupsWithRules = \App\Models\FeeGroup::whereHas('fineRules')->with('fineRules')->get();

        foreach ($feeGroupsWithRules as $feeGroup) {
            $this->info("Processing rules for Group: {$feeGroup->name}");

            foreach ($feeGroup->fineRules as $rule) {
                // 2. Find eligible items
                // Condition: 
                // - Belongs to this fee group (via StudentFee relation)
                // - Status is NOT paid
                // - Due Date was X days ago (matching the rule's day_range)

                // Example Rule: Start Day 1, End Day 30.
                // If Due Date is Jan 1st. Today is Jan 5th. Days Passed = 4.
                // 4 is between 1 and 30. Apply Fine.

                // Optimization: We can query items directly
                $items = \App\Models\StudentFeeItem::whereHas('studentFee', function ($q) use ($feeGroup) {
                    $q->where('fee_group_id', $feeGroup->id);
                })
                    ->where('status', '!=', 'paid')
                    ->where('due_date', '<', $today)
                    ->get();

                foreach ($items as $item) {
                    $dueDate = \Carbon\Carbon::parse($item->due_date)->startOfDay();
                    $daysLate = $dueDate->diffInDays($today);

                    // Check if this rule applies to this specific "lateness"
                    // If rule->day_range_end is null, it means "forever after start"
                    $endRange = $rule->day_range_end ?? 99999;

                    if ($daysLate >= $rule->day_range_start && $daysLate <= $endRange) {

                        $calculatedFine = 0;
                        if ($rule->fine_type == 'fixed') {
                            $calculatedFine = $rule->fine_amount;
                        } else {
                            $calculatedFine = ($item->amount * $rule->fine_amount) / 100;
                        }

                        // Only apply if the current fine is LESS than the calculated fine
                        // (Prevent overwriting with a smaller fine if a stricter rule applied before, 
                        // or simply accumulation logic depending on requirement. 
                        // For now: MAX Wins - standard practice).
                        if ($calculatedFine > $item->fine_amount) {
                            $item->fine_amount = $calculatedFine;

                            // Recalculate Due Amount
                            // Due = (Amount + Fine) - (Paid + Discount)
                            $finalDue = ($item->amount + $item->fine_amount) - ($item->paid_amount + $item->discount_amount);
                            $item->due_amount = max(0, $finalDue);

                            $item->save();
                            $this->line("Applied fine of {$calculatedFine} to Item ID: {$item->id}");

                            // Update Parent Summary
                            $item->studentFee->recalculate();
                        }
                    }
                }
            }
        }

        $this->info('Fine calculation completed successfully.');
    }
}

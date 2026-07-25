<?php

namespace App\Console\Commands;

use App\Models\FeeDeposit;
use App\Models\JournalEntry;
use App\Scopes\SchoolScope;
use App\Services\Accounting\AccountingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Cleanup for the fee-receipt cascade-delete incident.
 *
 * When fee_deposits rows were hard-deleted by the ON DELETE CASCADE foreign
 * key (see migration 2026_07_16_000001), their journal entries were never
 * reversed because the delete bypassed Eloquent and the FeeDepositObserver.
 * Those entries still count money in the accounting ledgers for receipts
 * that no longer exist — so re-collecting the lost payments would double-post.
 *
 * This command finds every live (non-reversed) journal entry whose source
 * FeeDeposit is gone and posts a proper compensating reversal voucher via
 * AccountingService, which also corrects the denormalized ledger balances.
 *
 * Idempotent: reversed entries are excluded from the scan, so re-running is safe.
 */
class ReverseOrphanFeeJournals extends Command
{
    protected $signature = 'fees:reverse-orphan-journals
                            {--dry-run : List the orphaned entries without reversing them}';

    protected $description = 'Reverse journal entries whose source FeeDeposit was hard-deleted (cascade-delete incident cleanup)';

    public function handle(AccountingService $accounting): int
    {
        // Older versions of this project have no double-entry accounting module.
        // There, the bank ledger is computed live from fee_deposits, so there is
        // nothing to clean up — bail out safely instead of erroring.
        if (!\Illuminate\Support\Facades\Schema::hasTable('journal_entries')) {
            $this->info('This deployment has no journal_entries table (accounting module not installed). Nothing to do.');
            return self::SUCCESS;
        }

        $morphClass = (new FeeDeposit())->getMorphClass();

        $orphans = JournalEntry::withoutGlobalScope(SchoolScope::class)
            ->where('source_type', $morphClass)
            ->where('is_reversed', false)
            ->whereNotIn('source_id', function ($q) {
                // withTrashed semantics: reverted (soft-deleted) deposits still
                // exist and were already reversed by the observer — only rows
                // physically gone from the table are orphans.
                $q->select('id')->from('fee_deposits');
            })
            ->orderBy('id')
            ->get();

        if ($orphans->isEmpty()) {
            $this->info('No orphaned fee journal entries found. Nothing to do.');
            return self::SUCCESS;
        }

        $this->table(
            ['Journal ID', 'Voucher', 'Date', 'Amount', 'Narration'],
            $orphans->map(fn($e) => [
                $e->id,
                $e->voucher_number,
                $e->voucher_date->toDateString(),
                number_format((float) $e->total_amount, 2),
                mb_strimwidth((string) $e->narration, 0, 60, '…'),
            ])
        );
        $this->warn(sprintf(
            'Found %d orphaned live journal entries totalling %s.',
            $orphans->count(),
            number_format((float) $orphans->sum('total_amount'), 2)
        ));

        if ($this->option('dry-run')) {
            $this->info('Dry run — no reversals posted.');
            return self::SUCCESS;
        }

        if (!$this->confirm('Post reversal vouchers for all of the above?', true)) {
            $this->info('Aborted.');
            return self::SUCCESS;
        }

        $reversed = 0;
        foreach ($orphans as $entry) {
            DB::transaction(function () use ($accounting, $entry, &$reversed) {
                $reversal = $accounting->reverseJournalEntry($entry);
                $this->line("Reversed {$entry->voucher_number} -> {$reversal->voucher_number}");
                $reversed++;
            });
        }

        $this->info("Done. {$reversed} journal entries reversed. Ledger balances corrected.");
        $this->info('It is now safe to re-collect the lost receipts (backdated) without double-counting.');

        return self::SUCCESS;
    }
}

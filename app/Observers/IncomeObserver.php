<?php

namespace App\Observers;

use App\Models\Income;
use App\Services\Accounting\TransactionPostingService;

/**
 * Keeps the General Ledger in lock-step with manual income records, across
 * every creation path (the Accounts screens AND direct Income::create calls
 * such as the fee-challan wallet top-up).
 */
class IncomeObserver
{
    /** Fields whose change requires the journal entry to be re-posted. */
    private const POSTING_FIELDS = ['amount', 'income_head_id', 'school_bank_account_id', 'date'];

    public function created(Income $income): void
    {
        app(TransactionPostingService::class)->postIncome($income);
    }

    public function updated(Income $income): void
    {
        if (!$income->wasChanged(self::POSTING_FIELDS)) {
            return; // nothing accounting-relevant changed
        }

        $posting = app(TransactionPostingService::class);
        $posting->reverseFor($income);   // cancel the stale entry
        $posting->postIncome($income);   // post the corrected one
    }

    public function deleted(Income $income): void
    {
        app(TransactionPostingService::class)->reverseFor($income);
    }
}

<?php

namespace App\Observers;

use App\Models\Expense;
use App\Services\Accounting\TransactionPostingService;

/**
 * Keeps the General Ledger in lock-step with manual expense records across
 * every creation path.
 */
class ExpenseObserver
{
    /** Fields whose change requires the journal entry to be re-posted. */
    private const POSTING_FIELDS = ['amount', 'expense_head_id', 'school_bank_account_id', 'date'];

    public function created(Expense $expense): void
    {
        app(TransactionPostingService::class)->postExpense($expense);
    }

    public function updated(Expense $expense): void
    {
        if (!$expense->wasChanged(self::POSTING_FIELDS)) {
            return;
        }

        $posting = app(TransactionPostingService::class);
        $posting->reverseFor($expense);
        $posting->postExpense($expense);
    }

    public function deleted(Expense $expense): void
    {
        app(TransactionPostingService::class)->reverseFor($expense);
    }
}

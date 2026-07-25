<?php

namespace App\Services\Accounting;

use App\Models\Expense;
use App\Models\FeeDeposit;
use App\Models\Income;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Model;

/**
 * Translates business events (fee receipts, incomes, expenses) into balanced
 * journal entries. The low-level balancing/posting is delegated to
 * AccountingService; this class only knows the accounting *story* of each event.
 *
 * Every method is idempotent (AccountingService skips an already-posted source)
 * and links the source record back to its journal entry.
 */
class TransactionPostingService
{
    public function __construct(private AccountingService $accounting)
    {
    }

    /**
     * Fee receipt (gross method):
     *   Dr Cash/Bank/Advance        (money received)
     *   Dr Discount Allowed         (concession given — contra-revenue)
     *      Cr Fee Income (per type) (gross principal settled)
     *      Cr Late Fee Income       (fines)
     *      Cr Fee Received in Advance (overpayment routed to wallet)
     */
    public function postFeeReceipt(FeeDeposit $deposit): ?JournalEntry
    {
        $schoolId = (int) $deposit->school_id;
        if (!$schoolId) {
            return null;
        }

        $items = $deposit->items()->with('studentFeeItem.feeType')->get();

        $byFeeLedger = [];   // ledger_account_id => gross principal credited
        $totalFine = 0.0;
        $totalDiscount = 0.0;
        $sumItemCash = 0.0;

        foreach ($items as $item) {
            $cash = (float) $item->amount;          // money applied to this item (incl. fine)
            $fine = (float) $item->fine_amount;
            $disc = (float) $item->discount_amount;

            $sumItemCash   += $cash;
            $totalFine     += $fine;
            $totalDiscount += $disc;

            $gross = round($cash - $fine + $disc, 2); // fee principal settled
            if ($gross <= 0) {
                continue;
            }

            $feeType = $item->studentFeeItem?->feeType;
            $ledger = $feeType
                ? $this->accounting->resolveLedgerForModel($schoolId, $feeType, 'Fee Income', 'income')
                : $this->accounting->resolveLedgerFor($schoolId, 'fee_income');

            $byFeeLedger[$ledger->id] = round(($byFeeLedger[$ledger->id] ?? 0) + $gross, 2);
        }

        $depositAmount = (float) $deposit->amount;

        // Nothing economically happened (e.g. zero-amount, no discount) — skip.
        if ($depositAmount <= 0 && $totalDiscount <= 0) {
            return null;
        }

        $excess = round($depositAmount - $sumItemCash, 2); // overpayment → wallet/advance
        $money = $this->moneyLedgerForDeposit($deposit, $schoolId);

        $lines = [];
        $lines[] = ['ledger_account_id' => $money->id, 'debit' => $depositAmount];

        foreach ($byFeeLedger as $ledgerId => $gross) {
            $lines[] = ['ledger_account_id' => $ledgerId, 'credit' => $gross];
        }
        if ($totalFine > 0) {
            $lines[] = ['ledger_account_id' => $this->accounting->resolveLedgerFor($schoolId, 'late_fee')->id,
                'credit' => round($totalFine, 2)];
        }
        if ($totalDiscount > 0) {
            $lines[] = ['ledger_account_id' => $this->accounting->resolveLedgerFor($schoolId, 'discount')->id,
                'debit' => round($totalDiscount, 2)];
        }
        if ($excess > 0.001) {
            $lines[] = ['ledger_account_id' => $this->accounting->resolveLedgerFor($schoolId, 'fee_advance')->id,
                'credit' => $excess];
        }

        $student = $deposit->studentFee?->student ?? null;
        $name = $student ? trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? '')) : '';

        $entry = $this->accounting->createJournalEntry(
            schoolId: $schoolId,
            voucherType: 'receipt',
            date: $deposit->payment_date,
            lines: $lines,
            narration: 'Fee Receipt #' . $deposit->receipt_no . ($name ? ' — ' . $name : ''),
            source: $deposit,
        );

        $this->link($deposit, $entry);

        return $entry;
    }

    /**
     * Other income:  Dr Cash/Bank   Cr Income Head ledger.
     */
    public function postIncome(Income $income): ?JournalEntry
    {
        $schoolId = (int) $income->school_id;
        $amount = (float) $income->amount;
        if (!$schoolId || $amount <= 0) {
            return null;
        }

        $money = $this->accounting->resolveLedgerFor($schoolId, 'bank', $income->school_bank_account_id);
        $incomeLedger = $income->incomeHead
            ? $this->accounting->resolveLedgerForModel($schoolId, $income->incomeHead, 'Other Income', 'income')
            : $this->accounting->resolveLedgerFor($schoolId, 'other_income');

        $entry = $this->accounting->createJournalEntry(
            schoolId: $schoolId,
            voucherType: 'receipt',
            date: $income->date,
            lines: [
                ['ledger_account_id' => $money->id, 'debit' => $amount],
                ['ledger_account_id' => $incomeLedger->id, 'credit' => $amount],
            ],
            narration: 'Income: ' . ($income->name ?: ($income->incomeHead->name ?? 'General Income')),
            source: $income,
        );

        $this->link($income, $entry);

        return $entry;
    }

    /**
     * Expense:  Dr Expense Head ledger   Cr Cash/Bank.
     */
    public function postExpense(Expense $expense): ?JournalEntry
    {
        $schoolId = (int) $expense->school_id;
        $amount = (float) $expense->amount;
        if (!$schoolId || $amount <= 0) {
            return null;
        }

        $money = $this->accounting->resolveLedgerFor($schoolId, 'bank', $expense->school_bank_account_id);
        $expenseLedger = $expense->expenseHead
            ? $this->accounting->resolveLedgerForModel($schoolId, $expense->expenseHead, 'Administrative Expenses', 'expense')
            : $this->accounting->resolveLedgerFor($schoolId, 'general_expense');

        $entry = $this->accounting->createJournalEntry(
            schoolId: $schoolId,
            voucherType: 'payment',
            date: $expense->date,
            lines: [
                ['ledger_account_id' => $expenseLedger->id, 'debit' => $amount],
                ['ledger_account_id' => $money->id, 'credit' => $amount],
            ],
            narration: 'Expense: ' . ($expense->name ?: ($expense->expenseHead->name ?? 'General Expense')),
            source: $expense,
        );

        $this->link($expense, $entry);

        return $entry;
    }

    /**
     * Reverse the live journal entry posted for a source record (if any).
     * Leaves the source's journal_entry_id pointing at the now-reversed entry
     * for audit traceability.
     */
    public function reverseFor(Model $source): void
    {
        $entry = $this->accounting->existingFor($source);
        if ($entry) {
            $this->accounting->reverseJournalEntry($entry);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function moneyLedgerForDeposit(FeeDeposit $deposit, int $schoolId)
    {
        if ($deposit->school_bank_account_id) {
            return $this->accounting->resolveLedgerFor($schoolId, 'bank', $deposit->school_bank_account_id);
        }
        if (strcasecmp((string) $deposit->payment_mode, 'wallet') === 0) {
            return $this->accounting->resolveLedgerFor($schoolId, 'fee_advance');
        }
        return $this->accounting->resolveLedgerFor($schoolId, 'cash');
    }

    private function link(Model $source, ?JournalEntry $entry): void
    {
        if ($entry && $source->getAttribute('journal_entry_id') !== $entry->id) {
            $source->setAttribute('journal_entry_id', $entry->id);
            $source->saveQuietly();
        }
    }
}

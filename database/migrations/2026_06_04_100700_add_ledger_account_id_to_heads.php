<?php

use App\Models\ExpenseHead;
use App\Models\FeeType;
use App\Models\IncomeHead;
use App\Scopes\SchoolScope;
use App\Services\Accounting\AccountingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maps each fee type / income head / expense head to a ledger account in the
 * Chart of Accounts, then backfills a linked ledger for every existing record
 * so the CoA shows all heads even before any transaction is posted.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['income_heads', 'expense_heads', 'fee_types'] as $table) {
            if (Schema::hasColumn($table, 'ledger_account_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('ledger_account_id')->nullable()->after('id')
                    ->constrained('ledger_accounts')->nullOnDelete();
            });
        }

        $svc = new AccountingService();

        // Income heads → "Other Income"
        IncomeHead::withoutGlobalScope(SchoolScope::class)->whereNull('ledger_account_id')->get()
            ->each(function (IncomeHead $head) use ($svc) {
                if ($head->school_id) {
                    $svc->resolveLedgerForModel($head->school_id, $head, 'Other Income', 'income');
                }
            });

        // Expense heads → "Administrative Expenses"
        ExpenseHead::withoutGlobalScope(SchoolScope::class)->whereNull('ledger_account_id')->get()
            ->each(function (ExpenseHead $head) use ($svc) {
                if ($head->school_id) {
                    $svc->resolveLedgerForModel($head->school_id, $head, 'Administrative Expenses', 'expense');
                }
            });

        // Fee types → "Fee Income"
        FeeType::withoutGlobalScope(SchoolScope::class)->whereNull('ledger_account_id')->get()
            ->each(function (FeeType $type) use ($svc) {
                if ($type->school_id) {
                    $svc->resolveLedgerForModel($type->school_id, $type, 'Fee Income', 'income');
                }
            });
    }

    public function down(): void
    {
        foreach (['income_heads', 'expense_heads', 'fee_types'] as $table) {
            if (!Schema::hasColumn($table, 'ledger_account_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('ledger_account_id');
            });
        }
    }
};

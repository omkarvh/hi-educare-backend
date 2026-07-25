<?php

namespace Tests\Feature\Accounting;

use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\School;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Services\Accounting\AccountingException;
use App\Services\Accounting\AccountingService;
use Database\Seeders\AccountGroupSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 1 — exercises the double-entry engine end to end against the dev MySQL
 * database inside a rolled-back transaction, so nothing persists.
 */
class AccountingServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected AccountingService $svc;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name' => 'Acc Test User',
                'email' => 'acc_test_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);

        // Provision the chart for this school (idempotent).
        AccountGroupSeeder::seedForSchool($this->school->id);

        $this->svc = new AccountingService();
    }

    private function cash(): LedgerAccount
    {
        return $this->svc->resolveLedgerFor($this->school->id, 'cash');
    }

    private function feeIncome(): LedgerAccount
    {
        return $this->svc->resolveLedgerFor($this->school->id, 'fee_income');
    }

    public function test_seeder_provisions_chart_and_current_financial_year(): void
    {
        $fy = FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->where('is_current', true)->first();

        $this->assertNotNull($fy, 'A current financial year should exist.');
        $this->assertNotNull($this->cash());
        $this->assertNotNull($this->feeIncome());
        // Seeder is idempotent — a second run must not duplicate the cash ledger.
        AccountGroupSeeder::seedForSchool($this->school->id);
        $cashCount = LedgerAccount::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)
            ->where('code', AccountGroupSeeder::LEDGER_CASH)->count();
        $this->assertSame(1, $cashCount);
    }

    public function test_balanced_receipt_posts_and_updates_balances(): void
    {
        $cash = $this->cash();
        $fee  = $this->feeIncome();
        $cashBefore = (float) $cash->fresh()->current_balance;
        $feeBefore  = (float) $fee->fresh()->current_balance;

        $entry = $this->svc->createJournalEntry(
            schoolId: $this->school->id,
            voucherType: 'receipt',
            date: now()->toDateString(),
            lines: [
                ['ledger_account_id' => $cash->id, 'debit' => 1000],
                ['ledger_account_id' => $fee->id, 'credit' => 1000],
            ],
            narration: 'Test fee receipt',
        );

        $this->assertTrue($entry->is_posted);
        $this->assertCount(2, $entry->lines);
        $this->assertSame('1000.00', (string) $entry->total_amount);
        $this->assertMatchesRegularExpression('#^RCT/\d{2}-\d{2}/\d{4}$#', $entry->voucher_number);

        // Cash is an asset (debit grows), fee income grows on credit.
        $this->assertEqualsWithDelta($cashBefore + 1000, (float) $cash->fresh()->current_balance, 0.001);
        $this->assertEqualsWithDelta($feeBefore + 1000, (float) $fee->fresh()->current_balance, 0.001);
    }

    public function test_unbalanced_entry_is_rejected(): void
    {
        $this->expectException(AccountingException::class);

        $this->svc->createJournalEntry(
            schoolId: $this->school->id,
            voucherType: 'journal',
            date: now()->toDateString(),
            lines: [
                ['ledger_account_id' => $this->cash()->id, 'debit' => 1000],
                ['ledger_account_id' => $this->feeIncome()->id, 'credit' => 900],
            ],
        );
    }

    public function test_reversal_flips_lines_and_restores_balances(): void
    {
        $cash = $this->cash();
        $fee  = $this->feeIncome();
        $cashBefore = (float) $cash->fresh()->current_balance;

        $entry = $this->svc->createJournalEntry(
            schoolId: $this->school->id,
            voucherType: 'receipt',
            date: now()->toDateString(),
            lines: [
                ['ledger_account_id' => $cash->id, 'debit' => 500],
                ['ledger_account_id' => $fee->id, 'credit' => 500],
            ],
        );

        $reversal = $this->svc->reverseJournalEntry($entry);

        $this->assertTrue($entry->fresh()->is_reversed);
        $this->assertSame($reversal->id, $entry->fresh()->reversed_by);
        // Balance returns to where it started.
        $this->assertEqualsWithDelta($cashBefore, (float) $cash->fresh()->current_balance, 0.001);
        // Reversal is idempotent.
        $this->assertSame($reversal->id, $this->svc->reverseJournalEntry($entry->fresh())->id);
    }

    public function test_posting_is_idempotent_per_source(): void
    {
        $source = FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->first(); // any model as a stand-in source

        $lines = [
            ['ledger_account_id' => $this->cash()->id, 'debit' => 250],
            ['ledger_account_id' => $this->feeIncome()->id, 'credit' => 250],
        ];

        $first  = $this->svc->createJournalEntry($this->school->id, 'receipt', now()->toDateString(), $lines, 'x', $source);
        $second = $this->svc->createJournalEntry($this->school->id, 'receipt', now()->toDateString(), $lines, 'x', $source);

        $this->assertSame($first->id, $second->id, 'Re-posting the same source must not create a duplicate.');
    }

    public function test_locked_financial_year_blocks_posting(): void
    {
        FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->where('is_current', true)
            ->update(['is_locked' => true]);

        try {
            $this->expectException(AccountingException::class);
            $this->svc->createJournalEntry(
                schoolId: $this->school->id,
                voucherType: 'journal',
                date: now()->toDateString(),
                lines: [
                    ['ledger_account_id' => $this->cash()->id, 'debit' => 100],
                    ['ledger_account_id' => $this->feeIncome()->id, 'credit' => 100],
                ],
            );
        } finally {
            FinancialYear::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $this->school->id)
                ->update(['is_locked' => false]);
        }
    }

    public function test_trial_balance_debits_equal_credits(): void
    {
        // Post a couple of balanced entries, then assert the movement trial balance balances.
        $this->svc->createJournalEntry(
            $this->school->id, 'receipt', now()->toDateString(),
            [
                ['ledger_account_id' => $this->cash()->id, 'debit' => 1200],
                ['ledger_account_id' => $this->feeIncome()->id, 'credit' => 1200],
            ],
        );
        $this->svc->createJournalEntry(
            $this->school->id, 'payment', now()->toDateString(),
            [
                ['ledger_account_id' => $this->svc->resolveLedgerFor($this->school->id, 'general_expense')->id, 'debit' => 300],
                ['ledger_account_id' => $this->cash()->id, 'credit' => 300],
            ],
        );

        $tb = $this->svc->getTrialBalance($this->school->id);
        $totalDebit  = round($tb->sum('debit'), 2);
        $totalCredit = round($tb->sum('credit'), 2);

        $this->assertEqualsWithDelta($totalDebit, $totalCredit, 0.01, "Trial balance must balance: {$totalDebit} vs {$totalCredit}");
    }
}

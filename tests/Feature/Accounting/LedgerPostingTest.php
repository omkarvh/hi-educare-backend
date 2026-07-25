<?php

namespace Tests\Feature\Accounting;

use App\Models\DepositItem;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\FeeDeposit;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\JournalEntry;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Services\Accounting\AccountingService;
use Database\Seeders\AccountGroupSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 2 — verifies that fee receipts, incomes and expenses auto-post balanced
 * journal entries (via observers) and reverse correctly. Runs against the dev
 * MySQL database inside a rolled-back transaction.
 */
class LedgerPostingTest extends TestCase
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
                'name' => 'Acc Post User',
                'email' => 'acc_post_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);
        AccountGroupSeeder::seedForSchool($this->school->id);
        $this->svc = new AccountingService();
    }

    private function balanceOf(int $ledgerId): float
    {
        return $this->svc->getAccountBalance($ledgerId);
    }

    private function ledgerId(string $kind): int
    {
        return $this->svc->resolveLedgerFor($this->school->id, $kind)->id;
    }

    // ── Income ────────────────────────────────────────────────────────────────

    public function test_income_create_posts_balanced_journal(): void
    {
        $head = IncomeHead::create(['name' => 'Donations ' . uniqid()]);
        $cashBefore = $this->balanceOf($this->ledgerId('cash'));

        $income = Income::create([
            'income_head_id' => $head->id,
            'name'           => 'Annual donation',
            'date'           => now()->toDateString(),
            'amount'         => 1000,
        ]);

        $income->refresh();
        $this->assertNotNull($income->journal_entry_id, 'Income should link to a journal entry.');

        $entry = JournalEntry::withoutGlobalScope(SchoolScope::class)->with('lines')->find($income->journal_entry_id);
        $this->assertEqualsWithDelta(
            $entry->lines->sum('debit_amount'),
            $entry->lines->sum('credit_amount'),
            0.001
        );

        $headLedgerId = $head->fresh()->ledger_account_id;
        $this->assertEqualsWithDelta($cashBefore + 1000, $this->balanceOf($this->ledgerId('cash')), 0.001);
        $this->assertEqualsWithDelta(1000, $this->balanceOf($headLedgerId), 0.001);
    }

    public function test_income_update_reposts_corrected_amount(): void
    {
        $head = IncomeHead::create(['name' => 'Grants ' . uniqid()]);
        $income = Income::create([
            'income_head_id' => $head->id, 'name' => 'Grant', 'date' => now()->toDateString(), 'amount' => 1000,
        ]);

        $income->update(['amount' => 1500]);

        // The live (non-reversed) entry now reflects 1500.
        $live = $this->svc->existingFor($income->fresh());
        $this->assertNotNull($live);
        $this->assertEqualsWithDelta(1500, (float) $live->total_amount, 0.001);
        $this->assertEqualsWithDelta(1500, $this->balanceOf($head->fresh()->ledger_account_id), 0.001);
    }

    public function test_income_delete_reverses_entry(): void
    {
        $head = IncomeHead::create(['name' => 'Misc ' . uniqid()]);
        $cashBefore = $this->balanceOf($this->ledgerId('cash'));

        $income = Income::create([
            'income_head_id' => $head->id, 'name' => 'Misc', 'date' => now()->toDateString(), 'amount' => 800,
        ]);
        $income->delete();

        $this->assertNull($this->svc->existingFor($income), 'Deleted income should have no live entry.');
        $this->assertEqualsWithDelta($cashBefore, $this->balanceOf($this->ledgerId('cash')), 0.001);
    }

    // ── Expense ─────────────────────────────────────────────────────────────-

    public function test_expense_create_posts_balanced_journal(): void
    {
        $head = ExpenseHead::create(['name' => 'Electricity ' . uniqid()]);
        $cashBefore = $this->balanceOf($this->ledgerId('cash'));

        $expense = Expense::create([
            'expense_head_id' => $head->id, 'name' => 'June bill', 'date' => now()->toDateString(), 'amount' => 600,
        ]);

        $expense->refresh();
        $this->assertNotNull($expense->journal_entry_id);

        // Cash (asset) drops; expense ledger rises.
        $this->assertEqualsWithDelta($cashBefore - 600, $this->balanceOf($this->ledgerId('cash')), 0.001);
        $this->assertEqualsWithDelta(600, $this->balanceOf($head->fresh()->ledger_account_id), 0.001);
    }

    // ── Fee receipt ────────────────────────────────────────────────────────---

    public function test_fee_receipt_posts_fee_fine_and_discount(): void
    {
        $student = Student::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->first();
        if (!$student) {
            $this->markTestSkipped('No student available in the test database.');
        }

        $feeType = FeeType::create(['name' => 'Tuition ' . uniqid()]);
        $group   = FeeGroup::create(['name' => 'Term ' . uniqid()]);
        $sf = StudentFee::create([
            'student_id' => $student->id, 'fee_group_id' => $group->id,
            'total_amount' => 1000, 'paid_amount' => 0, 'discount_amount' => 0,
            'due_amount' => 1000, 'status' => 'unpaid',
        ]);
        $item = StudentFeeItem::create([
            'student_fee_id' => $sf->id, 'fee_type_id' => $feeType->id,
            'amount' => 1000, 'paid_amount' => 0, 'discount_amount' => 0, 'fine_amount' => 0,
            'due_amount' => 1000, 'status' => 'unpaid', 'due_date' => now()->toDateString(),
        ]);

        $cashBefore = $this->balanceOf($this->ledgerId('cash'));
        $lateBefore = $this->balanceOf($this->ledgerId('late_fee'));

        // Deposit follows the real two-step pattern: created at 0, then finalised.
        $deposit = FeeDeposit::create([
            'student_fee_id' => $sf->id, 'amount' => 0, 'payment_date' => now()->toDateString(),
            'payment_mode' => 'Cash', 'receipt_no' => 'TST-' . uniqid(),
            'school_id' => $this->school->id, 'collected_by_user_id' => $this->user->id,
        ]);
        DepositItem::create([
            'fee_deposit_id' => $deposit->id, 'student_fee_item_id' => $item->id,
            'amount' => 1100, 'fine_amount' => 100, 'discount_amount' => 50,
        ]);
        $deposit->update(['amount' => 1100]); // fires the posting observer

        $deposit->refresh();
        $this->assertNotNull($deposit->journal_entry_id, 'Fee receipt should post a journal entry.');

        $entry = JournalEntry::withoutGlobalScope(SchoolScope::class)->with('lines')->find($deposit->journal_entry_id);
        $this->assertSame('receipt', $entry->voucher_type);
        $this->assertEqualsWithDelta($entry->lines->sum('debit_amount'), $entry->lines->sum('credit_amount'), 0.001);

        // Cash +1100, fee income +1050 (gross 1100 − fine 100 + discount 50), late fee +100.
        $this->assertEqualsWithDelta($cashBefore + 1100, $this->balanceOf($this->ledgerId('cash')), 0.001);
        $this->assertEqualsWithDelta(1050, $this->balanceOf($feeType->fresh()->ledger_account_id), 0.001);
        $this->assertEqualsWithDelta($lateBefore + 100, $this->balanceOf($this->ledgerId('late_fee')), 0.001);
    }

    public function test_fee_revert_reverses_entry(): void
    {
        $student = Student::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->first();
        if (!$student) {
            $this->markTestSkipped('No student available in the test database.');
        }

        $feeType = FeeType::create(['name' => 'Lab ' . uniqid()]);
        $group   = FeeGroup::create(['name' => 'Sem ' . uniqid()]);
        $sf = StudentFee::create([
            'student_id' => $student->id, 'fee_group_id' => $group->id,
            'total_amount' => 500, 'paid_amount' => 0, 'discount_amount' => 0, 'due_amount' => 500, 'status' => 'unpaid',
        ]);
        $item = StudentFeeItem::create([
            'student_fee_id' => $sf->id, 'fee_type_id' => $feeType->id,
            'amount' => 500, 'paid_amount' => 0, 'discount_amount' => 0, 'fine_amount' => 0,
            'due_amount' => 500, 'status' => 'unpaid', 'due_date' => now()->toDateString(),
        ]);

        $cashBefore = $this->balanceOf($this->ledgerId('cash'));

        $deposit = FeeDeposit::create([
            'student_fee_id' => $sf->id, 'amount' => 0, 'payment_date' => now()->toDateString(),
            'payment_mode' => 'Cash', 'receipt_no' => 'TST-' . uniqid(),
            'school_id' => $this->school->id, 'collected_by_user_id' => $this->user->id,
        ]);
        DepositItem::create([
            'fee_deposit_id' => $deposit->id, 'student_fee_item_id' => $item->id,
            'amount' => 500, 'fine_amount' => 0, 'discount_amount' => 0,
        ]);
        $deposit->update(['amount' => 500]);

        $this->assertEqualsWithDelta($cashBefore + 500, $this->balanceOf($this->ledgerId('cash')), 0.001);

        $deposit->delete(); // revert → reversal

        $this->assertNull($this->svc->existingFor($deposit));
        $this->assertEqualsWithDelta($cashBefore, $this->balanceOf($this->ledgerId('cash')), 0.001);
    }
}

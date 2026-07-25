<?php

namespace Tests\Feature\Accounting;

use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\School;
use App\Models\User;
use App\Services\Accounting\TallyExportService;
use Database\Seeders\AccountGroupSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 4 — verifies the Tally export is well-formed, balanced and complete.
 */
class TallyExportTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected TallyExportService $tally;
    protected string $today;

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
                'name' => 'Tally User', 'email' => 'tally_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);
        AccountGroupSeeder::seedForSchool($this->school->id);
        $this->tally = new TallyExportService();
        $this->today = now()->toDateString();

        // Seed one receipt + one payment for today. Note the '&' to test escaping.
        $incHead = IncomeHead::create(['name' => 'Tuition & Misc ' . uniqid()]);
        Income::create(['income_head_id' => $incHead->id, 'name' => 'Inc', 'date' => $this->today, 'amount' => 1200]);

        $expHead = ExpenseHead::create(['name' => 'Power & Water ' . uniqid()]);
        Expense::create(['expense_head_id' => $expHead->id, 'name' => 'Exp', 'date' => $this->today, 'amount' => 400]);
    }

    public function test_vouchers_xml_is_wellformed_and_each_voucher_balances(): void
    {
        $xml = $this->tally->vouchersXml($this->school->id, $this->today, $this->today, ['receipt', 'payment', 'journal'], 'My School & Co');

        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'Tally XML must be well-formed (escaping correct).');

        $messages = $doc->BODY->IMPORTDATA->REQUESTDATA->children();
        $voucherCount = 0;

        foreach ($messages as $msg) {
            if (!isset($msg->VOUCHER)) {
                continue;
            }
            $voucherCount++;
            $sum = 0.0;
            foreach ($msg->VOUCHER->{'ALLLEDGERENTRIES.LIST'} as $line) {
                $sum += (float) $line->AMOUNT;
            }
            // Tally convention: debits negative, credits positive → each voucher nets to zero.
            $this->assertEqualsWithDelta(0, $sum, 0.001, 'Every exported voucher must be balanced.');
        }

        $this->assertGreaterThanOrEqual(2, $voucherCount, 'Both the receipt and payment should export.');
        $this->assertStringContainsString('VCHTYPE="Receipt"', $xml);
        $this->assertStringContainsString('VCHTYPE="Payment"', $xml);
    }

    public function test_masters_xml_lists_ledgers(): void
    {
        $xml = $this->tally->mastersXml($this->school->id, 'My School');
        $doc = simplexml_load_string($xml);

        $this->assertNotFalse($doc);
        $this->assertStringContainsString('<LEDGER', $xml);
        $this->assertStringContainsString('Cash', $xml); // the system cash ledger
    }

    public function test_csv_has_header_and_rows(): void
    {
        $csv = $this->tally->vouchersCsv($this->school->id, $this->today, $this->today, ['receipt', 'payment']);

        $this->assertStringContainsString('Date,', $csv);
        $this->assertStringContainsString('Voucher No', $csv);
        // At least the income + expense lines (2 lines each).
        $this->assertGreaterThanOrEqual(4, substr_count($csv, "\n") - 1);
    }

    public function test_summary_counts_and_balances(): void
    {
        $summary = $this->tally->summary($this->school->id, $this->today, $this->today, ['receipt', 'payment', 'journal']);

        $this->assertGreaterThanOrEqual(2, $summary['voucher_count']);
        $this->assertEqualsWithDelta($summary['total_debit'], $summary['total_credit'], 0.01);
        $this->assertArrayHasKey('receipt', $summary['types']);
        $this->assertArrayHasKey('payment', $summary['types']);
    }
}

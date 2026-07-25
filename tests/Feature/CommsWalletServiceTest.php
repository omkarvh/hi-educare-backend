<?php

namespace Tests\Feature;

use App\Models\CommsCreditTransaction;
use App\Models\CommsWallet;
use App\Models\School;
use App\Services\Comms\CommsWalletService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Unit-style coverage for the Communication Wallet ledger service. Runs against the
 * dev database inside a rolled-back transaction (mirrors HrmPayrollCalculationTest)
 * so real MySQL row-lock / decimal semantics apply. Relies on the seeded rate cards
 * (whatsapp/utility = 0.85, sms/transactional = 0.20).
 */
class CommsWalletServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected CommsWalletService $service;
    protected School $school;

    protected function setUp(): void
    {
        // The suite is pinned to an empty sqlite :memory: by phpunit.xml, which has
        // no migrations/seed data. Like the other DB-backed tests here, this one
        // needs the populated dev database, so force the MySQL connection before the
        // application (and the DatabaseTransactions wrapper) boots.
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->service = new CommsWalletService();
        $this->school  = School::firstOrFail();

        // Start every test from a known-empty wallet for this school.
        CommsWallet::updateOrCreate(
            ['school_id' => $this->school->id],
            ['balance' => 0, 'low_balance_threshold' => 0, 'currency' => 'INR']
        );
    }

    public function test_credit_increases_balance_and_writes_ledger(): void
    {
        $txn = $this->service->credit($this->school, 100.00, CommsCreditTransaction::REF_TOPUP_ORDER, 1);

        $this->assertSame('credit', $txn->type);
        $this->assertEquals(100.00, (float) $txn->balance_after);
        $this->assertEquals(100.00, (float) $this->service->getOrCreateWallet($this->school)->balance);
    }

    public function test_rate_lookup_uses_category_then_channel_fallback(): void
    {
        $this->assertEquals(0.85, $this->service->rateFor('whatsapp', 'utility'));
        // Unknown category falls back to the per-channel (category = null) rate.
        $this->assertEquals(1.10, $this->service->rateFor('whatsapp', 'no_such_category'));
        $this->assertEquals(0.20, $this->service->rateFor('sms', 'transactional'));
    }

    public function test_debit_charges_rate_and_writes_balance_after(): void
    {
        $this->service->credit($this->school, 10.00, CommsCreditTransaction::REF_TOPUP_ORDER, 1);

        $debit = $this->service->debit($this->school, 'whatsapp', 'utility', CommsCreditTransaction::REF_DELIVERABILITY, 5001);

        $this->assertNotNull($debit);
        $this->assertSame('debit', $debit->type);
        $this->assertEquals(0.85, (float) $debit->amount);
        $this->assertEquals(9.15, (float) $debit->balance_after);
    }

    public function test_debit_blocked_when_balance_below_rate(): void
    {
        // Balance 0.50 < whatsapp/utility rate 0.85.
        $this->service->credit($this->school, 0.50, CommsCreditTransaction::REF_TOPUP_ORDER, 1);

        $debit = $this->service->debit($this->school, 'whatsapp', 'utility', CommsCreditTransaction::REF_DELIVERABILITY, 5002);

        $this->assertNull($debit);
        $this->assertEquals(0.50, (float) $this->service->getOrCreateWallet($this->school)->balance);
    }

    public function test_debit_is_idempotent_on_same_deliverability_ref(): void
    {
        $this->service->credit($this->school, 10.00, CommsCreditTransaction::REF_TOPUP_ORDER, 1);

        $first  = $this->service->debit($this->school, 'whatsapp', 'utility', CommsCreditTransaction::REF_DELIVERABILITY, 7777);
        $second = $this->service->debit($this->school, 'whatsapp', 'utility', CommsCreditTransaction::REF_DELIVERABILITY, 7777);

        $this->assertEquals($first->id, $second->id, 'Re-running the same deliverability ref must not create a second debit.');
        $this->assertEquals(9.15, (float) $this->service->getOrCreateWallet($this->school)->balance, 'Balance must only be charged once.');
        $this->assertSame(1, CommsCreditTransaction::where('school_id', $this->school->id)
            ->where('type', 'debit')->where('reference_id', 7777)->count());
    }

    public function test_refund_restores_balance_and_is_idempotent(): void
    {
        $this->service->credit($this->school, 10.00, CommsCreditTransaction::REF_TOPUP_ORDER, 1);
        $debit = $this->service->debit($this->school, 'sms', 'transactional', CommsCreditTransaction::REF_DELIVERABILITY, 8888);
        $this->assertEquals(9.80, (float) $this->service->getOrCreateWallet($this->school)->balance);

        $r1 = $this->service->refund($this->school, $debit);
        $r2 = $this->service->refund($this->school, $debit); // second refund must be a no-op

        $this->assertEquals($r1->id, $r2->id);
        $this->assertEquals(10.00, (float) $this->service->getOrCreateWallet($this->school)->balance, 'Refund restores exactly one debit.');
    }

    public function test_sequential_debits_never_oversell(): void
    {
        // Fund exactly two whatsapp/utility messages (2 × 0.85 = 1.70).
        $this->service->credit($this->school, 1.70, CommsCreditTransaction::REF_TOPUP_ORDER, 1);

        $results = [];
        for ($i = 1; $i <= 3; $i++) {
            $results[] = $this->service->debit($this->school, 'whatsapp', 'utility', CommsCreditTransaction::REF_DELIVERABILITY, 9000 + $i);
        }

        $charged = array_filter($results);
        $this->assertCount(2, $charged, 'Only two of three sends are affordable.');
        $this->assertNull($results[2], 'Third send is blocked.');

        $balance = (float) $this->service->getOrCreateWallet($this->school)->balance;
        $this->assertEquals(0.0, $balance);
        $this->assertGreaterThanOrEqual(0.0, $balance, 'Balance must never go negative.');
    }
}

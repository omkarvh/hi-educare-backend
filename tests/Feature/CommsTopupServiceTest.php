<?php

namespace Tests\Feature;

use App\Models\CommsCreditTransaction;
use App\Models\CommsTopupOrder;
use App\Models\CommsWallet;
use App\Models\School;
use App\Services\Comms\CommsTopupService;
use App\Services\Comms\CommsWalletService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Covers the top-up crediting pipeline: a pending order, once credited, marks the
 * order paid and credits the wallet exactly once (idempotent), and rejects amount
 * mismatches. Runs against the dev DB inside a rolled-back transaction.
 */
class CommsTopupServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected CommsTopupService $topup;
    protected CommsWalletService $wallet;
    protected School $school;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->wallet = new CommsWalletService();
        $this->topup  = new CommsTopupService($this->wallet);
        $this->school = School::firstOrFail();

        CommsWallet::updateOrCreate(
            ['school_id' => $this->school->id],
            ['balance' => 0, 'low_balance_threshold' => 0, 'currency' => 'INR']
        );
    }

    private function makePendingOrder(float $amount): CommsTopupOrder
    {
        return $this->topup->createOrder($this->school, $amount, 'Razorpay', 'INR', 'ord_' . uniqid(), ['gateway_response' => []]);
    }

    public function test_credit_topup_marks_paid_and_credits_wallet(): void
    {
        $order = $this->makePendingOrder(500.00);

        $ok = $this->topup->creditTopup($order, 'pay_123', 'instant', null, 500.00);

        $this->assertTrue($ok);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->credited_at);
        $this->assertEquals(500.00, (float) $this->wallet->getOrCreateWallet($this->school)->balance);

        $ledger = CommsCreditTransaction::where('reference_type', CommsCreditTransaction::REF_TOPUP_ORDER)
            ->where('reference_id', $order->id)->where('type', 'credit')->first();
        $this->assertNotNull($ledger);
        $this->assertEquals(500.00, (float) $ledger->amount);
    }

    public function test_credit_topup_is_idempotent(): void
    {
        $order = $this->makePendingOrder(250.00);

        $this->topup->creditTopup($order, 'pay_a', 'instant', null, 250.00);
        $this->topup->creditTopup($order, 'pay_b', 'webhook', null, 250.00); // duplicate

        $this->assertEquals(250.00, (float) $this->wallet->getOrCreateWallet($this->school)->balance, 'Wallet must only be credited once.');
        $this->assertSame(1, CommsCreditTransaction::where('reference_type', CommsCreditTransaction::REF_TOPUP_ORDER)
            ->where('reference_id', $order->id)->where('type', 'credit')->count());
    }

    public function test_credit_topup_rejects_amount_mismatch(): void
    {
        $order = $this->makePendingOrder(500.00);

        $ok = $this->topup->creditTopup($order, 'pay_x', 'webhook', null, 100.00); // paid less than ordered

        $this->assertFalse($ok);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertEquals(0.0, (float) $this->wallet->getOrCreateWallet($this->school)->balance);
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\User;
use App\Models\Plan;
use App\Models\SubscriptionOrder;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;

class TestSubscriptionFlow extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:subscription-flow';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the subscription service flow systematically';

    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptionService)
    {
        $this->info("Starting Subscription Flow Test...");

        // 1. Setup Data
        $this->info("1. Setting up test data...");

        $plan = Plan::first();
        if (!$plan) {
            $this->error("No plans found. Please seed plans first.");
            return;
        }

        $school = School::create([
            'name' => 'Test School ' . time(),
            'email' => 'test_school_' . time() . '@example.com',
            'plan_id' => $plan->id,
            'status' => 'inactive',
            'subscription_ends_at' => now(),
        ]);

        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'admin_' . time() . '@example.com',
            'password' => bcrypt('password'),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
        ]);

        $this->info("   Created School ID: {$school->id}");
        $this->info("   Created User ID: {$user->id}");

        // 2. Create Order
        $this->info("2. Testing createOrder...");
        try {
            $billingCycle = 'monthly';
            $gatewayName = 'TestGateway';

            $order = $subscriptionService->createOrder($school, $plan, $billingCycle, $user, $gatewayName);

            $this->info("   Order Created. ID: {$order->id}, Amount: {$order->amount}, Status: {$order->status}");

            if ($order->status !== 'pending') {
                $this->error("   FAILED: Order status should be pending.");
            }
        } catch (\Exception $e) {
            $this->error("   FAILED: " . $e->getMessage());
            return;
        }

        // 3. Activate Subscription
        $this->info("3. Testing activateSubscription...");
        try {
            $paymentId = 'PAY_' . time();
            $verificationMethod = 'test_console';

            $result = $subscriptionService->activateSubscription($order, $paymentId, $verificationMethod, ['test' => 'data']);

            if ($result) {
                $this->info("   Activation method returned true.");
            } else {
                $this->error("   Activation method returned false.");
            }

            $order->refresh();
            $school->refresh();

            if ($order->status === 'paid' && $order->provider_payment_id === $paymentId) {
                $this->info("   SUCCESS: Order updated to paid.");
            } else {
                $this->error("   FAILED: Order status or payment ID incorrect.");
            }

            if ($school->status === 'active' && $school->subscription_ends_at->gt(now()->addDays(20))) {
                $this->info("   SUCCESS: School status active and subscription extended.");
            } else {
                $this->error("   FAILED: School status or subscription date incorrect. Status: {$school->status}, Expires: {$school->subscription_ends_at}");
            }

            $history = \App\Models\Subscription::where('school_id', $school->id)->latest()->first();
            if ($history && $history->status === 'active') {
                $this->info("   SUCCESS: Subscription history record created.");
            } else {
                $this->error("   FAILED: Subscription history missing.");
            }
        } catch (\Exception $e) {
            $this->error("   FAILED: " . $e->getMessage());
        }

        // Cleanup (Optional)
        // $school->delete();
        // $user->delete();
    }
}

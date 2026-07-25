<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\School;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
// use App\Mail\SubscriptionActivated; // create if needed

class SubscriptionService
{
    /**
     * Create a new subscription order.
     */
    public function createOrder(School $school, Plan $plan, string $billingCycle, User $user, string $gatewayName): SubscriptionOrder
    {
        $amount = ($billingCycle === 'monthly') ? $plan->price_monthly : $plan->price_yearly;

        // Ensure currency is set
        $currency = Setting::where('key', 'currency_code')->value('value') ?? 'USD';

        // Generate a temporary unique ID if the gateway specific one isn't ready immediately, 
        // though typically this is updated after gateway interaction.
        // For standard flow, the controller gets the provider_order_id first.

        // This method might be called AFTER getting the order ID from gateway
        // Or we can move gateway logic here. For now, let's keep it simple: data persistence.

        return SubscriptionOrder::create([
            'school_id' => $school->id,
            'plan_id' => $plan->id,
            'billing_cycle' => $billingCycle,
            'amount' => $amount,
            'currency' => $currency,
            'gateway_name' => $gatewayName,
            'status' => 'pending',
            'provider_order_id' => 'TEMP_' . uniqid(), // Placeholder, caller should update
        ]);
    }

    /**
     * Activate a subscription after successful payment.
     * This is the single source of truth for activation.
     */
    public function activateSubscription(SubscriptionOrder $order, string $paymentId, string $verificationMethod, ?array $payload = null, ?float $verifiedAmount = null): bool
    {
        if ($order->status === 'paid') {
            Log::info("Order {$order->id} is already paid. Skipping activation.");
            return true;
        }

        // SECURITY: Final layer check if amount is provided
        if ($verifiedAmount !== null && abs($order->amount - $verifiedAmount) > 0.01) {
            Log::critical("SECURITY ALERT: Subscription activation rejected due to amount mismatch. Order: {$order->id}, Expected: {$order->amount}, Paid: {$verifiedAmount}");
            return false;
        }

        try {
            DB::transaction(function () use ($order, $paymentId, $verificationMethod, $payload) {
                // 1. Update Order
                $order->update([
                    'status' => 'paid',
                    'provider_payment_id' => $paymentId,
                    'payload' => $payload,
                    'updated_at' => now(),
                ]);

                // 2. Calculate Dates
                $school = $order->school;

                // If there's an active future subscription, extend from there. Otherwise, start from now.
                $startDate = ($school->subscription_ends_at && $school->subscription_ends_at->isFuture())
                    ? $school->subscription_ends_at
                    : Carbon::now();

                $endDate = ($order->billing_cycle === 'monthly')
                    ? $startDate->copy()->addMonth()
                    : $startDate->copy()->addYear();

                // 3. Update School
                $school->update([
                    'plan_id' => $order->plan_id,
                    'subscription_ends_at' => $endDate,
                    'status' => 'active',
                ]);

                // 4. Create Subscription History
                Subscription::create([
                    'school_id' => $school->id,
                    'plan_id' => $order->plan_id,
                    'starts_at' => $startDate,
                    'ends_at' => $endDate,
                    'status' => 'active',
                    'provider_payment_id' => $paymentId,
                    'verification_method' => $verificationMethod,
                    'notes' => "Activated via {$order->gateway_name} ({$verificationMethod})",
                ]);

                Log::info("Subscription activated for School ID: {$school->id}, Order ID: {$order->id}");

                // 5. Notify the School Admin
                try {
                    $school->notify(new \App\Notifications\Subscription\SubscriptionActivatedNotification($school, $order));
                } catch (\Exception $e) {
                    Log::error("Failed to send subscription activation notification for School ID: {$school->id}: " . $e->getMessage());
                    // We don't throw here, activation was successful
                }
            });

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to activate subscription for Order {$order->id}: " . $e->getMessage());
            throw $e;
        }
    }
}

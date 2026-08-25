<?php

namespace App\Services\Comms;

use App\Models\CommsCreditTransaction;
use App\Models\CommsTopupOrder;
use App\Models\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Top-up pipeline for the Communication Wallet. Mirrors SubscriptionService: an
 * order is created `pending`, the school pays via an existing platform gateway,
 * and on confirmed payment creditTopup() is the single source of truth that marks
 * the order paid and credits the wallet (idempotent on already-paid).
 *
 * @see \App\Services\Comms\CommsWalletService
 */
class CommsTopupService
{
    /** Credited by a human (superadmin approval of an offline/QR transfer). */
    public const METHOD_MANUAL = 'manual';

    public function __construct(private CommsWalletService $wallet)
    {
    }

    /**
     * Persist a pending top-up order after the gateway order has been created.
     */
    public function createOrder(
        School $school,
        float $amount,
        string $gatewayName,
        string $currency,
        string $providerOrderId,
        ?array $payload = null
    ): CommsTopupOrder {
        return CommsTopupOrder::create([
            'school_id'         => $school->id,
            'amount'            => $amount,
            'currency'          => $currency,
            'gateway_name'      => $gatewayName,
            'provider_order_id' => $providerOrderId,
            'status'            => CommsTopupOrder::STATUS_PENDING,
            'payload'           => $payload,
        ]);
    }

    /**
     * Mark a top-up paid and credit the wallet. Single source of truth — safe to
     * call from both the instant-verify endpoint and the webhook; the order row is
     * locked and the paid-state re-checked so concurrent calls credit only once.
     *
     * @return bool true if credited (or already credited); false on amount mismatch.
     */
    public function creditTopup(CommsTopupOrder $order, string $paymentId, string $method, ?array $payload = null, ?float $verifiedAmount = null): bool
    {
        // SECURITY: $verifiedAmount must be what the GATEWAY says was paid.
        //
        // Callers used to pass $order->amount here, which made the comparison
        // below abs(X - X) — a check that could never fail. Anything that is not
        // an explicit human-approved credit must now prove the amount, or it is
        // refused outright rather than silently trusted.
        if ($verifiedAmount === null && $method !== self::METHOD_MANUAL) {
            Log::critical("SECURITY ALERT: Comms top-up rejected — no gateway-verified amount. Order: {$order->id}, Method: {$method}");
            return false;
        }

        if ($verifiedAmount !== null && abs((float) $order->amount - $verifiedAmount) > 0.01) {
            Log::critical("SECURITY ALERT: Comms top-up rejected — amount mismatch. Order: {$order->id}, Expected: {$order->amount}, Paid: {$verifiedAmount}");
            return false;
        }

        return DB::transaction(function () use ($order, $paymentId, $method, $payload) {
            // Lock + re-read to make crediting idempotent under concurrency.
            $locked = CommsTopupOrder::whereKey($order->id)->lockForUpdate()->first();

            if ($locked->status === CommsTopupOrder::STATUS_PAID) {
                Log::info("Comms top-up order {$locked->id} already paid. Skipping credit.");
                return true;
            }

            $locked->update([
                'status'              => CommsTopupOrder::STATUS_PAID,
                'provider_payment_id' => $paymentId,
                'payload'             => $payload ?? $locked->payload,
                'credited_at'         => now(),
            ]);

            $this->wallet->credit(
                $locked->school,
                (float) $locked->amount,
                CommsCreditTransaction::REF_TOPUP_ORDER,
                $locked->id,
                null,
                "Top-up via {$locked->gateway_name} ({$method})"
            );

            Log::info("Comms wallet credited for School ID: {$locked->school_id}, Order ID: {$locked->id}, Amount: {$locked->amount}");

            return true;
        });
    }
}

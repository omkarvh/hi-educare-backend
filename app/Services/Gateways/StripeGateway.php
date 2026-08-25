<?php

namespace App\Services\Gateways;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Webhook;
use Illuminate\Support\Facades\Log;

class StripeGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $webhookSecret;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Stripe',
            'region'       => 'Global',
            'flow'         => 'redirect',
            'webhook'      => ['signature_header' => 'Stripe-Signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://stripe.com/docs/webhooks',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Publishable Key (pk_live_…)', 'help' => 'Only needed for the mobile app card flow.', 'type' => 'text',     'scope' => 'live',    'required' => false],
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key (sk_live_…)',      'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Test Publishable Key (pk_test_…)', 'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key (sk_test_…)',      'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook Signing Secret (whsec_…)', 'help' => 'From Stripe Dashboard → Developers → Webhooks.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'In the Stripe Dashboard copy your Secret Key (sk_live_… or sk_test_…) into the matching mode below.',
                'Under Developers → Webhooks add an endpoint for the Webhook URL shown below, subscribe to "checkout.session.completed", and copy the Signing Secret (whsec_…) into the Webhook Secret field.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        // Stripe's main secret key (sk_live_... or sk_test_...)
        $this->secretKey = $credentials['key_secret'];
        $this->webhookSecret = $credentials['webhook_secret'] ?? '';
        Stripe::setApiKey($this->secretKey);
    }

    /**
     * Stripe's flow uses a Checkout Session, not a separate "Order" API call.
     * We will create a session and return its details.
     */
    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        // 1. Create Checkout Session (for Web fallback)
        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => strtolower($currency),
                    'product_data' => [
                        'name' => $notes['description'] ?? 'School Fee Payment',
                    ],
                    'unit_amount' => $amount * 100,
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'metadata' => array_merge($notes, ['internal_receipt_id' => $receipt]),
            'success_url' => (isset($notes['type']) && $notes['type'] === 'fee_payment')
                ? route('parent.fees.success')
                : route('school.subscription.success'),
            'cancel_url' => (isset($notes['type']) && $notes['type'] === 'fee_payment')
                ? route('parent.fees.index')
                : route('school.subscription.index'),
        ]);

        // 2. Create PaymentIntent (for Native SDK)
        $paymentIntent = \Stripe\PaymentIntent::create([
            'amount' => $amount * 100,
            'currency' => strtolower($currency),
            'metadata' => array_merge($notes, ['internal_receipt_id' => $receipt]),
            'payment_method_types' => ['card'],
        ]);

        return [
            'provider' => 'Stripe',
            'checkout_url' => $session->url,
            'order_id' => $paymentIntent->id, // Use PI ID for consistency with native SDK
            'client_secret' => $paymentIntent->client_secret,
            'session_id' => $session->id,
        ];
    }

    /**
     * Verifies the signature of an incoming Stripe webhook.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        try {
            // This will throw an exception on a signature mismatch
            Webhook::constructEvent(
                $payload,
                $signature,
                $this->webhookSecret
            );
            return true;
        } catch (\UnexpectedValueException $e) {
            Log::error('Stripe Webhook Error: Invalid payload.', ['exception' => $e->getMessage()]);
            return false;
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            Log::error('Stripe Webhook Error: Invalid signature.', ['exception' => $e->getMessage()]);
            return false;
        }
    }

    public function checkOrderStatus(string $orderId): string
    {
        try {
            $session = Session::retrieve($orderId);
            if ($session->payment_status === 'paid') {
                return 'paid';
            }
            return 'pending';
        } catch (\Exception $e) {
            Log::error("Stripe Status Check Failed for {$orderId}: " . $e->getMessage());
            return 'failed';
        }
    }

    public function verifyPayment(array $paymentData): bool
    {
        // For Stripe, we verify by checking the PaymentIntent status
        $paymentIntentId = $paymentData['session_id'] ?? $paymentData['order_id'] ?? $paymentData['payment_id'] ?? null;
        if (!$paymentIntentId) return false;

        try {
            // Try as PaymentIntent first (pi_xxx), then as Checkout Session (cs_xxx)
            if (str_starts_with($paymentIntentId, 'pi_')) {
                $intent = \Stripe\PaymentIntent::retrieve($paymentIntentId);
                if ($intent->status === 'succeeded') {
                    Log::debug("Stripe PaymentIntent Verified, Amount: " . ($intent->amount / 100));
                    return true;
                }
            } else {
                $session = Session::retrieve($paymentIntentId);
                if ($session->payment_status === 'paid') {
                    Log::debug("Stripe Session Verified, Amount: " . ($session->amount_total / 100));
                    return true;
                }
            }
        } catch (\Exception $e) {
            Log::error("Stripe Verification Failed for {$paymentIntentId}: " . $e->getMessage());
        }

        return false;
    }

    /** Verification is a server-to-server retrieve, so the proof cannot be forged. */
    public static function supportsInstantVerify(): bool
    {
        return true;
    }

    public function paymentOrderId(array $paymentData): ?string
    {
        return $paymentData['session_id'] ?? $paymentData['order_id'] ?? $paymentData['payment_id'] ?? null;
    }

    /**
     * The amount Stripe actually collected, in major units. verifyPayment() was
     * already logging this figure and then throwing it away.
     */
    public function fetchPaidAmount(array $paymentData): ?float
    {
        $paymentIntentId = $paymentData['session_id'] ?? $paymentData['order_id'] ?? $paymentData['payment_id'] ?? null;
        if (!$paymentIntentId) {
            return null;
        }

        try {
            if (str_starts_with($paymentIntentId, 'pi_')) {
                $intent = \Stripe\PaymentIntent::retrieve($paymentIntentId);
                if ($intent->status === 'succeeded') {
                    return ((float) $intent->amount) / 100;
                }
            } else {
                $session = Session::retrieve($paymentIntentId);
                if ($session->payment_status === 'paid') {
                    return ((float) $session->amount_total) / 100;
                }
            }
        } catch (\Exception $e) {
            Log::error("Stripe fetchPaidAmount failed for {$paymentIntentId}: " . $e->getMessage());
        }

        return null;
    }
}

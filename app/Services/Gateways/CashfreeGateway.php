<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CashfreeGateway extends AbstractGateway
{
    protected string $appId;
    protected string $secretKey;
    protected string $webhookSecret;
    protected bool $isProduction;

    private const SANDBOX_BASE_URL = 'https://sandbox.cashfree.com/pg';
    private const PROD_BASE_URL = 'https://api.cashfree.com/pg';
    private const API_VERSION = '2025-01-01';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Cashfree',
            'region'       => 'India',
            'flow'         => 'js_modal',
            'currencies'   => ['INR'],
            'countries'    => ['IN'],
            'checkout_script' => 'https://sdk.cashfree.com/js/v3/cashfree.js',
            'webhook'      => ['signature_header' => 'x-cashfree-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://www.cashfree.com/docs/payments/online/webhooks',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live App ID',        'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key',    'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Test App ID',        'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key',    'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook Secret',     'help' => 'From Cashfree Dashboard → Developers → Webhooks.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'In the Cashfree Dashboard copy your App ID and Secret Key into the matching mode below.',
                'Under Developers → Webhooks add the Webhook URL shown below and copy the webhook secret into the Webhook Secret field.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->appId = $credentials['key_id'] ?? '';
        $this->secretKey = $credentials['key_secret'] ?? '';
        $this->webhookSecret = $credentials['webhook_secret'] ?? '';

        if (empty($this->appId) || empty($this->secretKey)) {
            throw new \Exception('Cashfree credentials (App ID and Secret Key) are missing.');
        }

        // Determine environment from the App ID pattern
        $this->isProduction = !str_contains(strtolower($this->appId), 'test');
    }

    /**
     * Get the Cashfree API base URL based on environment.
     */
    private function getBaseUrl(): string
    {
        return $this->isProduction ? self::PROD_BASE_URL : self::SANDBOX_BASE_URL;
    }

    /**
     * Get common HTTP headers for Cashfree API calls.
     */
    private function getHeaders(): array
    {
        return [
            'x-client-id' => $this->appId,
            'x-client-secret' => $this->secretKey,
            'x-api-version' => self::API_VERSION,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Create an order via Cashfree's Create Order API.
     * Returns order_id and payment_session_id for the SDK/checkout.
     */
    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $orderId = $receipt;
        $customerEmail = $notes['email'] ?? 'parent@school.com';
        $customerPhone = $notes['phone'] ?? '9999999999';
        $customerName = $notes['firstname'] ?? 'Parent';

        // Where Cashfree sends the browser back to. Redirect-style methods (UPI
        // intent, net banking) leave the page, so this must belong to whatever
        // started the payment — a wallet top-up landing on the subscription
        // success page would silently look like a failure.
        $returnUrl = $notes['return_url']
            ?? ((isset($notes['type']) && $notes['type'] === 'fee_payment')
                ? route('parent.fees.payment.cashfree.callback', ['order_id' => '{order_id}'])
                : route('school.subscription.success'));

        $payload = [
            'order_id' => $orderId,
            'order_amount' => round($amount, 2),
            'order_currency' => strtoupper($currency),
            'customer_details' => [
                'customer_id' => 'STUDENT_' . ($notes['student_fee_id'] ?? time()),
                'customer_email' => $customerEmail,
                'customer_phone' => $customerPhone,
                'customer_name' => $customerName,
            ],
            'order_meta' => [
                'return_url' => $returnUrl,
                'notify_url' => url('/school/webhooks/cashfree'),
            ],
            'order_note' => $notes['description'] ?? 'School Fee Payment',
            'order_tags' => [
                'type' => $notes['type'] ?? 'fee_payment',
                'student_fee_id' => (string) ($notes['student_fee_id'] ?? ''),
                'school_id' => (string) ($notes['school_id'] ?? ''),
            ],
        ];

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->post($this->getBaseUrl() . '/orders', $payload);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'provider' => 'Cashfree',
                    'order_id' => $data['order_id'],
                    'amount' => (int) ($amount * 100),
                    'currency' => strtoupper($currency),
                    'payment_session_id' => $data['payment_session_id'],
                    'checkout_url' => null, // Native SDK uses payment_session_id
                    'cf_order_id' => $data['cf_order_id'] ?? null,
                    'is_production' => $this->isProduction,
                ];
            }

            $errorBody = $response->json();
            $errorMessage = $errorBody['message'] ?? $response->body();
            Log::error("Cashfree Order Creation Failed: {$errorMessage}", ['response' => $response->body()]);
            throw new \Exception("Cashfree order creation failed: {$errorMessage}");
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'Cashfree order creation failed')) {
                throw $e;
            }
            Log::error("Cashfree API Error: " . $e->getMessage());
            throw new \Exception('Could not connect to Cashfree payment gateway.');
        }
    }

    /**
     * Verify webhook signature using Cashfree's timestamp-based HMAC.
     * Cashfree sends signature in 'x-cashfree-signature' header.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (empty($this->webhookSecret) || empty($signature)) {
            Log::warning('Cashfree webhook verification skipped: missing secret or signature.');
            return !empty($this->webhookSecret) ? false : true;
        }

        try {
            // Cashfree computes HMAC-SHA256 on the raw POST body with the webhook secret
            $computedSignature = base64_encode(
                hash_hmac('sha256', $payload, $this->webhookSecret, true)
            );

            return hash_equals($computedSignature, $signature);
        } catch (\Exception $e) {
            Log::error('Cashfree Webhook Signature Verification Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify payment status by fetching order details from Cashfree API.
     */
    public function verifyPayment(array $paymentData): bool
    {
        $orderId = $paymentData['order_id'] ?? $paymentData['cf_order_id'] ?? null;

        if (!$orderId) {
            Log::error('Cashfree Verify: No order_id provided.');
            return false;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get($this->getBaseUrl() . '/orders/' . $orderId);

            if ($response->successful()) {
                $data = $response->json();
                $status = $data['order_status'] ?? '';

                if ($status === 'PAID') {
                    Log::info("Cashfree Payment Verified for order: {$orderId}, amount: " . ($data['order_amount'] ?? 'N/A'));
                    return true;
                }

                Log::info("Cashfree order {$orderId} status is: {$status}");
                return false;
            }

            Log::error("Cashfree Verification API Failed: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("Cashfree API Error during verification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * verifyPayment() is a server-to-server order fetch against Cashfree, so the
     * browser cannot fake it — this gateway may settle an instant verify.
     */
    public static function supportsInstantVerify(): bool
    {
        return true;
    }

    public function paymentOrderId(array $paymentData): ?string
    {
        return $paymentData['order_id'] ?? $paymentData['cf_order_id'] ?? null;
    }

    /**
     * What Cashfree says it collected, in major units. verifyPayment() already
     * reads order_amount off this same response and only logs it.
     */
    public function fetchPaidAmount(array $paymentData): ?float
    {
        $orderId = $paymentData['order_id'] ?? $paymentData['cf_order_id'] ?? null;
        if (!$orderId) {
            return null;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get($this->getBaseUrl() . '/orders/' . $orderId);

            if ($response->successful()) {
                $data = $response->json();
                if (($data['order_status'] ?? '') === 'PAID' && isset($data['order_amount'])) {
                    return (float) $data['order_amount'];
                }
            }
        } catch (\Exception $e) {
            Log::error("Cashfree fetchPaidAmount failed for {$orderId}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Check order status — alias for verifyPayment for consistency.
     */
    public function checkOrderStatus(string $orderId): string
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get($this->getBaseUrl() . '/orders/' . $orderId);

            if ($response->successful()) {
                $data = $response->json();
                $status = $data['order_status'] ?? 'UNKNOWN';

                return match ($status) {
                    'PAID' => 'paid',
                    'ACTIVE' => 'pending',
                    'EXPIRED' => 'failed',
                    default => 'pending',
                };
            }

            return 'failed';
        } catch (\Exception $e) {
            Log::error("Cashfree Status Check Failed for {$orderId}: " . $e->getMessage());
            return 'failed';
        }
    }
}

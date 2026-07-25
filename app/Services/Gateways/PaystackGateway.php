<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Paystack (Nigeria, Ghana, South Africa, Kenya, …).
 *
 * This class is intentionally the "reference implementation" that proves a new
 * gateway needs nothing but ONE file + one seed row: it declares its schema,
 * initiates a redirect checkout, verifies the webhook HMAC, and normalizes the
 * webhook event — with zero edits to GatewayManager, WebhookController or the
 * settings forms.
 */
class PaystackGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $baseUrl = 'https://api.paystack.co';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Paystack',
            'region'       => 'Africa',
            'flow'         => 'redirect',
            'currencies'   => ['NGN', 'GHS', 'ZAR', 'KES', 'USD'],
            'countries'    => ['NG', 'GH', 'ZA', 'KE'],
            'webhook'      => ['signature_header' => 'x-paystack-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://paystack.com/docs/payments/webhooks/',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Public Key (pk_live_…)', 'help' => 'Optional — used by the mobile app inline flow.', 'type' => 'text', 'scope' => 'live', 'required' => false],
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key (sk_live_…)', 'help' => '', 'type' => 'password', 'scope' => 'live', 'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Test Public Key (pk_test_…)', 'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key (sk_test_…)', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'In the Paystack Dashboard → Settings → API Keys & Webhooks, copy your Secret Key into the matching mode below.',
                'Set the Webhook URL (shown below) in that same section — Paystack signs webhooks with your Secret Key automatically.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey = trim((string) ($credentials['key_secret'] ?? ''));

        if ($this->secretKey === '') {
            throw new \Exception('Paystack Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $callbackUrl = (isset($notes['type']) && $notes['type'] === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/transaction/initialize', [
                'email'        => $notes['email'] ?? 'parent@school.com',
                'amount'       => (int) round($amount * 100), // lowest currency unit
                'currency'     => strtoupper($currency),
                'reference'    => $receipt,
                'callback_url' => $callbackUrl,
                'metadata'     => $notes,
            ]);

        if ($response->successful() && $response->json('status') === true) {
            $data = $response->json('data');
            return [
                'provider'     => 'Paystack',
                'order_id'     => $data['reference'] ?? $receipt,
                'checkout_url' => $data['authorization_url'],
            ];
        }

        Log::error('Paystack init failed: ' . $response->body());
        throw new \Exception('Could not initiate Paystack payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }
        $computed = hash_hmac('sha512', $payload, $this->secretKey);
        return hash_equals($computed, $signature);
    }

    public function verificationPayload(Request $request): array
    {
        return ['reference' => $request->input('order_id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $reference = $paymentData['reference'] ?? $paymentData['order_id'] ?? null;
        if (!$reference) {
            return false;
        }

        try {
            $response = Http::withToken($this->secretKey)
                ->get($this->baseUrl . '/transaction/verify/' . rawurlencode($reference));

            return $response->successful()
                && $response->json('status') === true
                && ($response->json('data.status') ?? '') === 'success';
        } catch (\Throwable $e) {
            Log::error("Paystack verify failed for {$reference}: " . $e->getMessage());
            return false;
        }
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if (($payload['event'] ?? '') !== 'charge.success') {
            return null;
        }

        $data = $payload['data'] ?? [];
        $meta = $data['metadata'] ?? [];
        $type = $meta['type'] ?? 'fee_payment';

        return [
            'purpose'    => in_array($type, ['subscription', 'comms_topup'], true) ? $type : 'fee_payment',
            'order_id'   => $data['reference'] ?? null,
            'payment_id' => (string) ($data['id'] ?? $data['reference'] ?? ''),
            'amount'     => isset($data['amount']) ? ((float) $data['amount']) / 100 : null,
            'currency'   => $data['currency'] ?? null,
            'status'     => ($data['status'] ?? '') === 'success' ? 'success' : 'failed',
            'meta'       => $meta,
        ];
    }
}

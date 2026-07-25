<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Moyasar (Saudi Arabia — mada, Visa, Mastercard, Apple Pay, STC Pay).
 *
 * We create an Invoice and redirect to its url. The webhook is authenticated by
 * the shared secret_token we configured on the Moyasar webhook (compared in
 * normalizeWebhook()). Amounts are in halalas (minor unit).
 */
class MoyasarGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $webhookToken;
    protected string $baseUrl = 'https://api.moyasar.com/v1';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Moyasar',
            'region'       => 'Saudi Arabia',
            'flow'         => 'redirect',
            'currencies'   => ['SAR', 'USD', 'AED', 'KWD', 'EGP'],
            'countries'    => ['SA'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // authenticated by secret_token in the body
            'docs_url'     => 'https://docs.moyasar.com/invoices',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key (sk_live_…)', 'help' => 'Moyasar Dashboard → Settings → API keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key (sk_test_…)', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_token',      'label' => 'Webhook Secret Token', 'help' => 'The Secret Token you set when creating the Moyasar webhook.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Secret Key from Moyasar → Settings → API keys into the matching mode below.',
                'Create a webhook (event: payment_paid) pointing at the URL below and set a Secret Token; paste that token here.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey    = trim((string) ($credentials['key_secret'] ?? ''));
        $this->webhookToken = (string) ($credentials['webhook_token'] ?? '');
        if ($this->secretKey === '') {
            throw new \Exception('Moyasar Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $successUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withBasicAuth($this->secretKey, '')
            ->post($this->baseUrl . '/invoices', [
                'amount'      => (int) round($amount * 100), // halalas
                'currency'    => strtoupper($currency),
                'description' => $notes['title'] ?? ('School Fee ' . $receipt),
                'success_url' => $successUrl,
                'back_url'    => route('parent.fees.index'),
                'metadata'    => array_merge($notes, ['receipt' => $receipt]),
            ]);

        if ($response->successful() && $response->json('url')) {
            return [
                'provider'     => 'Moyasar',
                'order_id'     => $response->json('id'), // invoice id echoed on the webhook
                'checkout_url' => $response->json('url'),
            ];
        }

        Log::error('Moyasar invoice failed: ' . $response->body());
        throw new \Exception('Could not initiate Moyasar payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if ($this->webhookToken !== '' && !hash_equals($this->webhookToken, (string) ($payload['secret_token'] ?? ''))) {
            Log::warning('Moyasar webhook: secret_token mismatch.');
            return null;
        }
        if (($payload['type'] ?? '') !== 'payment_paid') {
            return null;
        }

        $data = $payload['data'] ?? [];
        if (($data['status'] ?? '') !== 'paid') {
            return null;
        }
        $meta = $data['metadata'] ?? [];

        return [
            'purpose'    => 'fee_payment',
            // We stored the invoice id as order_id at checkout, so match on it first.
            'order_id'   => $data['invoice_id'] ?? $meta['receipt'] ?? null,
            'payment_id' => (string) ($data['id'] ?? ''),
            'amount'     => isset($data['amount']) ? ((float) $data['amount']) / 100 : null,
            'currency'   => $data['currency'] ?? 'SAR',
            'status'     => 'success',
            'meta'       => (array) $meta,
        ];
    }
}

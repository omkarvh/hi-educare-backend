<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mollie (Europe) — hosted checkout → `redirect` flow.
 *
 * Mollie uses a single API key whose prefix (`test_` / `live_`) selects the
 * environment, so we map the per-mode secret to that one key. Mollie's webhook
 * posts only the payment `id`; there is no signature, so we confirm by fetching
 * the payment (verify strategy = none, done inside normalizeWebhook()).
 */
class MollieGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $baseUrl = 'https://api.mollie.com/v2';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Mollie',
            'region'       => 'Europe',
            'flow'         => 'redirect',
            'currencies'   => ['EUR', 'GBP', 'USD', 'CHF', 'PLN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://docs.mollie.com/reference/v2/payments-api/create-payment',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live API Key (live_…)', 'help' => 'Mollie Dashboard → Developers → API keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Test API Key (test_…)', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Live and/or Test API key from Mollie → Developers → API keys.',
                'No webhook secret is needed — we confirm each payment directly with Mollie using the webhook URL below.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey = trim((string) ($credentials['key_secret'] ?? ''));
        if ($this->apiKey === '') {
            throw new \Exception('Mollie API Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($this->apiKey)
            ->post($this->baseUrl . '/payments', [
                'amount'      => [
                    'currency' => strtoupper($currency),
                    'value'    => number_format($amount, 2, '.', ''),
                ],
                'description' => $notes['title'] ?? ('School Fee ' . $receipt),
                'redirectUrl' => $redirectUrl,
                'webhookUrl'  => route('webhooks.handle', ['provider' => 'mollie']),
                'metadata'    => array_merge($notes, ['receipt' => $receipt]),
            ]);

        if ($response->successful() && $response->json('id')) {
            return [
                'provider'     => 'Mollie',
                'order_id'     => $response->json('id'), // Mollie payment id (tr_...) — matches webhook + metadata
                'checkout_url' => $response->json('_links.checkout.href'),
            ];
        }

        Log::error('Mollie create payment failed: ' . $response->body());
        throw new \Exception('Could not initiate Mollie payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['id' => $request->input('order_id') ?? $request->input('id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $id = $paymentData['id'] ?? null;
        $payment = $id ? $this->fetch($id) : null;
        return $payment !== null && ($payment['status'] ?? '') === 'paid';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        // Mollie posts `id=tr_xxx`; fetch to learn the real status.
        $id = $payload['id'] ?? null;
        if (!$id) {
            return null;
        }
        $payment = $this->fetch($id);
        if (!$payment || ($payment['status'] ?? '') !== 'paid') {
            return null;
        }

        $meta = $payment['metadata'] ?? [];
        $type = $meta['type'] ?? 'fee_payment';

        return [
            'purpose'    => in_array($type, ['subscription', 'comms_topup'], true) ? $type : 'fee_payment',
            'order_id'   => $payment['id'] ?? null,
            'payment_id' => (string) ($payment['id'] ?? ''),
            'amount'     => isset($payment['amount']['value']) ? (float) $payment['amount']['value'] : null,
            'currency'   => $payment['amount']['currency'] ?? null,
            'status'     => 'success',
            'meta'       => (array) $meta,
        ];
    }

    protected function fetch(string $id): ?array
    {
        try {
            $response = Http::withToken($this->apiKey)->get($this->baseUrl . '/payments/' . rawurlencode($id));
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("Mollie fetch failed for {$id}: " . $e->getMessage());
            return null;
        }
    }
}

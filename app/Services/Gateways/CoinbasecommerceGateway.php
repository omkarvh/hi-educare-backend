<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Coinbase Commerce (crypto, global — BTC, ETH, USDC, and more).
 *
 * We create a fixed-price charge and redirect to its hosted_url. Webhooks are
 * signed with an HMAC-SHA256 hex digest of the raw body in the
 * X-CC-Webhook-Signature header (WebhookController's built-in HMAC path).
 * Coinbase Commerce has no separate sandbox, so the API key is shared.
 */
class CoinbasecommerceGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $webhookSecret;
    protected string $baseUrl = 'https://api.commerce.coinbase.com';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Coinbase Commerce',
            'region'       => 'Global (Crypto)',
            'flow'         => 'redirect',
            'currencies'   => ['USD','EUR','GBP'],
            'webhook'      => ['signature_header' => 'x-cc-webhook-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://docs.cloud.coinbase.com/commerce/docs/webhooks',
            'fields'       => [
                ['key' => 'api_key',        'label' => 'API Key',            'help' => 'Coinbase Commerce → Settings → API keys.', 'type' => 'password', 'scope' => 'shared', 'required' => true],
                ['key' => 'webhook_secret', 'label' => 'Webhook Shared Secret','help' => 'Coinbase Commerce → Settings → Webhook subscriptions → Shared Secret.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your API Key from Coinbase Commerce → Settings → API keys.',
                'Copy the Webhook Shared Secret so we can verify webhooks.',
                'Add the webhook URL shown below in Coinbase Commerce → Settings → Webhook subscriptions.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey        = trim((string) ($credentials['api_key'] ?? ''));
        $this->webhookSecret = (string) ($credentials['webhook_secret'] ?? '');
        if ($this->apiKey === '') {
            throw new \Exception('Coinbase Commerce API Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withHeaders([
            'X-CC-Api-Key' => $this->apiKey,
            'X-CC-Version' => '2018-03-22',
        ])->post($this->baseUrl . '/charges', [
            'name'         => $notes['title'] ?? 'School Fee Payment',
            'description'  => 'Fee payment ' . $receipt,
            'pricing_type' => 'fixed_price',
            'local_price'  => ['amount' => number_format($amount, 2, '.', ''), 'currency' => strtoupper($currency)],
            'metadata'     => array_merge($notes, ['receipt' => $receipt]),
            'redirect_url' => $redirectUrl,
            'cancel_url'   => route('parent.fees.index'),
        ]);

        if ($response->successful() && $response->json('data.hosted_url')) {
            return [
                'provider'     => 'Coinbase Commerce',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('data.hosted_url'),
            ];
        }

        Log::error('Coinbase Commerce charge failed: ' . $response->body());
        throw new \Exception('Could not initiate Coinbase Commerce payment.');
    }

    /** HMAC-SHA256 hex of the raw body keyed by the webhook shared secret. */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->webhookSecret === '' || $signature === '') {
            return false;
        }
        $computed = hash_hmac('sha256', $payload, $this->webhookSecret);
        return hash_equals($computed, $signature);
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $type = $payload['event']['type'] ?? '';
        if (!in_array($type, ['charge:confirmed', 'charge:resolved'], true)) {
            return null;
        }

        $charge = $payload['event']['data'] ?? [];
        $meta   = $charge['metadata'] ?? [];
        $mtype  = $meta['type'] ?? 'fee_payment';
        $local  = $charge['pricing']['local'] ?? [];

        return [
            'purpose'    => in_array($mtype, ['subscription', 'comms_topup'], true) ? $mtype : 'fee_payment',
            'order_id'   => $meta['receipt'] ?? null,
            'payment_id' => (string) ($charge['id'] ?? $charge['code'] ?? ''),
            'amount'     => isset($local['amount']) ? (float) $local['amount'] : null,
            'currency'   => $local['currency'] ?? null,
            'status'     => 'success',
            'meta'       => (array) $meta,
        ];
    }
}

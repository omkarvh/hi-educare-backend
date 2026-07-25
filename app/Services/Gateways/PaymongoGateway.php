<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PayMongo (Philippines — cards, GCash, Maya, GrabPay).
 *
 * We create a Checkout Session and redirect to its checkout_url. Webhooks are
 * signed via the Paymongo-Signature header ("t=…,te=…,li=…"): HMAC-SHA256 of
 * "timestamp.rawBody" keyed by the webhook secret — verified through the
 * WebhookController's built-in HMAC path. Amounts are in centavos.
 */
class PaymongoGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $webhookSecret;
    protected bool $isLive;
    protected string $baseUrl = 'https://api.paymongo.com/v1';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'PayMongo',
            'region'       => 'Philippines',
            'flow'         => 'redirect',
            'currencies'   => ['PHP'],
            'countries'    => ['PH'],
            'webhook'      => ['signature_header' => 'paymongo-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://developers.paymongo.com/reference/checkout-session-resource',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key (sk_live_…)', 'help' => 'PayMongo Dashboard → Developers → API Keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key (sk_test_…)', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook Signing Secret (whsk_…)', 'help' => 'From the webhook you create via the PayMongo API.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Secret Key from PayMongo → Developers → API Keys into the matching mode below.',
                'Create a webhook (events: checkout_session.payment.paid) pointing at the URL below and copy its signing secret.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey     = trim((string) ($credentials['key_secret'] ?? ''));
        $this->webhookSecret = (string) ($credentials['webhook_secret'] ?? '');
        $this->isLive        = ($credentials['_mode'] ?? 'sandbox') === 'live';
        if ($this->secretKey === '') {
            throw new \Exception('PayMongo Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $successUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withBasicAuth($this->secretKey, '')
            ->post($this->baseUrl . '/checkout_sessions', [
                'data' => ['attributes' => [
                    'line_items' => [[
                        'name'     => $notes['title'] ?? 'School Fee Payment',
                        'amount'   => (int) round($amount * 100), // centavos
                        'currency' => 'PHP',
                        'quantity' => 1,
                    ]],
                    'payment_method_types' => ['card', 'gcash', 'paymaya', 'grab_pay'],
                    'success_url'      => $successUrl,
                    'cancel_url'       => route('parent.fees.index'),
                    'reference_number' => $receipt,
                    'description'      => 'Fee payment ' . $receipt,
                ]],
            ]);

        if ($response->successful() && $response->json('data.attributes.checkout_url')) {
            return [
                'provider'     => 'PayMongo',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('data.attributes.checkout_url'),
            ];
        }

        Log::error('PayMongo checkout session failed: ' . $response->body());
        throw new \Exception('Could not initiate PayMongo payment.');
    }

    /** Paymongo-Signature: "t=ts,te=testHmac,li=liveHmac"; HMAC-SHA256 of "ts.rawBody". */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->webhookSecret === '' || $signature === '') {
            return false;
        }
        $parts = [];
        foreach (explode(',', $signature) as $piece) {
            [$k, $v] = array_pad(explode('=', trim($piece), 2), 2, '');
            $parts[$k] = $v;
        }
        $ts = $parts['t'] ?? '';
        $expected = $parts[$this->isLive ? 'li' : 'te'] ?? '';
        if ($ts === '' || $expected === '') {
            return false;
        }
        $computed = hash_hmac('sha256', $ts . '.' . $payload, $this->webhookSecret);
        return hash_equals($computed, $expected);
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $type = $payload['data']['attributes']['type'] ?? '';
        if ($type !== 'checkout_session.payment.paid') {
            return null;
        }

        $resource = $payload['data']['attributes']['data'] ?? [];
        $attrs    = $resource['attributes'] ?? [];
        $payment  = $attrs['payments'][0]['data'] ?? [];
        $pAttrs   = $payment['attributes'] ?? [];

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $attrs['reference_number'] ?? null,
            'payment_id' => (string) ($payment['id'] ?? ''),
            'amount'     => isset($pAttrs['amount']) ? ((float) $pAttrs['amount']) / 100 : null,
            'currency'   => $pAttrs['currency'] ?? 'PHP',
            'status'     => 'success',
            'meta'       => [],
        ];
    }
}

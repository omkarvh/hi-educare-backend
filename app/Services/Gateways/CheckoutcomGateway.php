<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checkout.com (Global, strong in MENA & Europe — cards, wallets, APMs).
 *
 * We create a Hosted Payments Page and redirect to _links.redirect.href.
 * Checkout.com signs each webhook with an HMAC-SHA256 `cko-signature` header
 * over the raw body, keyed by the webhook signature key — so this one uses the
 * WebhookController's built-in HMAC verification path (verify = hmac).
 * Amounts are in the currency's minor unit (e.g. cents).
 */
class CheckoutcomGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $webhookSecret;
    protected string $baseUrl;

    // Zero-decimal currencies where the amount is NOT multiplied by 100.
    protected const ZERO_DECIMAL = ['BIF','CLP','DJF','GNF','JPY','KMF','KRW','MGA','PYG','RWF','UGX','VND','VUV','XAF','XOF','XPF'];

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Checkout.com',
            'region'       => 'Global',
            'flow'         => 'redirect',
            'currencies'   => ['USD','EUR','GBP','AED','SAR','KWD','QAR'],
            'webhook'      => ['signature_header' => 'cko-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://www.checkout.com/docs/payments/accept-payments/get-started-with-hosted-payments-page',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key (sk_…)',  'help' => 'Checkout.com Dashboard → Developers → Keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_id',        'label' => 'Live Public Key (pk_…)',  'help' => 'Optional — mobile inline flow.', 'type' => 'text', 'scope' => 'live', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Secret Key (sk_sbox_…)', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Public Key (pk_sbox_…)', 'help' => '', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook Signature Key',   'help' => 'Checkout.com → Developers → Webhooks → signature key.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Secret Key from Checkout.com → Developers → Keys into the matching mode below.',
                'Copy the Webhook Signature Key so we can verify webhooks are genuine.',
                'Set the webhook URL shown below (event: payment_captured) in Checkout.com → Developers → Webhooks.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey     = trim((string) ($credentials['key_secret'] ?? ''));
        $this->webhookSecret = (string) ($credentials['webhook_secret'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://api.checkout.com'
            : 'https://api.sandbox.checkout.com';

        if ($this->secretKey === '') {
            throw new \Exception('Checkout.com Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $successUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/hosted-payments', [
                'amount'      => $this->toMinorUnit($amount, $currency),
                'currency'    => strtoupper($currency),
                'reference'   => $receipt,
                'description' => $notes['title'] ?? 'School Fee Payment',
                'customer'    => ['email' => $notes['email'] ?? 'parent@school.com', 'name' => $notes['buyer_name'] ?? 'Parent'],
                'success_url' => $successUrl,
                'failure_url' => route('parent.fees.index'),
                'cancel_url'  => route('parent.fees.index'),
                'metadata'    => $notes,
            ]);

        if ($response->successful() && $response->json('_links.redirect.href')) {
            return [
                'provider'     => 'Checkout.com',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('_links.redirect.href'),
            ];
        }

        Log::error('Checkout.com hosted-payments failed: ' . $response->body());
        throw new \Exception('Could not initiate Checkout.com payment.');
    }

    /** HMAC-SHA256 of the raw body keyed by the webhook signature key (cko-signature). */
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
        if (($payload['type'] ?? '') !== 'payment_captured') {
            return null;
        }

        $data = $payload['data'] ?? [];
        $meta = $data['metadata'] ?? [];
        $type = $meta['type'] ?? 'fee_payment';
        $currency = $data['currency'] ?? null;

        return [
            'purpose'    => in_array($type, ['subscription', 'comms_topup'], true) ? $type : 'fee_payment',
            'order_id'   => $data['reference'] ?? null,
            'payment_id' => (string) ($data['id'] ?? ''),
            'amount'     => isset($data['amount']) ? $this->fromMinorUnit((int) $data['amount'], $currency) : null,
            'currency'   => $currency,
            'status'     => 'success',
            'meta'       => (array) $meta,
        ];
    }

    protected function toMinorUnit(float $amount, string $currency): int
    {
        return in_array(strtoupper($currency), self::ZERO_DECIMAL, true)
            ? (int) round($amount)
            : (int) round($amount * 100);
    }

    protected function fromMinorUnit(int $amount, ?string $currency): float
    {
        return in_array(strtoupper((string) $currency), self::ZERO_DECIMAL, true)
            ? (float) $amount
            : $amount / 100;
    }
}

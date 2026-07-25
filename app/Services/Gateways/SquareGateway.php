<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Square (US, Canada, UK, Australia, Japan, Ireland).
 *
 * We create a Payment Link (quick_pay) and redirect to its URL. Square signs
 * each webhook with an HMAC-SHA256 over (notification_url + raw body) in the
 * x-square-hmacsha256-signature header — so this uses the WebhookController's
 * built-in HMAC path, with verifyWebhookSignature() prepending the URL.
 */
class SquareGateway extends AbstractGateway
{
    protected string $accessToken;
    protected string $locationId;
    protected string $signatureKey;
    protected string $baseUrl;

    protected const ZERO_DECIMAL = ['JPY','KRW','CLP','VND'];
    protected const API_VERSION = '2024-06-04';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Square',
            'region'       => 'US / Global',
            'flow'         => 'redirect',
            'currencies'   => ['USD','CAD','GBP','AUD','JPY','EUR'],
            'countries'    => ['US','CA','GB','AU','JP','IE'],
            'webhook'      => ['signature_header' => 'x-square-hmacsha256-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://developer.squareup.com/reference/square/checkout-api/create-payment-link',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Production Access Token', 'help' => 'Square Developer Dashboard → Credentials.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_id',        'label' => 'Production Location ID',  'help' => 'Square Dashboard → Locations.', 'type' => 'text', 'scope' => 'live', 'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Access Token',    'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Location ID',     'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook Signature Key',   'help' => 'Square → Webhooks → your subscription → Signature Key.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Access Token and Location ID from Square → Credentials/Locations into the matching mode below.',
                'Copy the Webhook Signature Key so we can verify webhooks (subscribe to payment.updated).',
                'Set the webhook URL shown below in Square → Webhooks.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->accessToken  = trim((string) ($credentials['key_secret'] ?? ''));
        $this->locationId   = trim((string) ($credentials['key_id'] ?? ''));
        $this->signatureKey = (string) ($credentials['webhook_secret'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://connect.squareup.com'
            : 'https://connect.squareupsandbox.com';

        if ($this->accessToken === '' || $this->locationId === '') {
            throw new \Exception('Square Access Token / Location ID is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($this->accessToken)
            ->withHeaders(['Square-Version' => self::API_VERSION])
            ->post($this->baseUrl . '/v2/online-checkout/payment-links', [
                'idempotency_key' => (string) Str::uuid(),
                'quick_pay' => [
                    'name'        => $notes['title'] ?? 'School Fee Payment',
                    'price_money' => ['amount' => $this->toMinorUnit($amount, $currency), 'currency' => strtoupper($currency)],
                    'location_id' => $this->locationId,
                ],
                'checkout_options' => ['redirect_url' => $redirectUrl],
                'payment_note'     => $receipt,
            ]);

        if ($response->successful() && $response->json('payment_link.url')) {
            return [
                'provider'     => 'Square',
                // Match on Square's order id — the payment.updated webhook carries it.
                'order_id'     => $response->json('payment_link.order_id') ?: $receipt,
                'checkout_url' => $response->json('payment_link.url'),
            ];
        }

        Log::error('Square payment-link failed: ' . $response->body());
        throw new \Exception('Could not initiate Square payment.');
    }

    /** HMAC-SHA256 (base64) over notificationUrl + raw body, keyed by the signature key. */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->signatureKey === '' || $signature === '') {
            return false;
        }
        $notificationUrl = route('webhooks.handle', ['provider' => 'square']);
        $computed = base64_encode(hash_hmac('sha256', $notificationUrl . $payload, $this->signatureKey, true));
        return hash_equals($computed, $signature);
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if (($payload['type'] ?? '') !== 'payment.updated') {
            return null;
        }
        $payment = $payload['data']['object']['payment'] ?? [];
        if (($payment['status'] ?? '') !== 'COMPLETED') {
            return null;
        }
        $currency = $payment['amount_money']['currency'] ?? null;

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payment['order_id'] ?? null,
            'payment_id' => (string) ($payment['id'] ?? ''),
            'amount'     => isset($payment['amount_money']['amount']) ? $this->fromMinorUnit((int) $payment['amount_money']['amount'], $currency) : null,
            'currency'   => $currency,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function toMinorUnit(float $amount, string $currency): int
    {
        return in_array(strtoupper($currency), self::ZERO_DECIMAL, true) ? (int) round($amount) : (int) round($amount * 100);
    }

    protected function fromMinorUnit(int $amount, ?string $currency): float
    {
        return in_array(strtoupper((string) $currency), self::ZERO_DECIMAL, true) ? (float) $amount : $amount / 100;
    }
}

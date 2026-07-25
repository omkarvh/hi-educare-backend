<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Paddle (global SaaS / Merchant-of-Record).
 *
 * Uses Paddle Classic's `generate_pay_link` because school fees are arbitrary
 * amounts (Paddle Billing's catalogue model needs pre-created prices). The link
 * we get back is a hosted checkout URL → a plain `redirect` flow. Our own
 * receipt id travels in `passthrough` and comes back on the webhook, which
 * Paddle signs with an RSA key we verify with the school's Public Key.
 */
class PaddleGateway extends AbstractGateway
{
    protected string $vendorId;
    protected string $authCode;
    protected string $publicKey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Paddle',
            'region'       => 'Global',
            'flow'         => 'redirect',
            'currencies'   => ['USD', 'EUR', 'GBP', 'AUD', 'CAD'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // p_signature is in the body (RSA); verified in normalizeWebhook()
            'docs_url'     => 'https://developer.paddle.com/classic/reference/ZG9jOjI1MzUzOTg2-verifying-webhooks',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Vendor ID',        'help' => 'Paddle Dashboard → Developer Tools → Authentication.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Vendor Auth Code', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Vendor ID',     'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Vendor Auth Code','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'public_key',         'label' => 'Public Key (PEM)',      'help' => 'Paddle Dashboard → Developer Tools → Public Key. Used to verify webhooks.', 'type' => 'textarea', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Vendor ID and an Auth Code from Paddle → Developer Tools → Authentication into the matching mode below.',
                'Paste your Public Key so we can verify webhooks are genuinely from Paddle.',
                'Set the Webhook (Alert) URL shown below in Paddle → Developer Tools → Alerts/Webhooks.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->vendorId  = trim((string) ($credentials['key_id'] ?? ''));
        $this->authCode  = trim((string) ($credentials['key_secret'] ?? ''));
        $this->publicKey = (string) ($credentials['public_key'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://vendors.paddle.com'
            : 'https://sandbox-vendors.paddle.com';

        if ($this->vendorId === '' || $this->authCode === '') {
            throw new \Exception('Paddle Vendor ID / Auth Code is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        // Our receipt + metadata ride along in passthrough and return on the webhook.
        $passthrough = json_encode(array_merge($notes, ['receipt' => $receipt]));

        $response = Http::asForm()->post($this->baseUrl . '/api/2.0/product/generate_pay_link', [
            'vendor_id'         => $this->vendorId,
            'vendor_auth_code'  => $this->authCode,
            'title'             => $notes['title'] ?? 'School Fee Payment',
            'webhook_url'       => null,
            'prices'            => [strtoupper($currency) . ':' . number_format($amount, 2, '.', '')],
            'customer_email'    => $notes['email'] ?? null,
            'passthrough'       => $passthrough,
            'return_url'        => $returnUrl,
            'quantity_variable' => 0,
            'quantity'          => 1,
        ]);

        if ($response->successful() && $response->json('success') === true) {
            return [
                'provider'     => 'Paddle',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('response.url'),
            ];
        }

        Log::error('Paddle pay-link failed: ' . $response->body());
        throw new \Exception('Could not initiate Paddle payment.');
    }

    /** Paddle Classic signs the whole POST body with RSA; verified in normalizeWebhook(). */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['order_id' => $request->input('order_id')];
    }

    /** No server-to-server verify endpoint for pay-links; webhook is the source of truth. */
    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if (($payload['alert_name'] ?? '') !== 'payment_succeeded') {
            return null;
        }
        if (!$this->verifyPaddleSignature($payload)) {
            Log::warning('Paddle webhook: RSA signature verification failed.');
            return null;
        }

        $meta = [];
        if (!empty($payload['passthrough'])) {
            $decoded = json_decode($payload['passthrough'], true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }
        $type = $meta['type'] ?? 'fee_payment';

        return [
            'purpose'    => in_array($type, ['subscription', 'comms_topup'], true) ? $type : 'fee_payment',
            'order_id'   => $meta['receipt'] ?? null,
            'payment_id' => (string) ($payload['order_id'] ?? $payload['checkout_id'] ?? ''),
            'amount'     => isset($payload['sale_gross']) ? (float) $payload['sale_gross'] : null,
            'currency'   => $payload['currency'] ?? null,
            'status'     => 'success',
            'meta'       => $meta,
        ];
    }

    /** Paddle's documented RSA-SHA1 verification of the serialized, ksorted fields. */
    protected function verifyPaddleSignature(array $fields): bool
    {
        if ($this->publicKey === '' || empty($fields['p_signature'])) {
            return false;
        }
        $signature = base64_decode($fields['p_signature']);
        unset($fields['p_signature']);

        foreach ($fields as $k => $v) {
            if (is_array($v)) {
                $fields[$k] = json_encode($v);
            } else {
                $fields[$k] = (string) $v;
            }
        }
        ksort($fields);
        $data = serialize($fields);

        return openssl_verify($data, $signature, $this->publicKey, OPENSSL_ALGO_SHA1) === 1;
    }
}

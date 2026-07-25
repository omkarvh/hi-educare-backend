<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * NOWPayments (crypto, global — 300+ coins).
 *
 * We create an invoice and redirect to invoice_url. The IPN is signed with an
 * HMAC-SHA512 hex digest of the JSON body *sorted by key*, in the
 * x-nowpayments-sig header — so verifyWebhookSignature() re-sorts the payload
 * before hashing (WebhookController's built-in HMAC path).
 */
class NowpaymentsGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $ipnSecret;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'NOWPayments',
            'region'       => 'Global (Crypto)',
            'flow'         => 'redirect',
            'currencies'   => ['USD','EUR','GBP'],
            'webhook'      => ['signature_header' => 'x-nowpayments-sig', 'verify' => 'hmac'],
            'docs_url'     => 'https://documenter.getpostman.com/view/7907941/S1a32n38',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live API Key',    'help' => 'NOWPayments Dashboard → Settings → API keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox API Key', 'help' => 'From account.sandbox.nowpayments.io.', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'ipn_secret',         'label' => 'IPN Secret Key',  'help' => 'NOWPayments → Settings → IPN → Secret key.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your API Key from NOWPayments → Settings → API keys into the matching mode below.',
                'Copy the IPN Secret Key so we can verify callbacks.',
                'Set the IPN callback URL shown below in NOWPayments → Settings → IPN.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey    = trim((string) ($credentials['key_secret'] ?? ''));
        $this->ipnSecret = (string) ($credentials['ipn_secret'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://api.nowpayments.io/v1'
            : 'https://api-sandbox.nowpayments.io/v1';

        if ($this->apiKey === '') {
            throw new \Exception('NOWPayments API Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $successUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withHeaders(['x-api-key' => $this->apiKey])
            ->post($this->baseUrl . '/invoice', [
                'price_amount'     => round($amount, 2),
                'price_currency'   => strtoupper($currency),
                'order_id'         => $receipt,
                'order_description'=> $notes['title'] ?? 'School Fee Payment',
                'ipn_callback_url' => route('webhooks.handle', ['provider' => 'nowpayments']),
                'success_url'      => $successUrl,
                'cancel_url'       => route('parent.fees.index'),
            ]);

        if ($response->successful() && $response->json('invoice_url')) {
            return [
                'provider'     => 'NOWPayments',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('invoice_url'),
            ];
        }

        Log::error('NOWPayments invoice failed: ' . $response->body());
        throw new \Exception('Could not initiate NOWPayments payment.');
    }

    /** HMAC-SHA512 hex of the key-sorted JSON body, keyed by the IPN secret. */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->ipnSecret === '' || $signature === '') {
            return false;
        }
        $data = json_decode($payload, true);
        if (!is_array($data)) {
            return false;
        }
        $this->ksortRecursive($data);
        $sorted = json_encode($data);
        $computed = hash_hmac('sha512', $sorted, $this->ipnSecret);
        return hash_equals($computed, $signature);
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if (!in_array($payload['payment_status'] ?? '', ['finished', 'confirmed'], true)) {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['order_id'] ?? null,
            'payment_id' => (string) ($payload['payment_id'] ?? ''),
            'amount'     => isset($payload['price_amount']) ? (float) $payload['price_amount'] : null,
            'currency'   => $payload['price_currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function ksortRecursive(array &$array): void
    {
        ksort($array);
        foreach ($array as &$value) {
            if (is_array($value)) {
                $this->ksortRecursive($value);
            }
        }
    }
}

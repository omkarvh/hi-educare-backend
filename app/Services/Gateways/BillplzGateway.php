<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Billplz (Malaysia — FPX online banking, cards, e-wallets).
 *
 * We create a bill and redirect to its URL. The callback posts the bill fields
 * plus an `x_signature` computed as HMAC-SHA256 over the sorted "key+value"
 * pairs joined by '|', keyed by the X-Signature key — verified in
 * normalizeWebhook() (the signature is in the body, not a header).
 */
class BillplzGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $collectionId;
    protected string $signatureKey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Billplz',
            'region'       => 'Malaysia',
            'flow'         => 'redirect',
            'currencies'   => ['MYR'],
            'countries'    => ['MY'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://www.billplz.com/api',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live API Secret Key',   'help' => 'Billplz → Settings → API keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Collection ID',    'help' => 'Create a Collection in Billplz and paste its ID.', 'type' => 'text', 'scope' => 'live', 'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox API Secret Key','help' => 'From billplz-sandbox.com.', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Collection ID', 'help' => '', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'x_signature_key',    'label' => 'X-Signature Key',       'help' => 'Billplz → Settings → X-Signature key (for verifying callbacks).', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your API Secret Key and a Collection ID from Billplz into the matching mode below.',
                'Copy the X-Signature Key so we can verify callbacks.',
                'The callback/redirect URLs shown below are set automatically per bill.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey       = trim((string) ($credentials['key_id'] ?? ''));
        $this->collectionId = trim((string) ($credentials['key_secret'] ?? ''));
        $this->signatureKey = (string) ($credentials['x_signature_key'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://www.billplz.com/api'
            : 'https://www.billplz-sandbox.com/api';

        if ($this->apiKey === '' || $this->collectionId === '') {
            throw new \Exception('Billplz API Key / Collection ID is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        // Billplz uses HTTP Basic auth: API key as username, empty password.
        $response = Http::withBasicAuth($this->apiKey, '')
            ->asForm()->post($this->baseUrl . '/v3/bills', [
                'collection_id' => $this->collectionId,
                'email'         => $notes['email'] ?? 'parent@school.com',
                'name'          => $notes['buyer_name'] ?? 'Parent',
                'amount'        => (int) round($amount * 100), // sen
                'callback_url'  => route('webhooks.handle', ['provider' => 'billplz']),
                'redirect_url'  => $redirectUrl,
                'description'   => $notes['title'] ?? ('School Fee ' . $receipt),
                'reference_1_label' => 'Receipt',
                'reference_1'   => $receipt,
            ]);

        if ($response->successful() && $response->json('url')) {
            return [
                'provider'     => 'Billplz',
                // Billplz callback posts this bill id — match on it.
                'order_id'     => $response->json('id'),
                'checkout_url' => $response->json('url'),
            ];
        }

        Log::error('Billplz create bill failed: ' . $response->body());
        throw new \Exception('Could not initiate Billplz payment.');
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
        if ($this->signatureKey !== '' && !$this->verifyXSignature($payload)) {
            Log::warning('Billplz callback: x_signature mismatch.');
            return null;
        }
        // "paid" arrives as the string "true".
        if (($payload['paid'] ?? '') !== 'true' && ($payload['paid'] ?? null) !== true) {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['id'] ?? null,
            'payment_id' => (string) ($payload['id'] ?? ''),
            'amount'     => isset($payload['paid_amount']) ? ((float) $payload['paid_amount']) / 100 : (isset($payload['amount']) ? ((float) $payload['amount']) / 100 : null),
            'currency'   => 'MYR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** Billplz x_signature: HMAC-SHA256 of sorted "key+value" joined by '|'. */
    protected function verifyXSignature(array $data): bool
    {
        $received = $data['x_signature'] ?? '';
        if ($received === '') {
            return false;
        }
        unset($data['x_signature']);
        ksort($data);
        $parts = [];
        foreach ($data as $key => $value) {
            $parts[] = $key . ($value ?? '');
        }
        $computed = hash_hmac('sha256', implode('|', $parts), $this->signatureKey);
        return hash_equals($computed, (string) $received);
    }
}

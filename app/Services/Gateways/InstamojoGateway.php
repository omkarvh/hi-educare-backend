<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Instamojo (India) — hosted payment request → `redirect` flow.
 *
 * We create a payment request (X-Api-Key / X-Auth-Token headers) and redirect
 * to its longurl. The webhook posts form data signed with an HMAC-SHA1 `mac`
 * over the alphabetically-sorted values, keyed by the private Salt.
 */
class InstamojoGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $authToken;
    protected string $salt;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Instamojo',
            'region'       => 'India',
            'flow'         => 'redirect',
            'currencies'   => ['INR'],
            'countries'    => ['IN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // mac is in the body
            'docs_url'     => 'https://docs.instamojo.com/reference/payment-requests',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live API Key',    'help' => 'Instamojo Dashboard → API & Plugins.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Auth Token', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_salt',          'label' => 'Live Salt',       'help' => 'Private salt for webhook verification.', 'type' => 'password', 'scope' => 'live', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Test API Key',    'help' => 'From test.instamojo.com.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Auth Token', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_salt',       'label' => 'Test Salt',       'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your API Key, Auth Token and Salt from Instamojo → API & Plugins into the matching mode below.',
                'Set the Webhook URL shown below in your Instamojo settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey    = trim((string) ($credentials['key_id'] ?? ''));
        $this->authToken = trim((string) ($credentials['key_secret'] ?? ''));
        $this->salt      = (string) ($credentials['salt'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://www.instamojo.com/api/1.1'
            : 'https://test.instamojo.com/api/1.1';

        if ($this->apiKey === '' || $this->authToken === '') {
            throw new \Exception('Instamojo API Key / Auth Token is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withHeaders([
            'X-Api-Key'    => $this->apiKey,
            'X-Auth-Token' => $this->authToken,
        ])->asForm()->post($this->baseUrl . '/payment-requests/', [
            'purpose'                 => 'School Fee ' . $receipt,
            'amount'                  => number_format($amount, 2, '.', ''),
            'redirect_url'            => $redirectUrl,
            'webhook'                 => route('webhooks.handle', ['provider' => 'instamojo']),
            'send_email'              => false,
            'allow_repeated_payments' => false,
            'buyer_name'              => $notes['buyer_name'] ?? 'Parent',
            'email'                   => $notes['email'] ?? '',
        ]);

        if ($response->successful() && $response->json('success') === true) {
            $pr = $response->json('payment_request');
            return [
                'provider'     => 'Instamojo',
                'order_id'     => $pr['id'] ?? $receipt, // payment_request id returned on webhook
                'checkout_url' => $pr['longurl'] ?? null,
            ];
        }

        Log::error('Instamojo request failed: ' . $response->body());
        throw new \Exception('Could not initiate Instamojo payment.');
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
        if ($this->salt !== '' && !$this->verifyMac($payload)) {
            Log::warning('Instamojo webhook: mac mismatch.');
            return null;
        }
        if (($payload['status'] ?? '') !== 'Credit') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['payment_request_id'] ?? null,
            'payment_id' => (string) ($payload['payment_id'] ?? ''),
            'amount'     => isset($payload['amount']) ? (float) $payload['amount'] : null,
            'currency'   => 'INR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** Instamojo mac: HMAC-SHA1 over values sorted by key (case-insensitive), keyed by salt. */
    protected function verifyMac(array $data): bool
    {
        $received = $data['mac'] ?? '';
        if ($received === '') {
            return false;
        }
        unset($data['mac']);
        uksort($data, 'strcasecmp');
        $computed = hash_hmac('sha1', implode('|', array_values($data)), $this->salt);

        return hash_equals($computed, (string) $received);
    }
}

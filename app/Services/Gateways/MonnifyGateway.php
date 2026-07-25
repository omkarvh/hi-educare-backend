<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Monnify (Nigeria — cards, bank transfer, USSD).
 *
 * We log in (Basic apiKey:secretKey) for a bearer token, initialise a
 * transaction and redirect to checkoutUrl. Webhooks are signed with an
 * HMAC-SHA512 hex digest of the raw body in the monnify-signature header
 * (WebhookController's built-in HMAC path).
 */
class MonnifyGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $secretKey;
    protected string $contractCode;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Monnify',
            'region'       => 'Nigeria',
            'flow'         => 'redirect',
            'currencies'   => ['NGN'],
            'countries'    => ['NG'],
            'webhook'      => ['signature_header' => 'monnify-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://developers.monnify.com/api/#initialize-a-transaction',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live API Key',       'help' => 'Monnify Dashboard → Settings → API Keys & Webhooks.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key',    'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox API Key',    'help' => 'From sandbox.monnify.com.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Secret Key', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'contract_code',      'label' => 'Contract Code',      'help' => 'Monnify Dashboard → Settings.', 'type' => 'text', 'scope' => 'shared', 'required' => true],
            ],
            'setup_steps'  => [
                'Copy your API Key, Secret Key and Contract Code from Monnify → Settings into the matching mode below.',
                'Set the webhook URL shown below in Monnify → Settings → API Keys & Webhooks.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey       = trim((string) ($credentials['key_id'] ?? ''));
        $this->secretKey    = trim((string) ($credentials['key_secret'] ?? ''));
        $this->contractCode = trim((string) ($credentials['contract_code'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live' ? 'https://api.monnify.com' : 'https://sandbox.monnify.com';

        if ($this->apiKey === '' || $this->secretKey === '' || $this->contractCode === '') {
            throw new \Exception('Monnify API Key / Secret / Contract Code is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $token = $this->authToken();
        if (!$token) {
            throw new \Exception('Could not authenticate with Monnify.');
        }

        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($token)->post($this->baseUrl . '/api/v1/merchant/transactions/init', [
            'amount'             => round($amount, 2),
            'customerName'       => $notes['buyer_name'] ?? 'Parent',
            'customerEmail'      => $notes['email'] ?? 'parent@school.com',
            'paymentReference'   => $receipt,
            'paymentDescription' => $notes['title'] ?? 'School Fee Payment',
            'currencyCode'       => strtoupper($currency),
            'contractCode'       => $this->contractCode,
            'redirectUrl'        => $redirectUrl,
            'paymentMethods'     => ['CARD', 'ACCOUNT_TRANSFER'],
        ]);

        $checkoutUrl = $response->json('responseBody.checkoutUrl');
        if ($response->successful() && $checkoutUrl) {
            return [
                'provider'     => 'Monnify',
                'order_id'     => $receipt,
                'checkout_url' => $checkoutUrl,
            ];
        }

        Log::error('Monnify init failed: ' . $response->body());
        throw new \Exception('Could not initiate Monnify payment.');
    }

    /** HMAC-SHA512 hex of the raw body keyed by the secret key. */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->secretKey === '' || $signature === '') {
            return false;
        }
        $computed = hash_hmac('sha512', $payload, $this->secretKey);
        return hash_equals($computed, $signature);
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if (($payload['eventType'] ?? '') !== 'SUCCESSFUL_TRANSACTION') {
            return null;
        }
        $d = $payload['eventData'] ?? [];
        if (($d['paymentStatus'] ?? '') !== 'PAID') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $d['paymentReference'] ?? null,
            'payment_id' => (string) ($d['transactionReference'] ?? ''),
            'amount'     => isset($d['amountPaid']) ? (float) $d['amountPaid'] : null,
            'currency'   => $d['currencyCode'] ?? 'NGN',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function authToken(): ?string
    {
        try {
            $response = Http::withBasicAuth($this->apiKey, $this->secretKey)
                ->post($this->baseUrl . '/api/v1/auth/login');
            return $response->successful() ? $response->json('responseBody.accessToken') : null;
        } catch (\Throwable $e) {
            Log::error('Monnify auth failed: ' . $e->getMessage());
            return null;
        }
    }
}

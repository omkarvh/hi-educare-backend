<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * iyzico (Turkey and MENA) — Checkout Form (hosted) → `redirect` flow.
 *
 * iyzico authenticates each request with an HmacSHA256 signature (the "IYZWSv2"
 * scheme): a random key + HMAC of (randomKey + uriPath + requestBody) using the
 * secret key. After initialize we redirect to `paymentPageUrl`; the return/
 * webhook carries the token, which we retrieve to confirm the payment.
 */
class IyzicoGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $secretKey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'iyzico',
            'region'       => 'Turkey',
            'flow'         => 'redirect',
            'currencies'   => ['TRY', 'USD', 'EUR', 'GBP'],
            'countries'    => ['TR'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // confirmed by retrieve() in normalizeWebhook()
            'docs_url'     => 'https://docs.iyzico.com/en/products/checkout-form',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live API Key',       'help' => 'iyzico merchant panel → Settings → API keys.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key',    'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox API Key',    'help' => 'Get sandbox keys from sandbox-merchant.iyzipay.com.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Secret Key', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your API Key and Secret Key from the iyzico merchant panel into the matching mode below.',
                'Set the callback/notification URL shown below in your iyzico settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey    = trim((string) ($credentials['key_id'] ?? ''));
        $this->secretKey = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://api.iyzipay.com'
            : 'https://sandbox-api.iyzipay.com';

        if ($this->apiKey === '' || $this->secretKey === '') {
            throw new \Exception('iyzico API Key / Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $callbackUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $price = number_format($amount, 2, '.', '');
        $body = [
            'locale'         => 'en',
            'conversationId' => $receipt,
            'price'          => $price,
            'paidPrice'      => $price,
            'currency'       => strtoupper($currency),
            'basketId'       => $receipt,
            'paymentGroup'   => 'PRODUCT',
            'callbackUrl'    => $callbackUrl,
            'buyer'          => [
                'id'                  => (string) ($notes['school_id'] ?? 'SCHOOL'),
                'name'                => $notes['buyer_name'] ?? 'Parent',
                'surname'             => $notes['buyer_surname'] ?? 'Guardian',
                'email'               => $notes['email'] ?? 'parent@school.com',
                'identityNumber'      => '11111111111',
                'registrationAddress' => 'N/A',
                'city'                => 'Istanbul',
                'country'             => 'Turkey',
            ],
            'basketItems'    => [[
                'id'        => (string) ($notes['student_fee_id'] ?? $receipt),
                'name'      => 'School Fee',
                'category1' => 'Education',
                'itemType'  => 'VIRTUAL',
                'price'     => $price,
            ]],
        ];

        $uriPath = '/payment/iyzipos/checkoutform/initialize/auth/ecom';
        $response = Http::withHeaders($this->authHeaders($uriPath, $body))
            ->post($this->baseUrl . $uriPath, $body);

        if ($response->successful() && $response->json('status') === 'success') {
            return [
                'provider'     => 'iyzico',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('paymentPageUrl'),
            ];
        }

        Log::error('iyzico init failed: ' . $response->body());
        throw new \Exception('Could not initiate iyzico payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['token' => $request->input('token'), 'order_id' => $request->input('order_id')];
    }

    /** Retrieve the checkout-form result by token to confirm payment. */
    public function verifyPayment(array $paymentData): bool
    {
        $token = $paymentData['token'] ?? null;
        if (!$token) {
            return false;
        }
        $result = $this->retrieve($token);
        return $result !== null && ($result['paymentStatus'] ?? '') === 'SUCCESS';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $token = $payload['token'] ?? ($payload['iyziEventType'] ?? null ? ($payload['token'] ?? null) : null);
        if (!$token) {
            return null;
        }
        $result = $this->retrieve($token);
        if (!$result || ($result['paymentStatus'] ?? '') !== 'SUCCESS') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $result['basketId'] ?? $result['conversationId'] ?? null,
            'payment_id' => (string) ($result['paymentId'] ?? ''),
            'amount'     => isset($result['paidPrice']) ? (float) $result['paidPrice'] : null,
            'currency'   => $result['currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function retrieve(string $token): ?array
    {
        $uriPath = '/payment/iyzipos/checkoutform/auth/ecom/detail';
        $body = ['locale' => 'en', 'token' => $token];
        try {
            $response = Http::withHeaders($this->authHeaders($uriPath, $body))
                ->post($this->baseUrl . $uriPath, $body);
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error('iyzico retrieve failed: ' . $e->getMessage());
            return null;
        }
    }

    /** Build IYZWSv2 authorization headers (random key + HMAC-SHA256 signature). */
    protected function authHeaders(string $uriPath, array $body): array
    {
        $randomKey = (string) (round(microtime(true) * 1000)) . bin2hex(random_bytes(4));
        $payload   = $randomKey . $uriPath . json_encode($body);
        $signature = hash_hmac('sha256', $payload, $this->secretKey);
        $authString = 'apiKey:' . $this->apiKey . '&randomKey:' . $randomKey . '&signature:' . $signature;
        $authorization = 'IYZWSv2 ' . base64_encode($authString);

        return [
            'Authorization'    => $authorization,
            'x-iyzi-rnd'       => $randomKey,
            'Content-Type'     => 'application/json',
        ];
    }
}

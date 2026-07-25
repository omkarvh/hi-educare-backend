<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PhonePe (India — UPI, cards, wallets).
 *
 * We POST a base64-encoded pay request signed with X-VERIFY
 * (sha256(base64 + "/pg/v1/pay" + saltKey) + "###" + saltIndex) and redirect to
 * the returned URL. The callback posts a base64 "response" with its own X-VERIFY
 * header, which we recompute in normalizeWebhook(). Amounts are in paise.
 */
class PhonepeGateway extends AbstractGateway
{
    protected string $merchantId;
    protected string $saltKey;
    protected string $saltIndex;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'PhonePe',
            'region'       => 'India',
            'flow'         => 'redirect',
            'currencies'   => ['INR'],
            'countries'    => ['IN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // X-VERIFY over base64 body; checked in normalizeWebhook()
            'docs_url'     => 'https://developer.phonepe.com/v1/reference/pay-api',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Merchant ID', 'help' => 'PhonePe Business dashboard.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Salt Key',    'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'UAT Merchant ID',  'help' => 'e.g. PGTESTPAYUAT.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'UAT Salt Key',     'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'salt_index',         'label' => 'Salt Index',       'help' => 'Usually 1.', 'type' => 'text', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Merchant ID and Salt Key from the PhonePe dashboard into the matching mode below.',
                'Set the Salt Index (usually 1).',
                'Set the callback URL shown below in your PhonePe integration.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->merchantId = trim((string) ($credentials['key_id'] ?? ''));
        $this->saltKey    = trim((string) ($credentials['key_secret'] ?? ''));
        $this->saltIndex  = trim((string) ($credentials['salt_index'] ?? '')) ?: '1';
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://api.phonepe.com/apis/hermes'
            : 'https://api-preprod.phonepe.com/apis/pg-sandbox';

        if ($this->merchantId === '' || $this->saltKey === '') {
            throw new \Exception('PhonePe Merchant ID / Salt Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $payload = [
            'merchantId'            => $this->merchantId,
            'merchantTransactionId' => $receipt,
            'merchantUserId'        => 'U' . ($notes['school_id'] ?? '0'),
            'amount'                => (int) round($amount * 100), // paise
            'redirectUrl'           => $redirectUrl,
            'redirectMode'          => 'REDIRECT',
            'callbackUrl'           => route('webhooks.handle', ['provider' => 'phonepe']),
            'paymentInstrument'     => ['type' => 'PAY_PAGE'],
        ];
        $base64 = base64_encode(json_encode($payload));
        $xVerify = hash('sha256', $base64 . '/pg/v1/pay' . $this->saltKey) . '###' . $this->saltIndex;

        $response = Http::withHeaders(['X-VERIFY' => $xVerify, 'Content-Type' => 'application/json'])
            ->post($this->baseUrl . '/pg/v1/pay', ['request' => $base64]);

        $url = $response->json('data.instrumentResponse.redirectInfo.url');
        if ($response->successful() && $url) {
            return [
                'provider'     => 'PhonePe',
                'order_id'     => $receipt,
                'checkout_url' => $url,
            ];
        }

        Log::error('PhonePe pay init failed: ' . $response->body());
        throw new \Exception('Could not initiate PhonePe payment.');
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
        $base64 = $payload['response'] ?? '';
        if ($base64 === '') {
            return null;
        }
        // Verify X-VERIFY over the base64 response body.
        $xVerify = $this->header($headers, 'x-verify');
        $expected = hash('sha256', $base64 . $this->saltKey) . '###' . $this->saltIndex;
        if ($xVerify !== null && !hash_equals($expected, (string) $xVerify)) {
            Log::warning('PhonePe callback: X-VERIFY mismatch.');
            return null;
        }

        $decoded = json_decode(base64_decode($base64), true) ?: [];
        if (($decoded['code'] ?? '') !== 'PAYMENT_SUCCESS') {
            return null;
        }
        $data = $decoded['data'] ?? [];

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $data['merchantTransactionId'] ?? null,
            'payment_id' => (string) ($data['transactionId'] ?? ''),
            'amount'     => isset($data['amount']) ? ((float) $data['amount']) / 100 : null,
            'currency'   => 'INR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function header(array $headers, string $name)
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }
        return null;
    }
}

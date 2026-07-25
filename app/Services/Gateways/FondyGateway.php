<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fondy (Eastern Europe / CIS — Ukraine, Poland, Kazakhstan, Georgia, EU).
 *
 * We request a checkout URL and redirect. Both request and callback are signed
 * with SHA1( password | value1 | value2 | … ) over the alphabetically-sorted,
 * non-empty parameter values (password prepended) — verified in
 * normalizeWebhook(). Amounts are in the currency's minor unit (cents).
 */
class FondyGateway extends AbstractGateway
{
    protected string $merchantId;
    protected string $secretKey;
    protected string $baseUrl = 'https://pay.fondy.eu/api';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Fondy',
            'region'       => 'Eastern Europe / CIS',
            'flow'         => 'redirect',
            'currencies'   => ['UAH', 'USD', 'EUR', 'GBP', 'PLN', 'KZT', 'GEL'],
            'countries'    => ['UA', 'PL', 'KZ', 'GE'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://docs.fondy.eu/en/docs/page/3/',
            'fields'       => [
                ['key' => 'merchant_id', 'label' => 'Merchant ID', 'help' => 'Fondy merchant portal.', 'type' => 'text',     'scope' => 'shared', 'required' => true],
                ['key' => 'secret_key',  'label' => 'Secret Key (Password)', 'help' => 'Fondy → Settings → Payment key / password.', 'type' => 'password', 'scope' => 'shared', 'required' => true],
            ],
            'setup_steps'  => [
                'Copy your Merchant ID and Secret Key from the Fondy merchant portal.',
                'Set the server callback URL shown below in your Fondy settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->merchantId = trim((string) ($credentials['merchant_id'] ?? ''));
        $this->secretKey  = trim((string) ($credentials['secret_key'] ?? ''));
        if ($this->merchantId === '' || $this->secretKey === '') {
            throw new \Exception('Fondy Merchant ID / Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $responseUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $request = [
            'order_id'             => $receipt,
            'merchant_id'          => $this->merchantId,
            'order_desc'           => $notes['title'] ?? ('School Fee ' . $receipt),
            'amount'               => (string) ((int) round($amount * 100)),
            'currency'             => strtoupper($currency),
            'response_url'         => $responseUrl,
            'server_callback_url'  => route('webhooks.handle', ['provider' => 'fondy']),
        ];
        $request['signature'] = $this->sign($request);

        $response = Http::acceptJson()->post($this->baseUrl . '/checkout/url', ['request' => $request]);
        $data = $response->json('response');

        if ($response->successful() && ($data['response_status'] ?? '') === 'success' && !empty($data['checkout_url'])) {
            return [
                'provider'     => 'Fondy',
                'order_id'     => $receipt,
                'checkout_url' => $data['checkout_url'],
            ];
        }

        Log::error('Fondy checkout url failed: ' . $response->body());
        throw new \Exception('Could not initiate Fondy payment.');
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
        $received = $payload['signature'] ?? '';
        $check = $payload;
        unset($check['signature'], $check['response_signature_string']);
        if (!hash_equals($this->sign($check), (string) $received)) {
            Log::warning('Fondy callback: signature mismatch.');
            return null;
        }
        if (($payload['order_status'] ?? '') !== 'approved') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['order_id'] ?? null,
            'payment_id' => (string) ($payload['payment_id'] ?? ''),
            'amount'     => isset($payload['actual_amount']) ? ((float) $payload['actual_amount']) / 100 : (isset($payload['amount']) ? ((float) $payload['amount']) / 100 : null),
            'currency'   => $payload['actual_currency'] ?? $payload['currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** SHA1( password | sorted-non-empty-values ). */
    protected function sign(array $params): string
    {
        ksort($params);
        $parts = [$this->secretKey];
        foreach ($params as $value) {
            if ($value !== '' && $value !== null) {
                $parts[] = $value;
            }
        }
        return sha1(implode('|', $parts));
    }
}

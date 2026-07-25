<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SSLCommerz (Bangladesh) — hosted gateway page → `redirect` flow.
 *
 * We initialize a session server-side and redirect to the returned
 * GatewayPageURL. The IPN posts back with a `verify_sign`, which we validate by
 * recomputing the MD5 over the sorted fields with the store password hash.
 */
class SslcommerzGateway extends AbstractGateway
{
    protected string $storeId;
    protected string $storePasswd;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'SSLCommerz',
            'region'       => 'Bangladesh',
            'flow'         => 'redirect',
            'currencies'   => ['BDT', 'USD'],
            'countries'    => ['BD'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://developer.sslcommerz.com/doc/v4/',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Store ID',        'help' => 'SSLCommerz merchant panel.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Store Password',  'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Store ID',     'help' => 'e.g. yourstore_testbox.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Store Password','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Store ID and Store Password from the SSLCommerz merchant panel into the matching mode below.',
                'Set the IPN URL shown below in your SSLCommerz IPN settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->storeId     = trim((string) ($credentials['key_id'] ?? ''));
        $this->storePasswd = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://securepay.sslcommerz.com'
            : 'https://sandbox.sslcommerz.com';

        if ($this->storeId === '' || $this->storePasswd === '') {
            throw new \Exception('SSLCommerz Store ID / Password is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $response = Http::asForm()->post($this->baseUrl . '/gwprocess/v4/api.php', [
            'store_id'     => $this->storeId,
            'store_passwd' => $this->storePasswd,
            'total_amount' => number_format($amount, 2, '.', ''),
            'currency'     => strtoupper($currency),
            'tran_id'      => $receipt,
            'success_url'  => (($notes['type'] ?? '') === 'fee_payment') ? route('parent.fees.success') : route('school.subscription.success'),
            'fail_url'     => route('parent.fees.index'),
            'cancel_url'   => route('parent.fees.index'),
            'ipn_url'      => route('webhooks.handle', ['provider' => 'sslcommerz']),
            'cus_name'     => $notes['buyer_name'] ?? 'Parent',
            'cus_email'    => $notes['email'] ?? 'parent@school.com',
            'cus_phone'    => $notes['phone'] ?? '01700000000',
            'product_name' => 'School Fee',
            'product_category' => 'Education',
            'product_profile'  => 'non-physical-goods',
            'shipping_method'  => 'NO',
        ]);

        if ($response->successful() && $response->json('status') === 'SUCCESS') {
            return [
                'provider'     => 'SSLCommerz',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('GatewayPageURL'),
            ];
        }

        Log::error('SSLCommerz init failed: ' . $response->body());
        throw new \Exception('Could not initiate SSLCommerz payment.');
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
        if (!$this->verifyIpnHash($payload)) {
            Log::warning('SSLCommerz IPN: verify_sign mismatch.');
            return null;
        }
        if (!in_array($payload['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['tran_id'] ?? null,
            'payment_id' => (string) ($payload['bank_tran_id'] ?? $payload['val_id'] ?? ''),
            'amount'     => isset($payload['amount']) ? (float) $payload['amount'] : null,
            'currency'   => $payload['currency'] ?? 'BDT',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** SSLCommerz verify_sign: MD5 of sorted key=value pairs incl. store_passwd md5. */
    protected function verifyIpnHash(array $data): bool
    {
        if (empty($data['verify_sign']) || empty($data['verify_key'])) {
            return false;
        }
        $keys = explode(',', $data['verify_key']);
        $pairs = [];
        foreach ($keys as $key) {
            $pairs[$key] = $data[$key] ?? '';
        }
        $pairs['store_passwd'] = md5($this->storePasswd);
        ksort($pairs);

        $parts = [];
        foreach ($pairs as $k => $v) {
            $parts[] = $k . '=' . $v;
        }
        $computed = md5(implode('&', $parts));

        return hash_equals($computed, (string) $data['verify_sign']);
    }
}

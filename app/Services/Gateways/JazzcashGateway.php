<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * JazzCash (Pakistan) — signed form-POST redirect (Page Redirection / HTTP POST).
 *
 * No server-side create call: we build the pp_* parameter set, compute the
 * pp_SecureHash (HMAC-SHA256 over the sorted values joined by '&', keyed by the
 * Integrity Salt) and let the browser POST to JazzCash (via the existing
 * checkout_post view). The response/webhook is verified the same way.
 */
class JazzcashGateway extends AbstractGateway
{
    protected string $merchantId;
    protected string $password;
    protected string $salt;
    protected string $postUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'JazzCash',
            'region'       => 'Pakistan',
            'flow'         => 'redirect',
            'currencies'   => ['PKR'],
            'countries'    => ['PK'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://sandbox.jazzcash.com.pk/',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Merchant ID',    'help' => 'JazzCash merchant portal.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Password',       'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_salt',          'label' => 'Live Integrity Salt', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Merchant ID', 'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Password',    'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_salt',       'label' => 'Sandbox Integrity Salt','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Merchant ID, Password and Integrity Salt from the JazzCash portal into the matching mode below.',
                'Set the return URL shown below in your JazzCash integration settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->merchantId = trim((string) ($credentials['key_id'] ?? ''));
        $this->password   = trim((string) ($credentials['key_secret'] ?? ''));
        $this->salt       = trim((string) ($credentials['salt'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->postUrl = $mode === 'live'
            ? 'https://payments.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/'
            : 'https://sandbox.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/';

        if ($this->merchantId === '' || $this->password === '' || $this->salt === '') {
            throw new \Exception('JazzCash Merchant ID / Password / Salt is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $now = now();
        $params = [
            'pp_Version'        => '1.1',
            'pp_TxnType'        => 'MWALLET',
            'pp_Language'       => 'EN',
            'pp_MerchantID'     => $this->merchantId,
            'pp_Password'       => $this->password,
            'pp_TxnRefNo'       => 'T' . $now->format('YmdHis') . substr($receipt, -6),
            'pp_Amount'         => (string) ((int) round($amount * 100)), // amount in paisa
            'pp_TxnCurrency'    => 'PKR',
            'pp_TxnDateTime'    => $now->format('YmdHis'),
            'pp_BillReference'  => $receipt,
            'pp_Description'    => $notes['title'] ?? 'School Fee Payment',
            'pp_TxnExpiryDateTime' => $now->copy()->addHour()->format('YmdHis'),
            'pp_ReturnURL'      => (($notes['type'] ?? '') === 'fee_payment') ? route('parent.fees.success') : route('school.subscription.success'),
            'ppmpf_1'           => $receipt,
        ];
        $params['pp_SecureHash'] = $this->secureHash($params);

        return [
            'provider'     => 'JazzCash',
            'order_id'     => $receipt,
            'checkout_url' => $this->postUrl,
            'payu_params'  => $params, // signed form-POST via the existing checkout_post view
        ];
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
        $received = $payload['pp_SecureHash'] ?? '';
        if (!hash_equals($this->secureHash($payload), (string) $received)) {
            Log::warning('JazzCash: pp_SecureHash mismatch.');
            return null;
        }
        if (($payload['pp_ResponseCode'] ?? '') !== '000') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['pp_BillReference'] ?? ($payload['ppmpf_1'] ?? null),
            'payment_id' => (string) ($payload['pp_TxnRefNo'] ?? ''),
            'amount'     => isset($payload['pp_Amount']) ? ((float) $payload['pp_Amount']) / 100 : null,
            'currency'   => 'PKR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** HMAC-SHA256 of the non-empty pp_* values, sorted by key and joined with '&', keyed by the salt. */
    protected function secureHash(array $params): string
    {
        unset($params['pp_SecureHash']);
        ksort($params);

        $values = [];
        foreach ($params as $key => $value) {
            if (str_starts_with($key, 'pp_') || str_starts_with($key, 'ppmpf_')) {
                if ($value !== '' && $value !== null) {
                    $values[] = $value;
                }
            }
        }
        $str = $this->salt . '&' . implode('&', $values);

        return strtoupper(hash_hmac('sha256', $str, $this->salt));
    }
}

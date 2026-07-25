<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Paytm (India) — All-in-One / Custom checkout via a signed form-POST redirect.
 *
 * Flow: call initiateTransaction (body signed with Paytm's AES-based checksum)
 * to get a txnToken, then browser-POST mid/orderId/txnToken to the Paytm payment
 * page (reuses the existing checkout_post view). The callback is verified by
 * decrypting its CHECKSUMHASH with the Merchant Key.
 */
class PaytmGateway extends AbstractGateway
{
    protected string $mid;
    protected string $merchantKey;
    protected string $website;
    protected string $baseUrl;
    protected bool $isLive;

    private const CHECKSUM_IV = '@@@@&&&&####$$$$';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Paytm',
            'region'       => 'India',
            'flow'         => 'redirect',
            'currencies'   => ['INR'],
            'countries'    => ['IN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // CHECKSUMHASH is in the body
            'docs_url'     => 'https://business.paytm.com/docs/api/initiate-transaction-api/',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live MID',          'help' => 'Paytm Dashboard → API Keys.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Merchant Key', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Staging MID',       'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Staging Merchant Key','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'website',            'label' => 'Website Name',      'help' => 'Usually DEFAULT (live) / WEBSTAGING (test) — from your Paytm profile.', 'type' => 'text', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your MID and Merchant Key from Paytm Dashboard → API Keys into the matching mode below.',
                'Set the Website Name from your Paytm profile (defaults to DEFAULT/WEBSTAGING).',
                'Set the callback/webhook URL shown below in your Paytm integration settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->mid         = trim((string) ($credentials['key_id'] ?? ''));
        $this->merchantKey = trim((string) ($credentials['key_secret'] ?? ''));
        $this->isLive      = ($credentials['_mode'] ?? 'sandbox') === 'live';
        $this->website     = trim((string) ($credentials['website'] ?? '')) ?: ($this->isLive ? 'DEFAULT' : 'WEBSTAGING');
        $this->baseUrl     = $this->isLive ? 'https://securegw.paytm.in' : 'https://securegw-stage.paytm.in';

        if ($this->mid === '' || $this->merchantKey === '') {
            throw new \Exception('Paytm MID / Merchant Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $callbackUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $body = [
            'requestType' => 'Payment',
            'mid'         => $this->mid,
            'websiteName' => $this->website,
            'orderId'     => $receipt,
            'callbackUrl' => $callbackUrl,
            'txnAmount'   => ['value' => number_format($amount, 2, '.', ''), 'currency' => 'INR'],
            'userInfo'    => ['custId' => (string) ($notes['school_id'] ?? 'CUST') . '_' . ($notes['student_fee_id'] ?? '0')],
        ];

        $signature = $this->generateSignature(json_encode($body), $this->merchantKey);
        $url = $this->baseUrl . '/theia/api/v1/initiateTransaction?mid=' . rawurlencode($this->mid) . '&orderId=' . rawurlencode($receipt);

        $response = Http::acceptJson()->post($url, [
            'body' => $body,
            'head' => ['signature' => $signature],
        ]);

        $txnToken = $response->json('body.txnToken');
        if ($response->successful() && $txnToken) {
            return [
                'provider'     => 'Paytm',
                'order_id'     => $receipt,
                'checkout_url' => $this->baseUrl . '/theia/api/v1/showPaymentPage?mid=' . rawurlencode($this->mid) . '&orderId=' . rawurlencode($receipt),
                'payu_params'  => [ // signed form-POST via the existing checkout_post view
                    'mid'      => $this->mid,
                    'orderId'  => $receipt,
                    'txnToken' => $txnToken,
                ],
            ];
        }

        Log::error('Paytm initiateTransaction failed: ' . $response->body());
        throw new \Exception('Could not initiate Paytm payment.');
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
        $checksum = $payload['CHECKSUMHASH'] ?? '';
        $params = $payload;
        unset($params['CHECKSUMHASH']);

        if (!$this->verifySignature($this->getStringByParams($params), $this->merchantKey, (string) $checksum)) {
            Log::warning('Paytm callback: CHECKSUMHASH verification failed.');
            return null;
        }
        if (($payload['STATUS'] ?? '') !== 'TXN_SUCCESS') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['ORDERID'] ?? null,
            'payment_id' => (string) ($payload['TXNID'] ?? ''),
            'amount'     => isset($payload['TXNAMOUNT']) ? (float) $payload['TXNAMOUNT'] : null,
            'currency'   => $payload['CURRENCY'] ?? 'INR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    // ===================================================================
    // Paytm's documented AES-128-CBC checksum utility.
    // ===================================================================

    protected function generateSignature(string $params, string $key): string
    {
        $salt = $this->randomSalt(4);
        return $this->encrypt($this->calculateHash($params, $salt), $key);
    }

    protected function verifySignature(string $params, string $key, string $checksum): bool
    {
        if ($checksum === '') {
            return false;
        }
        $paytmHash = $this->decrypt($checksum, $key);
        if ($paytmHash === false || strlen($paytmHash) < 4) {
            return false;
        }
        $salt = substr($paytmHash, -4);
        return hash_equals($this->calculateHash($params, $salt), $paytmHash);
    }

    protected function calculateHash(string $params, string $salt): string
    {
        return hash('sha256', $params . '|' . $salt) . $salt;
    }

    protected function encrypt(string $input, string $key): string
    {
        return openssl_encrypt($input, 'AES-128-CBC', $key, 0, self::CHECKSUM_IV);
    }

    protected function decrypt(string $input, string $key)
    {
        return openssl_decrypt($input, 'AES-128-CBC', $key, 0, self::CHECKSUM_IV);
    }

    protected function randomSalt(int $length): string
    {
        $chars = 'AbcDE123IJKLMN67QRSTUVWXYZaBCdefghijklmnop0123456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $out;
    }

    /** Callback params → sorted, non-null values joined by '|'. */
    protected function getStringByParams(array $params): string
    {
        ksort($params);
        $values = [];
        foreach ($params as $value) {
            $values[] = ($value === null || strtolower((string) $value) === 'null') ? '' : $value;
        }
        return implode('|', $values);
    }
}

<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;

/**
 * VNPAY (Vietnam — ATM cards, QR, international cards).
 *
 * VNPAY is a signed GET redirect: we sort the vnp_* params, build the query and
 * append vnp_SecureHash = HMAC-SHA512(query, hashSecret). The return/IPN carries
 * the same signature, which normalizeWebhook() recomputes. Amounts are ×100.
 */
class VnpayGateway extends AbstractGateway
{
    protected string $tmnCode;
    protected string $hashSecret;
    protected string $payUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'VNPAY',
            'region'       => 'Vietnam',
            'flow'         => 'redirect',
            'currencies'   => ['VND'],
            'countries'    => ['VN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // vnp_SecureHash is in the params
            'docs_url'     => 'https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live TMN Code',      'help' => 'VNPAY merchant portal.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Hash Secret',   'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox TMN Code',   'help' => 'From sandbox.vnpayment.vn.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Hash Secret','help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your TMN Code and Hash Secret from the VNPAY merchant portal into the matching mode below.',
                'Set the Return URL and IPN URL shown below in your VNPAY configuration.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->tmnCode    = trim((string) ($credentials['key_id'] ?? ''));
        $this->hashSecret = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->payUrl = $mode === 'live'
            ? 'https://pay.vnpay.vn/vpcpay.html'
            : 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

        if ($this->tmnCode === '' || $this->hashSecret === '') {
            throw new \Exception('VNPAY TMN Code / Hash Secret is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $params = [
            'vnp_Version'   => '2.1.0',
            'vnp_Command'   => 'pay',
            'vnp_TmnCode'   => $this->tmnCode,
            'vnp_Amount'    => (int) round($amount * 100),
            'vnp_CurrCode'  => 'VND',
            'vnp_TxnRef'    => $receipt,
            'vnp_OrderInfo' => $notes['title'] ?? ('Fee ' . $receipt),
            'vnp_OrderType' => 'other',
            'vnp_Locale'    => 'vn',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_IpAddr'    => request()->ip() ?: '127.0.0.1',
            'vnp_CreateDate'=> now()->format('YmdHis'),
        ];

        $hashData = $this->buildHashData($params);
        $secureHash = hash_hmac('sha512', $hashData, $this->hashSecret);
        $checkoutUrl = $this->payUrl . '?' . $hashData . '&vnp_SecureHash=' . $secureHash;

        return [
            'provider'     => 'VNPAY',
            'order_id'     => $receipt,
            'checkout_url' => $checkoutUrl,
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
        $received = $payload['vnp_SecureHash'] ?? '';
        $params = $payload;
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);

        $expected = hash_hmac('sha512', $this->buildHashData($params), $this->hashSecret);
        if (!hash_equals($expected, (string) $received)) {
            return null;
        }
        if (($payload['vnp_ResponseCode'] ?? '') !== '00') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['vnp_TxnRef'] ?? null,
            'payment_id' => (string) ($payload['vnp_TransactionNo'] ?? ''),
            'amount'     => isset($payload['vnp_Amount']) ? ((float) $payload['vnp_Amount']) / 100 : null,
            'currency'   => 'VND',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** Sort params by key and build the url-encoded "k=v&…" string VNPAY signs. */
    protected function buildHashData(array $params): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            $pairs[] = urlencode($key) . '=' . urlencode((string) $value);
        }
        return implode('&', $pairs);
    }
}

<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;

/**
 * PayHere (Sri Lanka — cards, eZ Cash, mCash, bank).
 *
 * A signed form-POST redirect (reuses the existing checkout_post view). The
 * checkout hash and the server notification's md5sig both follow PayHere's
 * documented MD5 scheme using md5(merchant_secret) as the trailing element.
 */
class PayhereGateway extends AbstractGateway
{
    protected string $merchantId;
    protected string $merchantSecret;
    protected string $checkoutUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'PayHere',
            'region'       => 'Sri Lanka',
            'flow'         => 'redirect',
            'currencies'   => ['LKR', 'USD'],
            'countries'    => ['LK'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://support.payhere.lk/api-&-mobile-sdk/checkout-api',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Merchant ID',     'help' => 'PayHere → Settings → Domains & Credentials.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Merchant Secret', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Merchant ID',  'help' => 'From sandbox.payhere.lk.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Merchant Secret','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Merchant ID and Merchant Secret from PayHere → Domains & Credentials into the matching mode below.',
                'Add your domain/app in PayHere so the checkout is authorised.',
                'The notify URL shown below is submitted automatically with each payment.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->merchantId     = trim((string) ($credentials['key_id'] ?? ''));
        $this->merchantSecret = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->checkoutUrl = $mode === 'live'
            ? 'https://www.payhere.lk/pay/checkout'
            : 'https://sandbox.payhere.lk/pay/checkout';

        if ($this->merchantId === '' || $this->merchantSecret === '') {
            throw new \Exception('PayHere Merchant ID / Secret is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $amountFormatted = number_format($amount, 2, '.', '');
        $cur = strtoupper($currency);
        $hash = strtoupper(md5($this->merchantId . $receipt . $amountFormatted . $cur . strtoupper(md5($this->merchantSecret))));

        $params = [
            'merchant_id' => $this->merchantId,
            'return_url'  => (($notes['type'] ?? '') === 'fee_payment') ? route('parent.fees.success') : route('school.subscription.success'),
            'cancel_url'  => route('parent.fees.index'),
            'notify_url'  => route('webhooks.handle', ['provider' => 'payhere']),
            'order_id'    => $receipt,
            'items'       => $notes['title'] ?? 'School Fee Payment',
            'currency'    => $cur,
            'amount'      => $amountFormatted,
            'first_name'  => $notes['buyer_name'] ?? 'Parent',
            'last_name'   => $notes['buyer_surname'] ?? '',
            'email'       => $notes['email'] ?? 'parent@school.com',
            'phone'       => $notes['phone'] ?? '',
            'address'     => 'N/A',
            'city'        => 'N/A',
            'country'     => 'Sri Lanka',
            'hash'        => $hash,
        ];

        return [
            'provider'     => 'PayHere',
            'order_id'     => $receipt,
            'checkout_url' => $this->checkoutUrl,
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
        $merchantId = $payload['merchant_id'] ?? '';
        $orderId    = $payload['order_id'] ?? '';
        $amount     = $payload['payhere_amount'] ?? '';
        $currency   = $payload['payhere_currency'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $received   = $payload['md5sig'] ?? '';

        $local = strtoupper(md5($merchantId . $orderId . $amount . $currency . $statusCode . strtoupper(md5($this->merchantSecret))));
        if (!hash_equals($local, (string) $received)) {
            return null;
        }
        // status_code 2 = success
        if ((string) $statusCode !== '2') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $orderId,
            'payment_id' => (string) ($payload['payment_id'] ?? ''),
            'amount'     => $amount !== '' ? (float) $amount : null,
            'currency'   => $currency ?: 'LKR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }
}

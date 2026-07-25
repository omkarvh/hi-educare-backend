<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Midtrans (Indonesia) — Snap hosted checkout → `redirect` flow.
 *
 * We create a Snap transaction (Basic auth with the Server Key) and redirect to
 * the returned redirect_url. The HTTP notification carries a `signature_key`
 * (SHA-512 of order_id+status_code+gross_amount+ServerKey) which we recompute.
 */
class MidtransGateway extends AbstractGateway
{
    protected string $serverKey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Midtrans',
            'region'       => 'Indonesia',
            'flow'         => 'redirect',
            'currencies'   => ['IDR'],
            'countries'    => ['ID'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // signature_key is in the body
            'docs_url'     => 'https://docs.midtrans.com/reference/backend-integration',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Production Server Key', 'help' => 'Midtrans Dashboard → Settings → Access Keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_id',        'label' => 'Production Client Key', 'help' => 'Optional — for the mobile app inline flow.', 'type' => 'text', 'scope' => 'live', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Server Key',    'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Client Key',    'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Server Key (and optionally Client Key) from Midtrans → Settings → Access Keys into the matching mode below.',
                'Set the Payment Notification URL shown below in Midtrans → Settings → Configuration.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->serverKey = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        if ($this->serverKey === '') {
            throw new \Exception('Midtrans Server Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $callbackUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        // Midtrans (IDR) requires an integer gross_amount.
        $gross = (int) round($amount);

        $response = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->post($this->baseUrl . '/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id'     => $receipt,
                    'gross_amount' => $gross,
                ],
                'callbacks' => ['finish' => $callbackUrl],
                'metadata'  => $notes,
            ]);

        if ($response->successful() && $response->json('redirect_url')) {
            return [
                'provider'     => 'Midtrans',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('redirect_url'),
            ];
        }

        Log::error('Midtrans Snap failed: ' . $response->body());
        throw new \Exception('Could not initiate Midtrans payment.');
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
        $orderId    = $payload['order_id'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $gross      = $payload['gross_amount'] ?? '';
        $expected   = hash('sha512', $orderId . $statusCode . $gross . $this->serverKey);

        if (!hash_equals($expected, (string) ($payload['signature_key'] ?? ''))) {
            Log::warning('Midtrans notification: signature_key mismatch.');
            return null;
        }

        $txStatus = $payload['transaction_status'] ?? '';
        $fraud    = $payload['fraud_status'] ?? 'accept';
        $success  = in_array($txStatus, ['capture', 'settlement'], true) && $fraud === 'accept';
        if (!$success) {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $orderId,
            'payment_id' => (string) ($payload['transaction_id'] ?? ''),
            'amount'     => $gross !== '' ? (float) $gross : null,
            'currency'   => $payload['currency'] ?? 'IDR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }
}

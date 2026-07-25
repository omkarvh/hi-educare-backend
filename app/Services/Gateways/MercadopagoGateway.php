<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mercado Pago (Latin America — Brazil, Argentina, Mexico, Chile, …).
 *
 * We create a Checkout Pro "preference" and redirect to its init_point. The
 * webhook posts a payment id; we fetch the payment with the access token to
 * confirm status=approved (verify strategy = none, done in normalizeWebhook()).
 * Our own receipt travels as external_reference and comes back on the payment.
 */
class MercadopagoGateway extends AbstractGateway
{
    protected string $accessToken;
    protected string $baseUrl = 'https://api.mercadopago.com';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Mercado Pago',
            'region'       => 'Latin America',
            'flow'         => 'redirect',
            'currencies'   => ['BRL', 'ARS', 'MXN', 'CLP', 'COP', 'PEN', 'UYU'],
            'countries'    => ['BR', 'AR', 'MX', 'CL', 'CO', 'PE', 'UY'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://www.mercadopago.com/developers/en/docs/checkout-pro/landing',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Production Access Token (APP_USR-…)', 'help' => 'Mercado Pago → Your integrations → Credentials.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_id',        'label' => 'Production Public Key',                'help' => 'Optional — for the mobile app inline flow.', 'type' => 'text', 'scope' => 'live', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Access Token (TEST-…)',          'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Test Public Key',                     'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Access Token from Mercado Pago → Your integrations → Credentials into the matching mode below.',
                'Set the Notification/Webhook URL shown below in your integration settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->accessToken = trim((string) ($credentials['key_secret'] ?? ''));
        if ($this->accessToken === '') {
            throw new \Exception('Mercado Pago Access Token is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $backUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($this->accessToken)
            ->post($this->baseUrl . '/checkout/preferences', [
                'items' => [[
                    'title'       => $notes['title'] ?? 'School Fee Payment',
                    'quantity'    => 1,
                    'unit_price'  => round($amount, 2),
                    'currency_id' => strtoupper($currency),
                ]],
                'external_reference' => $receipt,
                'notification_url'   => route('webhooks.handle', ['provider' => 'mercadopago']),
                'back_urls'          => ['success' => $backUrl, 'failure' => $backUrl, 'pending' => $backUrl],
                'auto_return'        => 'approved',
                'metadata'           => $notes,
            ]);

        if ($response->successful() && $response->json('id')) {
            // sandbox_init_point when using a TEST token, init_point for production.
            $url = $response->json('init_point') ?: $response->json('sandbox_init_point');
            return [
                'provider'     => 'Mercado Pago',
                'order_id'     => $receipt,
                'checkout_url' => $url,
            ];
        }

        Log::error('Mercado Pago preference failed: ' . $response->body());
        throw new \Exception('Could not initiate Mercado Pago payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['payment_id' => $request->input('payment_id') ?? $request->input('data_id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $id = $paymentData['payment_id'] ?? null;
        $payment = $id ? $this->fetchPayment($id) : null;
        return $payment !== null && ($payment['status'] ?? '') === 'approved';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        // Mercado Pago sends {type: payment, data: {id}} (or topic/id query params).
        $type = $payload['type'] ?? $payload['topic'] ?? null;
        if ($type !== null && $type !== 'payment') {
            return null;
        }
        $paymentId = $payload['data']['id'] ?? $payload['id'] ?? null;
        if (!$paymentId) {
            return null;
        }

        $payment = $this->fetchPayment($paymentId);
        if (!$payment || ($payment['status'] ?? '') !== 'approved') {
            return null;
        }

        $meta = $payment['metadata'] ?? [];
        $mtype = $meta['type'] ?? 'fee_payment';

        return [
            'purpose'    => in_array($mtype, ['subscription', 'comms_topup'], true) ? $mtype : 'fee_payment',
            'order_id'   => $payment['external_reference'] ?? null,
            'payment_id' => (string) ($payment['id'] ?? ''),
            'amount'     => isset($payment['transaction_amount']) ? (float) $payment['transaction_amount'] : null,
            'currency'   => $payment['currency_id'] ?? null,
            'status'     => 'success',
            'meta'       => (array) $meta,
        ];
    }

    protected function fetchPayment($id): ?array
    {
        try {
            $response = Http::withToken($this->accessToken)->get($this->baseUrl . '/v1/payments/' . rawurlencode((string) $id));
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("Mercado Pago fetch failed for {$id}: " . $e->getMessage());
            return null;
        }
    }
}

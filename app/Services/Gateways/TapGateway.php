<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tap Payments (GCC — Kuwait, Saudi Arabia, UAE, Bahrain, Qatar, Oman, Egypt).
 *
 * We create a charge and redirect to transaction.url. The webhook posts the
 * charge object; we re-fetch it by id with the secret key to confirm
 * status=CAPTURED (verify strategy = none, done in normalizeWebhook()).
 */
class TapGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $baseUrl = 'https://api.tap.company/v2';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Tap Payments',
            'region'       => 'Middle East (GCC)',
            'flow'         => 'redirect',
            'currencies'   => ['KWD', 'SAR', 'AED', 'BHD', 'QAR', 'OMR', 'EGP', 'USD'],
            'countries'    => ['KW', 'SA', 'AE', 'BH', 'QA', 'OM', 'EG'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://developers.tap.company/reference/create-a-charge',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key (sk_live_…)', 'help' => 'Tap Dashboard → Developers → API Credentials.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_id',        'label' => 'Live Publishable Key (pk_live_…)', 'help' => 'Optional — mobile inline flow.', 'type' => 'text', 'scope' => 'live', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key (sk_test_…)', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Test Publishable Key (pk_test_…)', 'help' => '', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Secret Key from Tap → Developers → API Credentials into the matching mode below.',
                'Set the webhook URL shown below in your Tap webhook settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey = trim((string) ($credentials['key_secret'] ?? ''));
        if ($this->secretKey === '') {
            throw new \Exception('Tap Payments Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/charges', [
                'amount'      => round($amount, 3),
                'currency'    => strtoupper($currency),
                'threeDSecure'=> true,
                'description' => $notes['title'] ?? 'School Fee Payment',
                'reference'   => ['transaction' => $receipt, 'order' => $receipt],
                'receipt'     => ['email' => false, 'sms' => false],
                'customer'    => [
                    'first_name' => $notes['buyer_name'] ?? 'Parent',
                    'email'      => $notes['email'] ?? 'parent@school.com',
                ],
                'source'      => ['id' => 'src_all'],
                'post'        => ['url' => route('webhooks.handle', ['provider' => 'tap'])],
                'redirect'    => ['url' => $redirectUrl],
                'metadata'    => $notes,
            ]);

        if ($response->successful() && $response->json('transaction.url')) {
            return [
                'provider'     => 'Tap Payments',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('transaction.url'),
            ];
        }

        Log::error('Tap charge failed: ' . $response->body());
        throw new \Exception('Could not initiate Tap payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['charge_id' => $request->input('tap_id') ?? $request->input('order_id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $id = $paymentData['charge_id'] ?? null;
        $charge = $id ? $this->fetchCharge($id) : null;
        return $charge !== null && ($charge['status'] ?? '') === 'CAPTURED';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        // Re-fetch by id rather than trusting the posted body.
        $chargeId = $payload['id'] ?? null;
        if (!$chargeId) {
            return null;
        }
        $charge = $this->fetchCharge($chargeId);
        if (!$charge || ($charge['status'] ?? '') !== 'CAPTURED') {
            return null;
        }

        $meta = $charge['metadata'] ?? [];
        $type = $meta['type'] ?? 'fee_payment';

        return [
            'purpose'    => in_array($type, ['subscription', 'comms_topup'], true) ? $type : 'fee_payment',
            'order_id'   => $charge['reference']['transaction'] ?? null,
            'payment_id' => (string) ($charge['id'] ?? ''),
            'amount'     => isset($charge['amount']) ? (float) $charge['amount'] : null,
            'currency'   => $charge['currency'] ?? null,
            'status'     => 'success',
            'meta'       => (array) $meta,
        ];
    }

    protected function fetchCharge(string $id): ?array
    {
        try {
            $response = Http::withToken($this->secretKey)->get($this->baseUrl . '/charges/' . rawurlencode($id));
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("Tap fetch failed for {$id}: " . $e->getMessage());
            return null;
        }
    }
}

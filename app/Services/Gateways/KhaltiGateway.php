<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Khalti (Nepal — Khalti wallet, eBanking, mobile banking, cards).
 *
 * ePayment flow: initiate a payment and redirect to payment_url. The return/
 * callback carries a pidx we confirm via /epayment/lookup (authoritative
 * status), so there is no signature to match. Amounts are in paisa (×100).
 */
class KhaltiGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Khalti',
            'region'       => 'Nepal',
            'flow'         => 'redirect',
            'currencies'   => ['NPR'],
            'countries'    => ['NP'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://docs.khalti.com/khalti-epayment/',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live Secret Key',    'help' => 'Khalti merchant dashboard → Settings → Keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret Key',    'help' => 'From a.khalti.com test account.', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Secret Key from the Khalti merchant dashboard into the matching mode below.',
                'The return URL shown below is submitted automatically with each payment.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live' ? 'https://khalti.com/api/v2' : 'https://a.khalti.com/api/v2';

        if ($this->secretKey === '') {
            throw new \Exception('Khalti Secret Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withHeaders(['Authorization' => 'Key ' . $this->secretKey])
            ->post($this->baseUrl . '/epayment/initiate/', [
                'return_url'         => $returnUrl,
                'website_url'        => url('/'),
                'amount'             => (int) round($amount * 100), // paisa
                'purchase_order_id'  => $receipt,
                'purchase_order_name'=> $notes['title'] ?? 'School Fee Payment',
                'customer_info'      => [
                    'name'  => $notes['buyer_name'] ?? 'Parent',
                    'email' => $notes['email'] ?? 'parent@school.com',
                ],
            ]);

        if ($response->successful() && $response->json('payment_url')) {
            return [
                'provider'     => 'Khalti',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('payment_url'),
            ];
        }

        Log::error('Khalti initiate failed: ' . $response->body());
        throw new \Exception('Could not initiate Khalti payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['pidx' => $request->input('pidx'), 'order_id' => $request->input('purchase_order_id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $pidx = $paymentData['pidx'] ?? null;
        $result = $pidx ? $this->lookup($pidx) : null;
        return $result !== null && ($result['status'] ?? '') === 'Completed';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $pidx = $payload['pidx'] ?? null;
        if (!$pidx) {
            return null;
        }
        $result = $this->lookup($pidx);
        if (!$result || ($result['status'] ?? '') !== 'Completed') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['purchase_order_id'] ?? null,
            'payment_id' => (string) ($result['transaction_id'] ?? $pidx),
            'amount'     => isset($result['total_amount']) ? ((float) $result['total_amount']) / 100 : null,
            'currency'   => 'NPR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function lookup(string $pidx): ?array
    {
        try {
            $response = Http::withHeaders(['Authorization' => 'Key ' . $this->secretKey])
                ->post($this->baseUrl . '/epayment/lookup/', ['pidx' => $pidx]);
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("Khalti lookup failed for {$pidx}: " . $e->getMessage());
            return null;
        }
    }
}

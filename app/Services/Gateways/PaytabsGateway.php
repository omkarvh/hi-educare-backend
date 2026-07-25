<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PayTabs (MENA — Saudi Arabia, UAE, Egypt, Jordan, Oman, and more).
 *
 * We request a hosted payment page and redirect to redirect_url. The callback
 * is confirmed by re-querying /payment/query with the tran_ref, so we rely on
 * PayTabs' authoritative status rather than matching a signature.
 */
class PaytabsGateway extends AbstractGateway
{
    protected string $profileId;
    protected string $serverKey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'PayTabs',
            'region'       => 'Middle East / MENA',
            'flow'         => 'redirect',
            'currencies'   => ['SAR', 'AED', 'EGP', 'JOD', 'OMR', 'USD'],
            'countries'    => ['SA', 'AE', 'EG', 'JO', 'OM'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://support.paytabs.com/en/support/solutions/articles/60000711358',
            'fields'       => [
                ['key' => 'profile_id',         'label' => 'Profile ID',           'help' => 'PayTabs Dashboard → Developers → Profile ID.', 'type' => 'text',     'scope' => 'shared', 'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Server Key',      'help' => 'PayTabs → Developers → Server Key.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Server Key',   'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'region_endpoint',    'label' => 'Region Endpoint',      'help' => 'e.g. secure.paytabs.com (global), secure-egypt.paytabs.com, secure-jordan.paytabs.com.', 'type' => 'text', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Profile ID and Server Key from PayTabs → Developers into the matching mode below.',
                'Set your Region Endpoint (defaults to secure.paytabs.com) to match your PayTabs account region.',
                'Set the callback URL shown below in your PayTabs profile.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->profileId = trim((string) ($credentials['profile_id'] ?? ''));
        $this->serverKey = trim((string) ($credentials['key_secret'] ?? ''));
        $endpoint = trim((string) ($credentials['region_endpoint'] ?? '')) ?: 'secure.paytabs.com';
        $endpoint = preg_replace('#^https?://#', '', $endpoint);
        $this->baseUrl = 'https://' . rtrim($endpoint, '/');

        if ($this->profileId === '' || $this->serverKey === '') {
            throw new \Exception('PayTabs Profile ID / Server Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withHeaders(['Authorization' => $this->serverKey])
            ->post($this->baseUrl . '/payment/request', [
                'profile_id'       => $this->profileId,
                'tran_type'        => 'sale',
                'tran_class'       => 'ecom',
                'cart_id'          => $receipt,
                'cart_currency'    => strtoupper($currency),
                'cart_amount'      => round($amount, 2),
                'cart_description' => $notes['title'] ?? 'School Fee Payment',
                'paypage_lang'     => 'en',
                'callback'         => route('webhooks.handle', ['provider' => 'paytabs']),
                'return'           => $returnUrl,
                'customer_details' => [
                    'name'  => $notes['buyer_name'] ?? 'Parent',
                    'email' => $notes['email'] ?? 'parent@school.com',
                ],
                'hide_shipping'    => true,
            ]);

        if ($response->successful() && $response->json('redirect_url')) {
            return [
                'provider'     => 'PayTabs',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('redirect_url'),
            ];
        }

        Log::error('PayTabs request failed: ' . $response->body());
        throw new \Exception('Could not initiate PayTabs payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['tran_ref' => $request->input('tran_ref') ?? $request->input('tranRef')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $ref = $paymentData['tran_ref'] ?? null;
        $result = $ref ? $this->query($ref) : null;
        return $result !== null && ($result['payment_result']['response_status'] ?? '') === 'A';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $tranRef = $payload['tran_ref'] ?? $payload['tranRef'] ?? null;
        if (!$tranRef) {
            return null;
        }
        $result = $this->query($tranRef);
        if (!$result || ($result['payment_result']['response_status'] ?? '') !== 'A') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $result['cart_id'] ?? ($payload['cart_id'] ?? null),
            'payment_id' => (string) ($result['tran_ref'] ?? $tranRef),
            'amount'     => isset($result['cart_amount']) ? (float) $result['cart_amount'] : null,
            'currency'   => $result['cart_currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function query(string $tranRef): ?array
    {
        try {
            $response = Http::withHeaders(['Authorization' => $this->serverKey])
                ->post($this->baseUrl . '/payment/query', [
                    'profile_id' => $this->profileId,
                    'tran_ref'   => $tranRef,
                ]);
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("PayTabs query failed for {$tranRef}: " . $e->getMessage());
            return null;
        }
    }
}

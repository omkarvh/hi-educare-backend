<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Xendit (Indonesia, Philippines, and SEA aggregator — cards, e-wallets,
 * virtual accounts, QRIS, retail outlets).
 *
 * We create an Invoice and redirect to invoice_url. Xendit authenticates the
 * webhook with a static `x-callback-token` header we compare against the
 * school's configured verification token.
 */
class XenditGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $callbackToken;
    protected string $baseUrl = 'https://api.xendit.co';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Xendit',
            'region'       => 'Southeast Asia',
            'flow'         => 'redirect',
            'currencies'   => ['IDR', 'PHP', 'USD'],
            'countries'    => ['ID', 'PH'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // x-callback-token compared in normalizeWebhook()
            'docs_url'     => 'https://developers.xendit.co/api-reference/#create-invoice',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live Secret API Key',  'help' => 'Xendit Dashboard → Settings → API Keys.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Secret API Key',  'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_token',      'label' => 'Webhook Verification Token', 'help' => 'Xendit → Settings → Webhooks → Verification Token.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Secret API Key from Xendit → Settings → API Keys into the matching mode below.',
                'Copy the Webhook Verification Token from Xendit → Settings → Webhooks so we can authenticate callbacks.',
                'Set the Invoices-paid webhook URL shown below in that same Webhooks page.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey     = trim((string) ($credentials['key_secret'] ?? ''));
        $this->callbackToken = (string) ($credentials['webhook_token'] ?? '');
        if ($this->secretKey === '') {
            throw new \Exception('Xendit Secret API Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        // Xendit uses HTTP Basic auth: secret key as username, empty password.
        $response = Http::withBasicAuth($this->secretKey, '')
            ->post($this->baseUrl . '/v2/invoices', [
                'external_id'          => $receipt,
                'amount'               => round($amount, 2),
                'currency'             => strtoupper($currency),
                'description'          => $notes['title'] ?? 'School Fee Payment',
                'success_redirect_url' => $redirectUrl,
                'failure_redirect_url' => route('parent.fees.index'),
                'metadata'             => $notes,
            ]);

        if ($response->successful() && $response->json('invoice_url')) {
            return [
                'provider'     => 'Xendit',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('invoice_url'),
            ];
        }

        Log::error('Xendit invoice failed: ' . $response->body());
        throw new \Exception('Could not initiate Xendit payment.');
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
        // Authenticate via the x-callback-token header (case-insensitive).
        if ($this->callbackToken !== '') {
            $token = $this->header($headers, 'x-callback-token');
            if (!hash_equals($this->callbackToken, (string) $token)) {
                Log::warning('Xendit webhook: x-callback-token mismatch.');
                return null;
            }
        }

        if (($payload['status'] ?? '') !== 'PAID') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['external_id'] ?? null,
            'payment_id' => (string) ($payload['id'] ?? ''),
            'amount'     => isset($payload['paid_amount']) ? (float) $payload['paid_amount'] : (isset($payload['amount']) ? (float) $payload['amount'] : null),
            'currency'   => $payload['currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** Read a header from Laravel's headers->all() shape (values are arrays). */
    protected function header(array $headers, string $name)
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }
        return null;
    }
}

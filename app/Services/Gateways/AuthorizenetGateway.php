<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Authorize.Net (US, Canada, UK, Europe, Australia) — Accept Hosted.
 *
 * We request a hosted-payment token, then browser-POST it to the Accept Hosted
 * page (reuses the existing checkout_post view via `payu_params`). Webhooks are
 * signed with an HMAC-SHA512 hex digest in the X-ANET-Signature header
 * ("sha512=…"), verified through the WebhookController's built-in HMAC path.
 */
class AuthorizenetGateway extends AbstractGateway
{
    protected string $apiLoginId;
    protected string $transactionKey;
    protected string $signatureKey;
    protected string $apiUrl;
    protected string $hostedPageUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Authorize.Net',
            'region'       => 'US / Canada',
            'flow'         => 'redirect',
            'currencies'   => ['USD','CAD','GBP','EUR','AUD'],
            'countries'    => ['US','CA','GB','AU'],
            'webhook'      => ['signature_header' => 'x-anet-signature', 'verify' => 'hmac'],
            'docs_url'     => 'https://developer.authorize.net/api/reference/features/accept-hosted.html',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live API Login ID',    'help' => 'Authorize.Net → Account → API Credentials & Keys.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Transaction Key', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox API Login ID', 'help' => 'From sandbox.authorize.net.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Transaction Key','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'signature_key',      'label' => 'Signature Key',        'help' => 'For verifying webhooks (Account → API Credentials → New Signature Key).', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your API Login ID and Transaction Key from Authorize.Net → API Credentials into the matching mode below.',
                'Generate and paste a Signature Key so we can verify webhooks.',
                'Set the webhook URL shown below (event: authcapture created) in Authorize.Net → Webhooks.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiLoginId     = trim((string) ($credentials['key_id'] ?? ''));
        $this->transactionKey = trim((string) ($credentials['key_secret'] ?? ''));
        $this->signatureKey   = (string) ($credentials['signature_key'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->apiUrl        = $mode === 'live' ? 'https://api.authorize.net/xml/v1/request.api' : 'https://apitest.authorize.net/xml/v1/request.api';
        $this->hostedPageUrl = $mode === 'live' ? 'https://accept.authorize.net/payment/payment' : 'https://test.authorize.net/payment/payment';

        if ($this->apiLoginId === '' || $this->transactionKey === '') {
            throw new \Exception('Authorize.Net API Login ID / Transaction Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $request = [
            'getHostedPaymentPageRequest' => [
                'merchantAuthentication' => ['name' => $this->apiLoginId, 'transactionKey' => $this->transactionKey],
                'transactionRequest' => [
                    'transactionType' => 'authCaptureTransaction',
                    'amount'          => number_format($amount, 2, '.', ''),
                    'order'           => ['invoiceNumber' => substr($receipt, 0, 20)],
                ],
                'hostedPaymentSettings' => ['setting' => [
                    ['settingName' => 'hostedPaymentReturnOptions', 'settingValue' => json_encode(['showReceipt' => false, 'url' => $returnUrl, 'urlText' => 'Continue', 'cancelUrl' => route('parent.fees.index'), 'cancelUrlText' => 'Cancel'])],
                    ['settingName' => 'hostedPaymentButtonOptions', 'settingValue' => json_encode(['text' => 'Pay'])],
                ]],
            ],
        ];

        $response = Http::acceptJson()->post($this->apiUrl, $request);
        // Authorize.Net prefixes JSON with a UTF-8 BOM — strip before decoding.
        $json = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', ltrim($response->body())), true);
        $token = $json['token'] ?? null;

        if ($token) {
            return [
                'provider'     => 'Authorize.Net',
                'order_id'     => $receipt,
                'checkout_url' => $this->hostedPageUrl,
                'payu_params'  => ['token' => $token], // signed form-POST via the existing checkout_post view
            ];
        }

        Log::error('Authorize.Net hosted page failed: ' . $response->body());
        throw new \Exception('Could not initiate Authorize.Net payment.');
    }

    /** X-ANET-Signature = "sha512=" . HEX( HMAC-SHA512(rawBody, signatureKey) ), case-insensitive. */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->signatureKey === '' || $signature === '') {
            return false;
        }
        $provided = strtoupper(preg_replace('/^sha512=/i', '', $signature));
        $computed = strtoupper(hash_hmac('sha512', $payload, $this->signatureKey));
        return hash_equals($computed, $provided);
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        if (!str_contains($payload['eventType'] ?? '', 'authcapture')) {
            return null;
        }
        $p = $payload['payload'] ?? [];

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $p['invoiceNumber'] ?? null,
            'payment_id' => (string) ($p['id'] ?? ''),
            'amount'     => isset($p['authAmount']) ? (float) $p['authAmount'] : null,
            'currency'   => null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }
}

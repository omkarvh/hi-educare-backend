<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pesapal (East Africa — Kenya, Uganda, Tanzania, Zambia, Malawi, Rwanda).
 *
 * API 3.0 flow: exchange consumer key/secret for a bearer token, register an
 * IPN URL (once per call, Pesapal dedupes), submit an order → redirect_url.
 * The IPN notification carries an OrderTrackingId which we use to fetch the
 * transaction status (verify strategy = none, done in normalizeWebhook()).
 */
class PesapalGateway extends AbstractGateway
{
    protected string $consumerKey;
    protected string $consumerSecret;
    protected string $baseUrl;
    protected ?string $token = null;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Pesapal',
            'region'       => 'East Africa',
            'flow'         => 'redirect',
            'currencies'   => ['KES', 'UGX', 'TZS', 'USD'],
            'countries'    => ['KE', 'UG', 'TZ', 'ZM', 'MW', 'RW'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://developer.pesapal.com/how-to-integrate/api-30-json/api-reference',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Consumer Key',    'help' => 'Pesapal merchant dashboard.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Consumer Secret', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Consumer Key', 'help' => 'From cybqa.pesapal.com.', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Consumer Secret','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Consumer Key and Consumer Secret from the Pesapal dashboard into the matching mode below.',
                'The IPN URL shown below is registered automatically; no manual webhook setup is needed.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->consumerKey    = trim((string) ($credentials['key_id'] ?? ''));
        $this->consumerSecret = trim((string) ($credentials['key_secret'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live'
            ? 'https://pay.pesapal.com/v3'
            : 'https://cybqa.pesapal.com/pesapalv3';

        if ($this->consumerKey === '' || $this->consumerSecret === '') {
            throw new \Exception('Pesapal Consumer Key / Secret is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $token = $this->authToken();
        if (!$token) {
            throw new \Exception('Could not authenticate with Pesapal.');
        }

        $ipnUrl = route('webhooks.handle', ['provider' => 'pesapal']);
        $ipnId  = $this->registerIpn($ipnUrl);

        $callbackUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::withToken($token)->acceptJson()
            ->post($this->baseUrl . '/api/Transactions/SubmitOrderRequest', [
                'id'              => $receipt,
                'currency'        => strtoupper($currency),
                'amount'          => round($amount, 2),
                'description'     => $notes['title'] ?? 'School Fee Payment',
                'callback_url'    => $callbackUrl,
                'notification_id' => $ipnId,
                'billing_address' => ['email_address' => $notes['email'] ?? 'parent@school.com'],
            ]);

        if ($response->successful() && $response->json('redirect_url')) {
            return [
                'provider'     => 'Pesapal',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('redirect_url'),
            ];
        }

        Log::error('Pesapal SubmitOrder failed: ' . $response->body());
        throw new \Exception('Could not initiate Pesapal payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['tracking_id' => $request->input('OrderTrackingId') ?? $request->input('order_id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $trackingId = $paymentData['tracking_id'] ?? null;
        $status = $trackingId ? $this->transactionStatus($trackingId) : null;
        return $status !== null && (int) ($status['status_code'] ?? 0) === 1;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $trackingId = $payload['OrderTrackingId'] ?? $payload['orderTrackingId'] ?? null;
        if (!$trackingId) {
            return null;
        }
        $status = $this->transactionStatus($trackingId);
        // status_code 1 = COMPLETED
        if (!$status || (int) ($status['status_code'] ?? 0) !== 1) {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $status['merchant_reference'] ?? ($payload['OrderMerchantReference'] ?? null),
            'payment_id' => (string) ($status['confirmation_code'] ?? $trackingId),
            'amount'     => isset($status['amount']) ? (float) $status['amount'] : null,
            'currency'   => $status['currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function authToken(): ?string
    {
        if ($this->token !== null) {
            return $this->token;
        }
        try {
            $response = Http::acceptJson()->post($this->baseUrl . '/api/Auth/RequestToken', [
                'consumer_key'    => $this->consumerKey,
                'consumer_secret' => $this->consumerSecret,
            ]);
            $this->token = $response->successful() ? $response->json('token') : null;
        } catch (\Throwable $e) {
            Log::error('Pesapal auth failed: ' . $e->getMessage());
            $this->token = null;
        }
        return $this->token;
    }

    protected function registerIpn(string $url): ?string
    {
        try {
            $response = Http::withToken($this->authToken())->acceptJson()
                ->post($this->baseUrl . '/api/URLSetup/RegisterIPN', [
                    'url'                  => $url,
                    'ipn_notification_type'=> 'GET',
                ]);
            return $response->successful() ? $response->json('ipn_id') : null;
        } catch (\Throwable $e) {
            Log::error('Pesapal RegisterIPN failed: ' . $e->getMessage());
            return null;
        }
    }

    protected function transactionStatus(string $trackingId): ?array
    {
        try {
            $response = Http::withToken($this->authToken())->acceptJson()
                ->get($this->baseUrl . '/api/Transactions/GetTransactionStatus', ['orderTrackingId' => $trackingId]);
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("Pesapal status failed for {$trackingId}: " . $e->getMessage());
            return null;
        }
    }
}

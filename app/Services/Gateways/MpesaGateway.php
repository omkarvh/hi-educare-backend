<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use App\Exceptions\MpesaAuthException;
use App\Exceptions\MpesaRequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Safaricom M-Pesa (Daraja API) gateway — Lipa Na M-Pesa STK Push.
 *
 * Unlike other gateways that use redirect/SDK flows, M-Pesa pushes a
 * payment prompt to the payer's phone. The result arrives via webhook
 * or is fetched via the STK Query API.
 */
class MpesaGateway extends AbstractGateway
{
    protected string $consumerKey;
    protected string $consumerSecret;
    protected string $shortcode;
    protected string $passkey;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'M-Pesa',
            'region'       => 'Kenya',
            'flow'         => 'stk',
            'currencies'   => ['KES'],
            'countries'    => ['KE'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://developer.safaricom.co.ke/',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Consumer Key',           'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Consumer Secret',        'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_shortcode',     'label' => 'Live Business Shortcode',      'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_passkey',       'label' => 'Live Lipa Na M-Pesa Passkey', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Consumer Key',        'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Consumer Secret',     'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_shortcode',  'label' => 'Sandbox Business Shortcode',  'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_passkey',    'label' => 'Sandbox Lipa Na M-Pesa Passkey','help' => '','type' => 'password','scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Create an app on the Safaricom Daraja portal and copy the Consumer Key/Secret, Business Shortcode and Passkey into the matching mode below.',
                'M-Pesa pushes an STK prompt to the payer’s phone — set the STK callback URL in Daraja to the Webhook URL shown below.',
            ],
        ]);
    }

    public function verificationPayload(Request $request): array
    {
        return ['checkout_request_id' => $request->input('order_id')];
    }

    /**
     * @param array<string, mixed> $credentials
     *
     * @throws \InvalidArgumentException if any required credential is missing.
     */
    public function __construct(array $credentials)
    {
        $this->consumerKey    = trim((string) ($credentials['key_id'] ?? ''));
        $this->consumerSecret = trim((string) ($credentials['key_secret'] ?? ''));
        $this->shortcode      = trim((string) ($credentials['shortcode'] ?? ''));
        $this->passkey        = trim((string) ($credentials['passkey'] ?? ''));

        // Strict pre-flight validation (error handling #7)
        $missing = [];
        if ($this->consumerKey === '')    $missing[] = 'Consumer Key (key_id)';
        if ($this->consumerSecret === '') $missing[] = 'Consumer Secret (key_secret)';
        if ($this->shortcode === '')      $missing[] = 'Business Shortcode';
        if ($this->passkey === '')        $missing[] = 'Lipa Na M-Pesa Passkey';

        if ($missing !== []) {
            throw new \InvalidArgumentException(
                'M-Pesa configuration incomplete. Missing: ' . implode(', ', $missing)
            );
        }

        // The active mode (sandbox vs live) is passed through explicitly as
        // `_mode` by AbstractGateway::runtimeCredentials(), so we never have to
        // guess from key patterns or repurpose other fields.
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = ($mode === 'live')
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    /**
     * Initiate an STK Push request.
     *
     * Unlike Razorpay/Stripe which create an "order" for client-side completion,
     * M-Pesa sends the payment prompt directly to the payer's phone.
     *
     * @param float  $amount   Amount in KES (whole number — M-Pesa doesn't support decimals).
     * @param string $currency Ignored (always KES).
     * @param string $receipt  Internal receipt/order ID.
     * @param array  $notes    Must contain 'phone_number' key.
     *
     * @return array{provider: string, order_id: string, stk_push_sent: bool}
     *
     * @throws MpesaAuthException    if OAuth token cannot be obtained.
     * @throws MpesaRequestException if Safaricom rejects the STK Push.
     * @throws \RuntimeException     on unexpected API failures.
     */
    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $phoneNumber = $notes['phone_number'] ?? null;
        if (empty($phoneNumber)) {
            throw new \InvalidArgumentException('M-Pesa requires a phone_number in the notes array.');
        }

        $phoneNumber = $this->normalizeKenyanPhone($phoneNumber);
        $token       = $this->getAccessToken();
        $timestamp   = now()->format('YmdHis');
        $password    = base64_encode($this->shortcode . $this->passkey . $timestamp);

        // M-Pesa amounts must be whole integers
        $amount = (int) ceil($amount);

        $callbackUrl = $notes['callback_url'] ?? route('webhooks.handle', ['provider' => 'mpesa']);

        $payload = [
            'BusinessShortCode' => $this->shortcode,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => $amount,
            'PartyA'            => $phoneNumber,
            'PartyB'            => $this->shortcode,
            'PhoneNumber'       => $phoneNumber,
            'CallBackURL'       => $callbackUrl,
            'AccountReference'  => substr($receipt, 0, 12), // Max 12 chars per Safaricom
            'TransactionDesc'   => $notes['description'] ?? 'Fee Payment',
        ];

        try {
            $response = Http::withToken($token)
                ->timeout(30)
                ->post($this->baseUrl . '/mpesa/stkpush/v1/processrequest', $payload);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('M-Pesa STK Push connection failed.', [
                'phone'   => $this->maskPhone($phoneNumber),
                'receipt' => $receipt,
                'error'   => $e->getMessage(),
            ]);
            throw new \RuntimeException('Could not connect to M-Pesa service. Please try again.');
        }

        $body = $response->json();

        if (!$response->successful() || ($body['ResponseCode'] ?? '1') !== '0') {
            $errorCode = (string) ($body['ResponseCode'] ?? $body['errorCode'] ?? 'unknown');
            $errorDesc = $body['ResponseDescription'] ?? $body['errorMessage'] ?? 'Unknown M-Pesa error';

            Log::error('M-Pesa STK Push rejected.', [
                'error_code' => $errorCode,
                'error_desc' => $errorDesc,
                'http_status' => $response->status(),
                'phone'       => $this->maskPhone($phoneNumber),
                'receipt'     => $receipt,
                'amount'      => $amount,
            ]);

            throw new MpesaRequestException($errorCode, $errorDesc);
        }

        $checkoutRequestId = $body['CheckoutRequestID'];

        Log::info('M-Pesa STK Push sent.', [
            'checkout_request_id' => $checkoutRequestId,
            'merchant_request_id' => $body['MerchantRequestID'] ?? null,
            'phone'  => $this->maskPhone($phoneNumber),
            'amount' => $amount,
        ]);

        return [
            'provider'       => 'Mpesa',
            'order_id'       => $checkoutRequestId,
            'stk_push_sent'  => true,
        ];
    }

    /**
     * Verify a payment by querying Safaricom's STK Query API.
     *
     * @param array $paymentData Must contain 'checkout_request_id'.
     */
    public function verifyPayment(array $paymentData): bool
    {
        $checkoutRequestId = $paymentData['checkout_request_id'] ?? null;
        if (empty($checkoutRequestId)) {
            Log::error('M-Pesa verifyPayment: missing checkout_request_id.');
            return false;
        }

        try {
            $token     = $this->getAccessToken();
            $timestamp = now()->format('YmdHis');
            $password  = base64_encode($this->shortcode . $this->passkey . $timestamp);

            $response = Http::withToken($token)
                ->timeout(15)
                ->post($this->baseUrl . '/mpesa/stkpushquery/v1/query', [
                    'BusinessShortCode'  => $this->shortcode,
                    'Password'           => $password,
                    'Timestamp'          => $timestamp,
                    'CheckoutRequestID'  => $checkoutRequestId,
                ]);

            $body = $response->json();

            if (!$response->successful()) {
                Log::error("M-Pesa STK Query HTTP {$response->status()}.", [
                    'checkout_request_id' => $checkoutRequestId,
                    'body' => $response->body(),
                ]);
                return false;
            }

            $resultCode = (string) ($body['ResultCode'] ?? '-1');

            if ($resultCode === '0') {
                Log::info("M-Pesa STK Query: Payment verified for {$checkoutRequestId}.");
                return true;
            }

            Log::info("M-Pesa STK Query: Not successful for {$checkoutRequestId}. ResultCode={$resultCode}, Desc=" . ($body['ResultDesc'] ?? 'N/A'));
            return false;
        } catch (\Exception $e) {
            Log::error("M-Pesa STK Query failed for {$checkoutRequestId}: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Safaricom does not use HMAC webhook signatures.
     * Structural validation is done inside the webhook handler.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    /**
     * Fetch an OAuth access token from Safaricom, with retry and caching.
     *
     * @throws MpesaAuthException if authentication fails after retries.
     */
    private function getAccessToken(): string
    {
        // Cache key includes shortcode to support multiple M-Pesa accounts
        $cacheKey = 'mpesa_token_' . $this->shortcode;

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $maxRetries    = 2;
        $lastException = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::withBasicAuth($this->consumerKey, $this->consumerSecret)
                    ->timeout(15)
                    ->get($this->baseUrl . '/oauth/v1/generate?grant_type=client_credentials');

                if (!$response->successful()) {
                    throw new \RuntimeException(
                        "Safaricom OAuth HTTP {$response->status()}: {$response->body()}"
                    );
                }

                $token = $response->json('access_token');
                if (empty($token)) {
                    throw new \RuntimeException('Safaricom OAuth returned empty access_token.');
                }

                // Cache for 55 minutes (tokens expire at 60)
                Cache::put($cacheKey, $token, now()->addMinutes(55));

                return $token;
            } catch (\Exception $e) {
                $lastException = $e;
                Log::warning("M-Pesa OAuth attempt {$attempt}/{$maxRetries} failed: {$e->getMessage()}");
                if ($attempt < $maxRetries) {
                    usleep(2_000_000); // 2 second backoff
                }
            }
        }

        Log::error("M-Pesa OAuth FAILED after {$maxRetries} attempts.", [
            'shortcode'  => $this->shortcode,
            'last_error' => $lastException?->getMessage(),
        ]);

        // Invalidate any stale cache entry
        Cache::forget($cacheKey);

        throw new MpesaAuthException(
            'Could not authenticate with M-Pesa. Please verify your Consumer Key and Consumer Secret.'
        );
    }

    /**
     * Normalize a Kenyan phone number to 254XXXXXXXXX format.
     *
     * @throws \InvalidArgumentException if the number is not a valid Kenyan mobile format.
     */
    private function normalizeKenyanPhone(string $phone): string
    {
        // Strip all non-digit characters
        $phone = preg_replace('/\D/', '', $phone);

        // Handle +254, 254, 07XX, 01XX patterns
        if (str_starts_with($phone, '0') && strlen($phone) === 10) {
            $phone = '254' . substr($phone, 1);
        }

        if (!preg_match('/^254[17]\d{8}$/', $phone)) {
            throw new \InvalidArgumentException(
                'Invalid M-Pesa phone number. Use format 254XXXXXXXXX or 07XXXXXXXX.'
            );
        }

        return $phone;
    }

    /**
     * Mask a phone number for safe logging (254712XXXXX → 254712***45).
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) < 6) {
            return '***';
        }
        return substr($phone, 0, 6) . '***' . substr($phone, -2);
    }
}

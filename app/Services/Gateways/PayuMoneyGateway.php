<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayuMoneyGateway extends AbstractGateway
{
    protected string $merchantKey;
    protected string $merchantSalt;
    protected string $webhookSecret;
    protected bool $isProduction;

    private const TEST_BASE_URL = 'https://test.payu.in';
    private const PROD_BASE_URL = 'https://secure.payu.in';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'PayU Money',
            'region'       => 'India',
            'flow'         => 'redirect',
            'currencies'   => ['INR'],
            'countries'    => ['IN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'response_hash'],
            'docs_url'     => 'https://docs.payu.in/docs/webhooks',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Merchant Key',  'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Merchant Salt', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Test Merchant Key',  'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Test Merchant Salt', 'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook Secret (optional)', 'help' => 'PayU verifies via response hash; only set if you use a custom header.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'In your PayU Dashboard copy the Merchant Key and Merchant Salt into the matching mode below.',
                'PayU confirms payments with a signed response hash — no separate webhook secret is required.',
            ],
        ]);
    }

    public function verificationPayload(Request $request): array
    {
        return [
            'txnid'    => $request->input('order_id'),
            'mihpayid' => $request->input('payment_id'),
        ];
    }

    public function __construct(array $credentials)
    {
        $this->merchantKey = $credentials['key_id'] ?? '';
        $this->merchantSalt = $credentials['key_secret'] ?? '';
        $this->webhookSecret = $credentials['webhook_secret'] ?? '';

        if (empty($this->merchantKey) || empty($this->merchantSalt)) {
            throw new \Exception('PayU Money credentials (Merchant Key and Salt) are missing.');
        }

        // Determine environment: PayU test keys typically start with specific prefixes
        // but the safest approach is to rely on the mode already resolved by GatewayManager
        $this->isProduction = !str_contains(strtolower($this->merchantKey), 'test');
    }

    /**
     * Get the PayU base URL based on environment.
     */
    private function getBaseUrl(): string
    {
        return $this->isProduction ? self::PROD_BASE_URL : self::TEST_BASE_URL;
    }

    /**
     * Generate SHA-512 payment hash.
     * Formula: sha512(key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5||||||SALT)
     */
    public function generatePaymentHash(string $txnId, string $amount, string $productInfo, string $firstName, string $email, array $udfs = []): string
    {
        $udf1 = $udfs['udf1'] ?? '';
        $udf2 = $udfs['udf2'] ?? '';
        $udf3 = $udfs['udf3'] ?? '';
        $udf4 = $udfs['udf4'] ?? '';
        $udf5 = $udfs['udf5'] ?? '';

        $hashString = $this->merchantKey . '|' . $txnId . '|' . $amount . '|' .
            $productInfo . '|' . $firstName . '|' . $email . '|' .
            $udf1 . '|' . $udf2 . '|' . $udf3 . '|' . $udf4 . '|' . $udf5 .
            '||||||' . $this->merchantSalt;

        return strtolower(hash('sha512', $hashString));
    }

    /**
     * Verify the response hash from PayU (reverse hash).
     * Formula: sha512(SALT|status||||||udf5|udf4|udf3|udf2|udf1|email|firstname|productinfo|amount|txnid|key)
     */
    public function verifyResponseHash(array $response): bool
    {
        $status = $response['status'] ?? '';
        $email = $response['email'] ?? '';
        $firstname = $response['firstname'] ?? '';
        $productinfo = $response['productinfo'] ?? '';
        $amount = $response['amount'] ?? '';
        $txnid = $response['txnid'] ?? '';
        $udf1 = $response['udf1'] ?? '';
        $udf2 = $response['udf2'] ?? '';
        $udf3 = $response['udf3'] ?? '';
        $udf4 = $response['udf4'] ?? '';
        $udf5 = $response['udf5'] ?? '';
        $receivedHash = $response['hash'] ?? '';

        $reverseHashString = $this->merchantSalt . '|' . $status . '||||||' .
            $udf5 . '|' . $udf4 . '|' . $udf3 . '|' . $udf2 . '|' . $udf1 . '|' .
            $email . '|' . $firstname . '|' . $productinfo . '|' . $amount . '|' .
            $txnid . '|' . $this->merchantKey;

        $calculatedHash = strtolower(hash('sha512', $reverseHashString));

        return hash_equals($calculatedHash, $receivedHash);
    }

    /**
     * Create an order by preparing PayU checkout data.
     *
     * PayU uses a form-POST redirect model. We prepare all parameters + hash
     * and return them so the frontend (web or app) can redirect/render the checkout.
     */
    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $txnId = $receipt;
        $productInfo = $notes['description'] ?? 'School Fee Payment';
        $firstName = $notes['firstname'] ?? 'Parent';
        $email = $notes['email'] ?? 'parent@school.com';
        $phone = $notes['phone'] ?? '9999999999';

        $formattedAmount = number_format($amount, 2, '.', '');

        $udfs = [
            'udf1' => $notes['student_fee_id'] ?? '',
            'udf2' => $notes['school_id'] ?? '',
            'udf3' => $notes['type'] ?? 'fee_payment',
            'udf4' => '',
            'udf5' => '',
        ];

        $hash = $this->generatePaymentHash($txnId, $formattedAmount, $productInfo, $firstName, $email, $udfs);

        // Build the success/failure URLs
        $successUrl = (isset($notes['type']) && $notes['type'] === 'fee_payment')
            ? route('parent.fees.payment.payu.callback')
            : route('school.subscription.success');
        $failureUrl = (isset($notes['type']) && $notes['type'] === 'fee_payment')
            ? route('parent.fees.payment.payu.callback')
            : route('school.subscription.index');

        $payuParams = [
            'key' => $this->merchantKey,
            'txnid' => $txnId,
            'amount' => $formattedAmount,
            'productinfo' => $productInfo,
            'firstname' => $firstName,
            'email' => $email,
            'phone' => $phone,
            'surl' => $successUrl,
            'furl' => $failureUrl,
            'hash' => $hash,
            'udf1' => $udfs['udf1'],
            'udf2' => $udfs['udf2'],
            'udf3' => $udfs['udf3'],
            'udf4' => $udfs['udf4'],
            'udf5' => $udfs['udf5'],
        ];

        return [
            'provider' => 'PayuMoney',
            'order_id' => $txnId,
            'amount' => (int) ($amount * 100),
            'currency' => $currency,
            'checkout_url' => $this->getBaseUrl() . '/_payment',
            'payu_params' => $payuParams,
            'merchant_key' => $this->merchantKey,
            'is_production' => $this->isProduction,
        ];
    }

    /**
     * Verify webhook signature from PayU.
     * PayU sends the response hash which we verify using the reverse hash formula.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        // PayU webhook verification uses the response hash, not a separate signature header
        // If a webhook_secret is configured, verify it against a custom header
        if (!empty($this->webhookSecret) && !empty($signature)) {
            return hash_equals($this->webhookSecret, $signature);
        }

        // For standard PayU callbacks, verification is done via verifyResponseHash()
        return true;
    }

    /**
     * Verify payment by checking transaction status with PayU API.
     * Handles two flows:
     * 1. Web callback: Full response with hash → verify hash first, then API
     * 2. Mobile SDK: Only txnid/mihpayid → verify directly via API
     */
    public function verifyPayment(array $paymentData): bool
    {
        $txnId = $paymentData['txnid'] ?? '';

        // Web callback flow: Verify the response hash if present
        if (isset($paymentData['hash'])) {
            if (!$this->verifyResponseHash($paymentData)) {
                Log::error('PayU Response Hash Verification Failed for txnid: ' . $txnId);
                return false;
            }

            $status = $paymentData['status'] ?? '';
            if ($status !== 'success') {
                return false;
            }
        }

        // Server-side verification via PayU API (works for both flows)
        if (!empty($txnId)) {
            return $this->verifyWithPayuApi($txnId);
        }

        Log::error('PayU Verify: No txnid provided.');
        return false;
    }

    /**
     * Server-side verification using PayU's verify_payment API.
     */
    private function verifyWithPayuApi(string $txnId): bool
    {
        if (empty($txnId)) {
            return false;
        }

        try {
            $command = 'verify_payment';
            $hashString = $this->merchantKey . '|' . $command . '|' . $txnId . '|' . $this->merchantSalt;
            $hash = strtolower(hash('sha512', $hashString));

            $response = Http::asForm()->post($this->getBaseUrl() . '/merchant/postservice.php', [
                'key' => $this->merchantKey,
                'command' => $command,
                'var1' => $txnId,
                'hash' => $hash,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $transactionDetails = $data['transaction_details'][$txnId] ?? null;

                if ($transactionDetails && $transactionDetails['status'] === 'success') {
                    Log::info("PayU Verification Confirmed for txnid: {$txnId}");
                    return true;
                }
            }

            Log::warning("PayU API Verification returned non-success for txnid: {$txnId}");
            return false;
        } catch (\Exception $e) {
            Log::error("PayU API Verification Failed for txnid {$txnId}: " . $e->getMessage());
            return false;
        }
    }
}

<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FlutterwaveGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $encryptionKey;
    protected string $baseUrl = 'https://api.flutterwave.com/v3';
    protected string $webhookSecret;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Flutterwave',
            'region'       => 'Africa',
            'flow'         => 'redirect',
            'webhook'      => ['signature_header' => 'verif-hash', 'verify' => 'header_equals'],
            'docs_url'     => 'https://developer.flutterwave.com/docs/integration-guides/webhooks/',
            'fields'       => [
                ['key' => 'live_key_id',            'label' => 'Live Public Key',      'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => false],
                ['key' => 'live_key_secret',        'label' => 'Live Secret Key',      'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_encryption_key',    'label' => 'Live Encryption Key',  'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => false],
                ['key' => 'sandbox_key_id',         'label' => 'Test Public Key',      'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret',     'label' => 'Test Secret Key',      'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_encryption_key', 'label' => 'Test Encryption Key',  'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',         'label' => 'Secret Hash (verif-hash)', 'help' => 'The Secret Hash you set under Settings → Webhooks.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'From your Flutterwave Dashboard → Settings → API Keys, copy the Public, Secret and Encryption keys into the matching mode below.',
                'Under Settings → Webhooks set the URL shown below and a Secret Hash, then paste the same hash into the Secret Hash field.',
            ],
        ]);
    }

    public function verificationPayload(Request $request): array
    {
        return ['transaction_id' => $request->input('payment_id')];
    }

    public function __construct(array $credentials)
    {
        $this->secretKey = $credentials['key_secret'];
        $this->encryptionKey = $credentials['encryption_key'] ?? '';
        $this->webhookSecret = $credentials['webhook_secret'] ?? '';
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // Dynamic redirect URL based on type
        $redirectUrl = route('school.subscription.callback');
        if (isset($notes['type']) && $notes['type'] === 'fee_payment') {
            $redirectUrl = route('parent.fees.success');
        }

        $response = Http::withToken($this->secretKey)->post($this->baseUrl . '/payments', [
            'tx_ref' => $receipt,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'redirect_url' => $redirectUrl,
            'customer' => [
                'email' => $user->email,
                'name' => $user->name,
            ],
            'customizations' => [
                'title' => $notes['description'] ?? config('app.name'),
            ],
            'meta' => $notes // Pass our internal data here
        ]);

        if ($response->successful() && $response->json('status') === 'success') {
            return [
                'provider' => 'Flutterwave',
                'checkout_url' => $response->json('data.link'), // Redirect URL
                'order_id' => $receipt, // Flutterwave uses our transaction reference as the ID
            ];
        } else {
            Log::error("Flutterwave Order Creation Failed: " . $response->body());
            throw new \Exception('Could not initiate Flutterwave payment.');
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        // Flutterwave uses a secret hash set in your dashboard and sent in the 'verif-hash' header.
        return $this->webhookSecret === $signature;
    }

    public function verifyPayment(array $paymentData): bool
    {
        // Check if we have a transaction ID
        $txId = $paymentData['transaction_id'] ?? $paymentData['id'] ?? null;

        if (!$txId) {
            Log::error("Flutterwave Verify: No transaction ID provided.");
            return false;
        }

        try {
            $response = Http::withToken($this->secretKey)->get($this->baseUrl . "/transactions/{$txId}/verify");

            if ($response->successful() && $response->json('status') === 'success') {
                $data = $response->json('data');
                // Could also verify amount and currency here if we had the original order context passed in
                return $data['status'] === 'successful';
            }

            Log::error("Flutterwave Verification Failed: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("Flutterwave API Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Same server-to-server lookup as verifyPayment(), but returning the amount
     * Flutterwave actually settled so the caller can check it against the order.
     */
    public function fetchPaidAmount(array $paymentData): ?float
    {
        $txId = $paymentData['transaction_id'] ?? $paymentData['id'] ?? null;
        if (!$txId) {
            return null;
        }

        try {
            $response = Http::withToken($this->secretKey)->get($this->baseUrl . "/transactions/{$txId}/verify");

            if ($response->successful() && $response->json('status') === 'success') {
                $data = $response->json('data');
                if (($data['status'] ?? null) === 'successful' && isset($data['amount'])) {
                    return (float) $data['amount'];
                }
            }
        } catch (\Exception $e) {
            Log::error("Flutterwave fetchPaidAmount failed for {$txId}: " . $e->getMessage());
        }

        return null;
    }
}

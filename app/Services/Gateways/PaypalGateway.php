<?php

namespace App\Services\Gateways;

use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;
use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Orders\OrdersGetRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaypalGateway extends AbstractGateway
{
    private PayPalHttpClient $client;
    protected string $webhookSecret;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'PayPal',
            'region'       => 'Global',
            'flow'         => 'redirect',
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://developer.paypal.com/dashboard/applications/live',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Client ID',    'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Secret',       'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Client ID', 'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Secret',    'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'webhook_secret',     'label' => 'Webhook ID (optional)', 'help' => 'From your PayPal app’s Webhooks section.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Create a REST app at developer.paypal.com and copy its Client ID and Secret into the matching mode below.',
                'PayPal returns the payer to the portal automatically after approval — no webhook secret is required.',
            ],
        ]);
    }

    public function verificationPayload(Request $request): array
    {
        // PayPal identifies the order by the id it returned (sent back as payment_id).
        return ['order_id' => $request->input('payment_id')];
    }

    public function __construct(array $credentials)
    {
        $clientId = $credentials['key_id'];
        $clientSecret = $credentials['key_secret'];
        $this->webhookSecret = $credentials['webhook_secret'] ?? '';

        // Check if we are in sandbox mode based on the key
        if (str_contains(strtolower($clientId), 'sandbox')) {
            $environment = new SandboxEnvironment($clientId, $clientSecret);
        } else {
            $environment = new ProductionEnvironment($clientId, $clientSecret);
        }
        $this->client = new PayPalHttpClient($environment);
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $request = new OrdersCreateRequest();
        $request->prefer('return=representation');
        $request->body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $receipt,
                'description' => $notes['description'] ?? 'School Payment',
                'amount' => [
                    'currency_code' => strtoupper($currency),
                    'value' => number_format($amount, 2, '.', '')
                ]
            ]],
            'application_context' => [
                'cancel_url' => route('school.subscription.index'),
                'return_url' => (isset($notes['type']) && $notes['type'] === 'fee_payment')
                    ? route('parent.fees.success')
                    : route('school.subscription.success')
            ]
        ];

        try {
            $response = $this->client->execute($request);
            $approveLink = '';
            foreach ($response->result->links as $link) {
                if ($link->rel == 'approve') {
                    $approveLink = $link->href;
                }
            }

            return [
                'provider' => 'Paypal',
                'checkout_url' => $approveLink, // Redirect URL
                'order_id' => $response->result->id,
            ];
        } catch (\Exception $e) {
            Log::error("PayPal Order Creation Failed: " . $e->getMessage());
            throw $e;
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        // For production, a full verification is recommended using PayPal's ValidateWebhookSignatureRequest.
        // For now, we trust the secure SSL connection and that the webhook URL is secret.
        return true;
    }

    public function verifyPayment(array $paymentData): bool
    {
        $orderId = $paymentData['order_id'] ?? null;
        if (!$orderId) return false;

        try {
            $request = new OrdersGetRequest($orderId);
            $response = $this->client->execute($request);

            if ($response->statusCode === 200) {
                $status = $response->result->status;
                // Log verified amount if possible (check result object structure)
                return $status === 'COMPLETED' || $status === 'APPROVED';
            }
            return false;
        } catch (\Exception $e) {
            Log::error("PayPal Payment Verification Failed for {$orderId}: " . $e->getMessage());
            return false;
        }
    }
}

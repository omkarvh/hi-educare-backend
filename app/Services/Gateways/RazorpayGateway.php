<?php

namespace App\Services\Gateways;

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RazorpayGateway extends AbstractGateway
{
    protected Api $api;
    protected string $webhookSecret;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name'    => 'Razorpay',
            'region'          => 'India',
            'flow'            => 'js_modal',
            'currencies'      => ['INR'],
            'countries'       => ['IN'],
            'checkout_script' => 'https://checkout.razorpay.com/v1/checkout.js',
            'webhook'         => ['signature_header' => 'X-Razorpay-Signature', 'verify' => 'hmac'],
            'docs_url'        => 'https://razorpay.com/docs/webhooks/',
            'setup_steps'     => [
                'In the Razorpay Dashboard go to Settings → API Keys and generate a key pair.',
                'Paste the Key ID and Key Secret into the matching mode (Live or Sandbox/Test) below.',
                'Add a Webhook for the "order.paid" event pointing to the Webhook URL shown below, and copy its Secret into the Webhook Secret field.',
            ],
        ]);
    }

    public function verificationPayload(Request $request): array
    {
        return [
            'razorpay_order_id'   => $request->input('order_id'),
            'razorpay_payment_id' => $request->input('payment_id'),
            'razorpay_signature'  => $request->input('razorpay_signature', ''),
        ];
    }

    public function __construct(array $credentials)
    {
        $keyId = $credentials['key_id'] ?? $credentials['razorpay_key'] ?? null;
        $keySecret = $credentials['key_secret'] ?? $credentials['razorpay_secret'] ?? null;

        if (!$keyId || !$keySecret) {
            throw new \Exception("Razorpay credentials (key_id/razorpay_key and key_secret/razorpay_secret) are missing.");
        }

        $this->api = new Api($keyId, $keySecret);
        $this->webhookSecret = $credentials['webhook_secret'] ?? '';
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $order = $this->api->order->create([
            'receipt' => $receipt,
            'amount' => $amount * 100, // Amount in paise
            'currency' => $currency,
            'notes' => $notes,
        ]);

        return [
            'provider' => 'Razorpay',
            'order_id' => $order['id'],
            'amount' => $order['amount'],
            'currency' => $order['currency'],
        ];
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        try {
            $this->api->utility->verifyWebhookSignature($payload, $signature, $this->webhookSecret);
            return true;
        } catch (SignatureVerificationError $e) {
            Log::error('Razorpay Webhook Signature Verification Failed: ' . $e->getMessage());
            return false;
        }
    }

    public function checkOrderStatus(string $orderId): string
    {
        try {
            $order = $this->api->order->fetch($orderId);
            if ($order['status'] === 'paid') {
                return 'paid';
            }
            return 'pending';
        } catch (\Exception $e) {
            Log::error("Razorpay Status Check Failed for {$orderId}: " . $e->getMessage());
            return 'failed';
        }
    }

    public function verifyPayment(array $paymentData): bool
    {
        try {
            $attributes = [
                'razorpay_order_id' => $paymentData['razorpay_order_id'],
                'razorpay_payment_id' => $paymentData['razorpay_payment_id'],
                'razorpay_signature' => $paymentData['razorpay_signature']
            ];
            $this->api->utility->verifyPaymentSignature($attributes);
            return true;
        } catch (\Exception $e) {
            Log::error("Razorpay Instant Verification Failed: " . $e->getMessage());
            return false;
        }
    }
}

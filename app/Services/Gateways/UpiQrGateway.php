<?php

namespace App\Services\Gateways;

class UpiQrGateway extends AbstractGateway
{
    protected string $upiId;
    protected string $merchantName;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'UPI QR',
            'region'       => 'India',
            'flow'         => 'qr',
            'currencies'   => ['INR'],
            'countries'    => ['IN'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => null,
            'fields'       => [
                ['key' => 'live_key_id',     'label' => 'UPI ID (e.g. school@okaxis)', 'help' => 'The VPA that will receive the payment.', 'type' => 'text', 'scope' => 'live', 'required' => true],
                ['key' => 'live_key_secret', 'label' => 'Merchant Name (e.g. Global School)', 'help' => 'Shown to the parent in their UPI app.', 'type' => 'text', 'scope' => 'live', 'required' => true],
            ],
            'setup_steps'  => [
                'Enter your school’s UPI ID (VPA) and the display name parents will see.',
                'A QR code is generated automatically; the parent pays with any UPI app and uploads proof, which you approve under Fees → Online Payments.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        // Map credentials: key_id = UPI ID, key_secret = Merchant Name
        $this->upiId = $credentials['key_id'] ?? '';
        $this->merchantName = $credentials['key_secret'] ?? '';
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        // 1. Generate Transaction Note
        $transactionNote = "Fee " . $receipt;

        // 2. Build the UPI String standard format
        // pa=Address, pn=Name, am=Amount, tr=RefId, tn=Note, cu=Currency
        $upiString = "upi://pay?pa={$this->upiId}&pn=" . urlencode($this->merchantName) . 
                     "&am={$amount}&cu={$currency}&tr={$receipt}&tn=" . urlencode($transactionNote);

        // 3. Generate QR Image URL (using public API for simplicity)
        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiString);

        return [
            'provider'   => 'UpiQr',
            'order_id'   => $receipt, // Local receipt is the order ID
            'amount'     => $amount * 100, // Normalized for consistency
            'currency'   => $currency,
            'upi_string' => $upiString,
            'qr_url'     => $qrUrl // <--- IMPORTANT: This key must match the controller
        ];
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        // UPI QR has no webhook and therefore no signature to check. Returning
        // true here would mean "any unsigned POST is authentic", so refuse.
        return false;
    }

    /**
     * A UPI QR payment lands directly in the school's own bank account — there is
     * no API to ask whether it arrived. It can only be confirmed by a human
     * looking at the transfer, so it can never satisfy an automated check.
     *
     * This previously returned true unconditionally, which let any caller credit
     * a wallet or mark an order paid without a single rupee moving.
     */
    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }

    public static function supportsInstantVerify(): bool
    {
        return false;
    }
}
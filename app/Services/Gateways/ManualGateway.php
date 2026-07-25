<?php

namespace App\Services\Gateways;

/**
 * Shared logic for OFFLINE / MANUAL payment methods (bank transfer, manual
 * mobile-money, etc.). There is no external API: the parent is shown payee
 * details + a reference, pays out-of-band, then uploads proof which the school
 * admin approves under Fees → Online Payments.
 *
 * Concrete subclasses (BankTransferGateway, MobileMoneyGateway) only declare
 * their own display name and the fields the school fills in.
 */
abstract class ManualGateway extends AbstractGateway
{
    protected array $details;

    public function __construct(array $credentials)
    {
        // All configured shared fields are the payee details to display.
        $this->details = $credentials;
    }

    /**
     * "Create order" for a manual method just returns the payee details to
     * render; nothing is charged until the admin approves the uploaded proof.
     */
    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $payee = [];
        foreach (static::schema()['fields'] as $field) {
            if (($field['key'] ?? null) === 'instructions') {
                continue;
            }
            $val = $this->details[$field['key']] ?? null;
            if (!empty($val)) {
                $payee[$field['label']] = $val;
            }
        }

        return [
            'provider'     => static::displayName(),
            'order_id'     => $receipt,
            'amount'       => (int) round($amount * 100),
            'currency'     => $currency,
            'manual'       => true,
            'payee'        => $payee,
            'instructions' => $this->details['instructions'] ?? null,
        ];
    }

    /** No webhook — payment is confirmed by admin approval of uploaded proof. */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    /** Verification is manual (admin approval), so never auto-succeed here. */
    public function verifyPayment(array $paymentData): bool
    {
        return false;
    }
}

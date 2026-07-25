<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;

/**
 * Wompi (Colombia — cards, PSE, Nequi, Bancolombia).
 *
 * Web Checkout is a signed GET redirect: the URL carries an integrity signature
 * = SHA256(reference + amountInCents + currency + integritySecret). Event
 * webhooks include a checksum over the declared signature.properties + timestamp
 * + events secret, verified in normalizeWebhook(). Amounts are ×100.
 */
class WompiGateway extends AbstractGateway
{
    protected string $publicKey;
    protected string $integritySecret;
    protected string $eventsSecret;
    protected string $checkoutUrl = 'https://checkout.wompi.co/p/';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Wompi',
            'region'       => 'Colombia',
            'flow'         => 'redirect',
            'currencies'   => ['COP'],
            'countries'    => ['CO'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // checksum is in the body
            'docs_url'     => 'https://docs.wompi.co/docs/colombia/widget-checkout-web/',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Public Key (pub_prod_…)',     'help' => 'Wompi Dashboard → Developers.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Integrity Secret (prod)',     'help' => 'Wompi → Developers → Integrity secret.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Public Key (pub_test_…)',     'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Integrity Secret (test)',     'help' => '', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'events_secret',      'label' => 'Events Secret',               'help' => 'Wompi → Developers → Events secret (for verifying webhooks).', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Public Key and Integrity Secret from Wompi → Developers into the matching mode below.',
                'Copy the Events Secret so we can verify event webhooks.',
                'Set the events URL shown below in Wompi → Developers → Events.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->publicKey       = trim((string) ($credentials['key_id'] ?? ''));
        $this->integritySecret = trim((string) ($credentials['key_secret'] ?? ''));
        $this->eventsSecret    = (string) ($credentials['events_secret'] ?? '');
        if ($this->publicKey === '' || $this->integritySecret === '') {
            throw new \Exception('Wompi Public Key / Integrity Secret is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $cur = strtoupper($currency);
        $amountInCents = (int) round($amount * 100);
        $signature = hash('sha256', $receipt . $amountInCents . $cur . $this->integritySecret);

        $query = http_build_query([
            'public-key'      => $this->publicKey,
            'currency'        => $cur,
            'amount-in-cents' => $amountInCents,
            'reference'       => $receipt,
            'redirect-url'    => $redirectUrl,
            'signature:integrity' => $signature,
        ]);

        return [
            'provider'     => 'Wompi',
            'order_id'     => $receipt,
            'checkout_url' => $this->checkoutUrl . '?' . $query,
        ];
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
        if (($payload['event'] ?? '') !== 'transaction.updated') {
            return null;
        }
        if ($this->eventsSecret !== '' && !$this->verifyChecksum($payload)) {
            return null;
        }

        $txn = $payload['data']['transaction'] ?? [];
        if (($txn['status'] ?? '') !== 'APPROVED') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $txn['reference'] ?? null,
            'payment_id' => (string) ($txn['id'] ?? ''),
            'amount'     => isset($txn['amount_in_cents']) ? ((float) $txn['amount_in_cents']) / 100 : null,
            'currency'   => $txn['currency'] ?? 'COP',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** checksum = SHA256( concat(values at signature.properties) + timestamp + eventsSecret ). */
    protected function verifyChecksum(array $payload): bool
    {
        $properties = $payload['signature']['properties'] ?? [];
        $received   = $payload['signature']['checksum'] ?? '';
        if (empty($properties) || $received === '') {
            return false;
        }
        $concat = '';
        foreach ($properties as $path) {
            $concat .= (string) data_get($payload['data'] ?? [], $path, '');
        }
        $concat .= (string) ($payload['timestamp'] ?? '') . $this->eventsSecret;

        return hash_equals(strtoupper(hash('sha256', $concat)), strtoupper((string) $received));
    }
}

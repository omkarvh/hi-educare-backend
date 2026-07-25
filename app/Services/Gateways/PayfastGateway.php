<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Payfast (South Africa) — signed form-POST redirect + ITN webhook.
 *
 * There is no server-side "create order" call: we build the signed parameter
 * set and let the parent's browser POST it to Payfast's process page (handled
 * by the existing checkout_post view via the `payu_params` key). Payfast then
 * POSTs an ITN to our webhook, which we verify by recomputing the MD5 signature.
 */
class PayfastGateway extends AbstractGateway
{
    protected string $merchantId;
    protected string $merchantKey;
    protected string $passphrase;
    protected string $processUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Payfast',
            'region'       => 'South Africa',
            'flow'         => 'redirect',
            'currencies'   => ['ZAR'],
            'countries'    => ['ZA'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'], // ITN signature is in the body; checked in normalizeWebhook()
            'docs_url'     => 'https://developers.payfast.co.za/docs',
            'fields'       => [
                ['key' => 'live_key_id',        'label' => 'Live Merchant ID',   'help' => 'Payfast Dashboard → Settings → Integration.', 'type' => 'text',     'scope' => 'live',    'required' => true],
                ['key' => 'live_key_secret',    'label' => 'Live Merchant Key',  'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Merchant ID','help' => 'From sandbox.payfast.co.za.', 'type' => 'text',  'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Merchant Key','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'passphrase',         'label' => 'Passphrase',         'help' => 'Set in Payfast → Settings; required for signature security.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your Merchant ID and Merchant Key from Payfast → Settings → Integration into the matching mode below.',
                'Set the same Passphrase here as in your Payfast security settings.',
                'Set the ITN (Notify) URL shown below in Payfast → Settings.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->merchantId  = trim((string) ($credentials['key_id'] ?? ''));
        $this->merchantKey = trim((string) ($credentials['key_secret'] ?? ''));
        $this->passphrase  = (string) ($credentials['passphrase'] ?? '');
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->processUrl = $mode === 'live'
            ? 'https://www.payfast.co.za/eng/process'
            : 'https://sandbox.payfast.co.za/eng/process';

        if ($this->merchantId === '' || $this->merchantKey === '') {
            throw new \Exception('Payfast Merchant ID / Key is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $params = [
            'merchant_id'  => $this->merchantId,
            'merchant_key' => $this->merchantKey,
            'return_url'   => (($notes['type'] ?? '') === 'fee_payment') ? route('parent.fees.success') : route('school.subscription.success'),
            'cancel_url'   => route('parent.fees.index'),
            'notify_url'   => route('webhooks.handle', ['provider' => 'payfast']),
            'm_payment_id' => $receipt,
            'amount'       => number_format($amount, 2, '.', ''),
            'item_name'    => $notes['title'] ?? 'School Fee Payment',
        ];
        $params['signature'] = $this->signature($params);

        return [
            'provider'     => 'Payfast',
            'order_id'     => $receipt,
            'checkout_url' => $this->processUrl,
            'payu_params'  => $params, // reuses the existing signed form-POST checkout view
        ];
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verifyPayment(array $paymentData): bool
    {
        return false; // Payfast confirms via ITN webhook
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $received = $payload['signature'] ?? '';
        $check = $payload;
        unset($check['signature']);
        if (!hash_equals($this->signature($check), (string) $received)) {
            Log::warning('Payfast ITN: signature mismatch.');
            return null;
        }

        if (($payload['payment_status'] ?? '') !== 'COMPLETE') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['m_payment_id'] ?? null,
            'payment_id' => (string) ($payload['pf_payment_id'] ?? ''),
            'amount'     => isset($payload['amount_gross']) ? (float) $payload['amount_gross'] : null,
            'currency'   => 'ZAR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    /** Payfast signature: URL-encoded key=value pairs (in order) + optional passphrase, MD5'd. */
    protected function signature(array $params): string
    {
        $pairs = [];
        foreach ($params as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            $pairs[] = $key . '=' . urlencode(trim((string) $value));
        }
        $str = implode('&', $pairs);
        if ($this->passphrase !== '') {
            $str .= '&passphrase=' . urlencode(trim($this->passphrase));
        }
        return md5($str);
    }
}

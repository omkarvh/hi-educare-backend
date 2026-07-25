<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * CinetPay (Francophone West & Central Africa — Orange Money, MTN MoMo, Moov,
 * Wave, cards). Côte d'Ivoire, Senegal, Cameroon, Mali, Burkina Faso, …
 *
 * We initialize a payment and redirect to payment_url. The notification is
 * confirmed by re-querying /payment/check (no fragile signature to match — the
 * status comes straight from CinetPay).
 */
class CinetpayGateway extends AbstractGateway
{
    protected string $apiKey;
    protected string $siteId;
    protected string $baseUrl = 'https://api-checkout.cinetpay.com/v2';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'CinetPay',
            'region'       => 'Francophone Africa',
            'flow'         => 'redirect',
            'currencies'   => ['XOF', 'XAF', 'CDF', 'GNF', 'USD'],
            'countries'    => ['CI', 'SN', 'CM', 'ML', 'BF', 'TG', 'CD'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://docs.cinetpay.com/api/1.0-en/checkout/initialisation',
            'fields'       => [
                ['key' => 'api_key', 'label' => 'API Key',  'help' => 'CinetPay dashboard → Integrations.', 'type' => 'password', 'scope' => 'shared', 'required' => true],
                ['key' => 'site_id', 'label' => 'Site ID',  'help' => 'CinetPay dashboard → Integrations.', 'type' => 'text',     'scope' => 'shared', 'required' => true],
            ],
            'setup_steps'  => [
                'Copy your API Key and Site ID from the CinetPay dashboard → Integrations.',
                'Set the notify URL shown below in your CinetPay settings.',
                'Note: XOF/XAF amounts must be whole numbers, multiples of 5.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $this->siteId = trim((string) ($credentials['site_id'] ?? ''));
        if ($this->apiKey === '' || $this->siteId === '') {
            throw new \Exception('CinetPay API Key / Site ID is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        // XOF/XAF/GNF/CDF are zero-decimal; XOF/XAF must be multiples of 5.
        $cur = strtoupper($currency);
        $intAmount = in_array($cur, ['XOF', 'XAF'], true) ? ((int) (round($amount / 5) * 5)) : (int) round($amount);

        $response = Http::acceptJson()->post($this->baseUrl . '/payment', [
            'apikey'         => $this->apiKey,
            'site_id'        => $this->siteId,
            'transaction_id' => $receipt,
            'amount'         => $intAmount,
            'currency'       => $cur,
            'description'    => $notes['title'] ?? 'School Fee Payment',
            'notify_url'     => route('webhooks.handle', ['provider' => 'cinetpay']),
            'return_url'     => $returnUrl,
            'channels'       => 'ALL',
        ]);

        if ($response->successful() && $response->json('data.payment_url')) {
            return [
                'provider'     => 'CinetPay',
                'order_id'     => $receipt,
                'checkout_url' => $response->json('data.payment_url'),
            ];
        }

        Log::error('CinetPay init failed: ' . $response->body());
        throw new \Exception('Could not initiate CinetPay payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return ['transaction_id' => $request->input('transaction_id') ?? $request->input('cpm_trans_id') ?? $request->input('order_id')];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $txn = $paymentData['transaction_id'] ?? null;
        $result = $txn ? $this->checkStatus($txn) : null;
        return $result !== null && ($result['data']['status'] ?? '') === 'ACCEPTED';
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $txn = $payload['cpm_trans_id'] ?? $payload['transaction_id'] ?? null;
        if (!$txn) {
            return null;
        }
        $result = $this->checkStatus($txn);
        $data = $result['data'] ?? null;
        if (!$data || ($data['status'] ?? '') !== 'ACCEPTED') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $txn,
            'payment_id' => (string) ($data['payment_token'] ?? $data['operator_id'] ?? $txn),
            'amount'     => isset($data['amount']) ? (float) $data['amount'] : null,
            'currency'   => $data['currency'] ?? null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function checkStatus(string $transactionId): ?array
    {
        try {
            $response = Http::acceptJson()->post($this->baseUrl . '/payment/check', [
                'apikey'         => $this->apiKey,
                'site_id'        => $this->siteId,
                'transaction_id' => $transactionId,
            ]);
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::error("CinetPay check failed for {$transactionId}: " . $e->getMessage());
            return null;
        }
    }
}

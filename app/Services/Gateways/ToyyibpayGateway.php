<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ToyyibPay (Malaysia — FPX online banking, cards).
 *
 * We create a bill and redirect to its bill page. The callback status is
 * re-confirmed with getBillTransactions (authoritative), so no signature to
 * match. Amounts are in sen (minor unit).
 */
class ToyyibpayGateway extends AbstractGateway
{
    protected string $secretKey;
    protected string $categoryCode;
    protected string $baseUrl;

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'ToyyibPay',
            'region'       => 'Malaysia',
            'flow'         => 'redirect',
            'currencies'   => ['MYR'],
            'countries'    => ['MY'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://toyyibpay.com/apireference/',
            'fields'       => [
                ['key' => 'live_key_secret',    'label' => 'Live User Secret Key',    'help' => 'ToyyibPay → Account Settings → User Secret Key.', 'type' => 'password', 'scope' => 'live',    'required' => true],
                ['key' => 'live_key_id',        'label' => 'Live Category Code',      'help' => 'Create a Category in ToyyibPay and paste its code.', 'type' => 'text', 'scope' => 'live', 'required' => true],
                ['key' => 'sandbox_key_secret', 'label' => 'Sandbox User Secret Key', 'help' => 'From dev.toyyibpay.com.', 'type' => 'password', 'scope' => 'sandbox', 'required' => false],
                ['key' => 'sandbox_key_id',     'label' => 'Sandbox Category Code',   'help' => '', 'type' => 'text', 'scope' => 'sandbox', 'required' => false],
            ],
            'setup_steps'  => [
                'Copy your User Secret Key and a Category Code from ToyyibPay into the matching mode below.',
                'The return and callback URLs shown below are submitted automatically with each bill.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->secretKey    = trim((string) ($credentials['key_secret'] ?? ''));
        $this->categoryCode = trim((string) ($credentials['key_id'] ?? ''));
        $mode = $credentials['_mode'] ?? 'sandbox';
        $this->baseUrl = $mode === 'live' ? 'https://toyyibpay.com' : 'https://dev.toyyibpay.com';

        if ($this->secretKey === '' || $this->categoryCode === '') {
            throw new \Exception('ToyyibPay Secret Key / Category Code is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $returnUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $response = Http::asForm()->post($this->baseUrl . '/index.php/api/createBill', [
            'userSecretKey'          => $this->secretKey,
            'categoryCode'           => $this->categoryCode,
            'billName'               => 'School Fee',
            'billDescription'        => $notes['title'] ?? ('Fee payment ' . $receipt),
            'billPriceSetting'       => 1,
            'billPayorInfo'          => 1,
            'billAmount'             => (int) round($amount * 100), // sen
            'billReturnUrl'          => $returnUrl,
            'billCallbackUrl'        => route('webhooks.handle', ['provider' => 'toyyibpay']),
            'billExternalReferenceNo'=> $receipt,
            'billTo'                 => $notes['buyer_name'] ?? 'Parent',
            'billEmail'              => $notes['email'] ?? 'parent@school.com',
            'billPhone'              => $notes['phone'] ?? '0000000000',
        ]);

        $billCode = $response->json('0.BillCode');
        if ($response->successful() && $billCode) {
            return [
                'provider'     => 'ToyyibPay',
                'order_id'     => $receipt, // billExternalReferenceNo comes back on the callback
                'checkout_url' => $this->baseUrl . '/' . $billCode,
            ];
        }

        Log::error('ToyyibPay createBill failed: ' . $response->body());
        throw new \Exception('Could not initiate ToyyibPay payment.');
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
        // status_id 1 = success; re-confirm with the bill's transactions.
        if ((string) ($payload['status'] ?? '') !== '1') {
            return null;
        }
        $billCode = $payload['billcode'] ?? null;
        if ($billCode && !$this->billIsPaid($billCode)) {
            Log::warning('ToyyibPay callback: bill not confirmed paid on re-check.');
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => $payload['order_id'] ?? null, // == billExternalReferenceNo
            'payment_id' => (string) ($payload['refno'] ?? ''),
            'amount'     => isset($payload['amount']) ? ((float) $payload['amount']) / 100 : null,
            'currency'   => 'MYR',
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function billIsPaid(string $billCode): bool
    {
        try {
            $response = Http::asForm()->post($this->baseUrl . '/index.php/api/getBillTransactions', [
                'userSecretKey' => $this->secretKey,
                'billCode'      => $billCode,
            ]);
            foreach ((array) $response->json() as $txn) {
                if ((string) ($txn['billpaymentStatus'] ?? '') === '1') {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            Log::error("ToyyibPay getBillTransactions failed for {$billCode}: " . $e->getMessage());
        }
        return false;
    }
}

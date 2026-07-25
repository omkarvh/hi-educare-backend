<?php

namespace App\Services\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * DPO Pay / DirectPay Online (pan-African — Kenya, Tanzania, Uganda, Zambia,
 * Zimbabwe, Botswana, Ghana, Rwanda, Namibia, and more).
 *
 * DPO uses a simple XML API: createToken → redirect to payv3.php?ID=token;
 * the return/notification is confirmed with verifyToken (authoritative, no
 * signature to match).
 */
class DpoGateway extends AbstractGateway
{
    protected string $companyToken;
    protected string $serviceType;
    protected string $apiUrl = 'https://secure.3gdirectpay.com/API/v6/';
    protected string $payUrl = 'https://secure.3gdirectpay.com/payv3.php';

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'DPO Pay',
            'region'       => 'Pan-Africa',
            'flow'         => 'redirect',
            'currencies'   => ['KES', 'TZS', 'UGX', 'ZMW', 'GHS', 'RWF', 'USD', 'ZAR'],
            'countries'    => ['KE', 'TZ', 'UG', 'ZM', 'ZW', 'BW', 'GH', 'RW', 'NA'],
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'docs_url'     => 'https://docs.dpopay.com/api/index.html',
            'fields'       => [
                ['key' => 'company_token', 'label' => 'Company Token', 'help' => 'DPO merchant portal → integration settings.', 'type' => 'password', 'scope' => 'shared', 'required' => true],
                ['key' => 'service_type',  'label' => 'Service Type',  'help' => 'The DPO Service Type ID for your account.', 'type' => 'text', 'scope' => 'shared', 'required' => true],
            ],
            'setup_steps'  => [
                'Copy your Company Token and a Service Type from your DPO merchant portal.',
                'The redirect and back URLs shown below are submitted automatically with each transaction.',
            ],
        ]);
    }

    public function __construct(array $credentials)
    {
        $this->companyToken = trim((string) ($credentials['company_token'] ?? ''));
        $this->serviceType  = trim((string) ($credentials['service_type'] ?? ''));
        if ($this->companyToken === '' || $this->serviceType === '') {
            throw new \Exception('DPO Company Token / Service Type is missing.');
        }
    }

    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array
    {
        $redirectUrl = (($notes['type'] ?? '') === 'fee_payment')
            ? route('parent.fees.success')
            : route('school.subscription.success');

        $xml = '<?xml version="1.0" encoding="utf-8"?>'
            . '<API3G>'
            . '<CompanyToken>' . htmlspecialchars($this->companyToken) . '</CompanyToken>'
            . '<Request>createToken</Request>'
            . '<Transaction>'
            . '<PaymentAmount>' . number_format($amount, 2, '.', '') . '</PaymentAmount>'
            . '<PaymentCurrency>' . htmlspecialchars(strtoupper($currency)) . '</PaymentCurrency>'
            . '<CompanyRef>' . htmlspecialchars($receipt) . '</CompanyRef>'
            . '<RedirectURL>' . htmlspecialchars($redirectUrl) . '</RedirectURL>'
            . '<BackURL>' . htmlspecialchars(route('parent.fees.index')) . '</BackURL>'
            . '</Transaction>'
            . '<Services><Service>'
            . '<ServiceType>' . htmlspecialchars($this->serviceType) . '</ServiceType>'
            . '<ServiceDescription>' . htmlspecialchars($notes['title'] ?? 'School Fee') . '</ServiceDescription>'
            . '<ServiceDate>' . now()->format('Y/m/d H:i') . '</ServiceDate>'
            . '</Service></Services>'
            . '</API3G>';

        $result = $this->postXml($xml);
        if ($result && (string) ($result->Result ?? '') === '000') {
            $token = (string) $result->TransToken;
            return [
                'provider'     => 'DPO Pay',
                'order_id'     => $receipt,
                'checkout_url' => $this->payUrl . '?ID=' . $token,
            ];
        }

        Log::error('DPO createToken failed: ' . ($result ? (string) ($result->ResultExplanation ?? '') : 'no response'));
        throw new \Exception('Could not initiate DPO payment.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true;
    }

    public function verificationPayload(Request $request): array
    {
        return [
            'token'  => $request->input('TransactionToken') ?? $request->input('TransID'),
            'ref'    => $request->input('CompanyRef') ?? $request->input('order_id'),
        ];
    }

    public function verifyPayment(array $paymentData): bool
    {
        $token = $paymentData['token'] ?? null;
        return $token ? ((string) ($this->verifyToken($token)?->Result ?? '') === '000') : false;
    }

    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        $token = $payload['TransactionToken'] ?? $payload['TransID'] ?? null;
        if (!$token) {
            return null;
        }
        $result = $this->verifyToken($token);
        // Result 000 = paid/verified.
        if (!$result || (string) ($result->Result ?? '') !== '000') {
            return null;
        }

        return [
            'purpose'    => 'fee_payment',
            'order_id'   => (string) ($result->CompanyRef ?? ($payload['CompanyRef'] ?? '')) ?: null,
            'payment_id' => (string) ($result->TransactionApproval ?? $token),
            'amount'     => isset($result->TransactionAmount) ? (float) $result->TransactionAmount : null,
            'currency'   => (string) ($result->TransactionCurrency ?? '') ?: null,
            'status'     => 'success',
            'meta'       => [],
        ];
    }

    protected function verifyToken(string $token): ?\SimpleXMLElement
    {
        $xml = '<?xml version="1.0" encoding="utf-8"?>'
            . '<API3G>'
            . '<CompanyToken>' . htmlspecialchars($this->companyToken) . '</CompanyToken>'
            . '<Request>verifyToken</Request>'
            . '<TransactionToken>' . htmlspecialchars($token) . '</TransactionToken>'
            . '</API3G>';
        return $this->postXml($xml);
    }

    protected function postXml(string $xml): ?\SimpleXMLElement
    {
        try {
            $response = Http::withBody($xml, 'application/xml')->post($this->apiUrl);
            if (!$response->successful()) {
                return null;
            }
            $parsed = @simplexml_load_string($response->body());
            return $parsed ?: null;
        } catch (\Throwable $e) {
            Log::error('DPO API call failed: ' . $e->getMessage());
            return null;
        }
    }
}

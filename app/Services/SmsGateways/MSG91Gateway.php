<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MSG91Gateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.msg91.com/api/sendhttp.php';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'countries'   => ['IN'],
            'features'    => ['dlt', 'unicode', 'bulk'],
            'docs_url'    => 'https://docs.msg91.com',
            'fields'      => [
                ['key' => 'auth_key',        'label' => 'Auth Key',        'help' => 'Found under Settings → API in your MSG91 dashboard.', 'type' => 'password', 'required' => true],
                ['key' => 'sender_id',       'label' => 'Sender ID',       'help' => '6-character DLT-approved Sender ID (India), e.g. MYSCHL.', 'type' => 'text', 'required' => true],
                ['key' => 'route',           'label' => 'Route',           'help' => 'MSG91 route — 4 = transactional.', 'type' => 'text', 'required' => false, 'default' => '4'],
                ['key' => 'country',         'label' => 'Country Code',    'help' => 'Numeric country code without "+", e.g. 91 for India.', 'type' => 'text', 'required' => false, 'default' => '91'],
                ['key' => 'dlt_template_id', 'label' => 'DLT Template ID', 'help' => 'Default DLT template ID. A per-message template ID (from the SMS template) overrides this.', 'type' => 'text', 'required' => false],
            ],
            'setup_steps' => [
                'Get your Auth Key and DLT-approved Sender ID from control.msg91.com.',
                'Route 4 is transactional; a DLT Template ID is required for transactional SMS to Indian numbers.',
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        $authKey  = $this->cred('auth_key');
        // Per-message DLT sender (from the approved template) overrides the stored default.
        $senderId = $message->senderId !== '' ? $message->senderId : $this->cred('sender_id');
        $route    = (string) $this->cred('route', '4');
        $country  = (string) $this->cred('country', '91');

        if (!$authKey || !$senderId) {
            Log::error('MSG91 Gateway could not be initialized. Auth Key or Sender ID missing.');

            return SmsResult::failed('MSG91 credentials missing (Auth Key or Sender ID).');
        }

        $recipient = $this->normalizeNumber($message->to, $country);

        $params = [
            'authkey' => $authKey,
            'mobiles' => $recipient,
            'message' => $message->body,
            'sender'  => $senderId,
            'route'   => $route,
            'country' => $country,
        ];

        // DLT template ID is mandatory for transactional SMS to Indian numbers.
        // Per-message binding (exact approved template) wins over the stored default.
        $dltTemplateId = $message->dltTemplateId !== ''
            ? $message->dltTemplateId
            : (string) $this->cred('dlt_template_id', '');

        if ($dltTemplateId !== '') {
            $params['DLT_TE_ID'] = $dltTemplateId;
        }

        try {
            $response = Http::asForm()
                ->withHeaders([
                    'authkey' => $authKey,
                    'Accept'  => 'application/json',
                ])
                ->post($this->apiUrl, $params);

            $body = trim($response->body());
            $this->lastResponseBody = $body;

            // On success MSG91 returns the request id (a long alphanumeric string).
            // On failure it returns a JSON body containing "type":"error".
            $isError = !$response->successful()
                || stripos($body, '"type":"error"') !== false
                || stripos($body, '"type": "error"') !== false;

            if ($isError) {
                Log::error("Failed to send MSG91 SMS to {$recipient}.", [
                    'status' => $response->status(),
                    'body'   => mb_substr($body, 0, 500),
                ]);

                return SmsResult::failed('MSG91 rejected the message.', $body);
            }

            Log::info("MSG91 SMS sent successfully to {$recipient}.", ['request_id' => $body]);

            return SmsResult::sent($body, $body);
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("MSG91 SMS Exception for {$recipient}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }

    /**
     * MSG91 expects numbers with the country code and no leading '+'.
     * A bare 10-digit number is prefixed with the configured country code.
     */
    protected function normalizeNumber(string $to, string $country): string
    {
        $digits = preg_replace('/\D+/', '', $to) ?? '';

        if ($country !== '' && strlen($digits) <= 10 && !str_starts_with($digits, $country)) {
            $digits = $country . $digits;
        }

        return $digits;
    }
}

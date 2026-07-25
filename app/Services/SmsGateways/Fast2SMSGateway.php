<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Fast2SMSGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://www.fast2sms.com/dev/bulkV2';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'countries'   => ['IN'],
            'features'    => ['dlt', 'bulk'],
            'docs_url'    => 'https://docs.fast2sms.com',
            'fields'      => [
                ['key' => 'api_key',         'label' => 'API Key',   'help' => 'From Fast2SMS dashboard → Dev API.', 'type' => 'password', 'required' => true],
                ['key' => 'route',           'label' => 'Route',     'help' => 'Quick SMS needs no DLT setup; DLT Manual sends via your registered sender + template.', 'type' => 'select', 'required' => true, 'default' => 'q', 'options' => ['q' => 'Quick SMS (no DLT)', 'dlt_manual' => 'DLT Manual']],
                ['key' => 'sender_id',       'label' => 'Sender ID', 'help' => 'DLT-approved 6-character sender (required for DLT Manual route).', 'type' => 'text', 'required' => false],
                ['key' => 'dlt_template_id', 'label' => 'Default DLT Template ID', 'help' => 'Used when the message carries no template binding of its own.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key')) {
            return $fail;
        }

        $route = (string) $this->cred('route', 'q');
        $params = [
            'route'   => $route,
            'message' => $message->body,
            'numbers' => $this->normalizeNumber($message->to),
        ];

        if ($route === 'dlt_manual') {
            $sender = $message->senderId !== '' ? $message->senderId : (string) $this->cred('sender_id', '');
            $templateId = $message->dltTemplateId !== ''
                ? $message->dltTemplateId
                : (string) $this->cred('dlt_template_id', '');

            if ($sender === '' || $templateId === '') {
                return SmsResult::failed('Fast2SMS DLT Manual route needs a Sender ID and a DLT Template ID.');
            }

            $params['sender_id']   = $sender;
            $params['template_id'] = $templateId;
        }

        try {
            $response = Http::withHeaders([
                'authorization' => (string) $this->cred('api_key'),
            ])->asForm()->timeout(15)->post($this->apiUrl, $params);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && $response->json('return') === true) {
                $requestId = $response->json('request_id');
                Log::info("Fast2SMS sent successfully to {$message->to}.", ['request_id' => $requestId]);

                return SmsResult::sent($requestId, $response->body());
            }

            Log::error("Fast2SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? 'Fast2SMS rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Fast2SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }

    /**
     * Fast2SMS expects bare 10-digit Indian numbers (no +91 prefix).
     */
    protected function normalizeNumber(string $to): string
    {
        $digits = $this->digitsOnly($to);

        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            $digits = substr($digits, -10);
        }

        return $digits;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SMSAPIGateway extends AbstractSmsGateway
{
    public static function displayName(): string
    {
        return 'SMSAPI';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Europe',
            'countries'   => ['PL', 'DE', 'CZ', 'SK'],
            'features'    => ['unicode', 'dlr', 'bulk'],
            'docs_url'    => 'https://www.smsapi.com/docs',
            'fields'      => [
                ['key' => 'api_token', 'label' => 'OAuth Token', 'help' => 'From SMSAPI panel → API Tokens.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',    'label' => 'Sender Name (optional)', 'help' => 'An approved sender name; leave blank for the default.', 'type' => 'text', 'required' => false],
                ['key' => 'base_url',  'label' => 'API Endpoint', 'help' => 'smsapi.com (international) or smsapi.pl (Poland).', 'type' => 'select', 'required' => true, 'default' => 'https://api.smsapi.com', 'options' => ['https://api.smsapi.com' => 'api.smsapi.com (International)', 'https://api.smsapi.pl' => 'api.smsapi.pl (Poland)']],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_token')) {
            return $fail;
        }

        $base = rtrim((string) $this->cred('base_url', 'https://api.smsapi.com'), '/');

        $params = [
            'to'      => $this->digitsOnly($message->to),
            'message' => $message->body,
            'format'  => 'json',
        ];
        $sender = $message->senderId !== '' ? $message->senderId : $this->cred('sender');
        if ($sender) {
            $params['from'] = $sender;
        }

        try {
            $response = Http::withToken((string) $this->cred('api_token'))
                ->asForm()->timeout(15)->post($base . '/sms.do', $params);

            $this->lastResponseBody = $response->body();

            // SMSAPI reports errors as {"error":code,"message":...} even on HTTP 200.
            if ($response->successful() && $response->json('error') === null && $response->json('list.0.id') !== null) {
                $id = (string) $response->json('list.0.id');
                Log::info("SMSAPI SMS sent successfully to {$message->to}.", ['id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("SMSAPI SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? 'SMSAPI rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("SMSAPI SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

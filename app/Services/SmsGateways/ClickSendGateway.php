<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClickSendGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://rest.clicksend.com/v3/sms/send';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'countries'   => ['AU', 'NZ', 'US', 'GB'],
            'features'    => ['unicode', 'dlr', 'bulk'],
            'docs_url'    => 'https://developers.clicksend.com/docs/rest/v3/#send-sms',
            'fields'      => [
                ['key' => 'username', 'label' => 'Username',      'help' => 'Your ClickSend account username.', 'type' => 'text', 'required' => true],
                ['key' => 'api_key',  'label' => 'API Key',       'help' => 'From ClickSend dashboard → API Credentials.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',   'label' => 'From (optional)', 'help' => 'A dedicated number or alphanumeric sender ID. Leave blank for a shared number.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('username', 'api_key')) {
            return $fail;
        }

        $payload = [
            'body' => $message->body,
            'to'   => $message->to,
        ];
        $from = $message->senderId !== '' ? $message->senderId : $this->cred('sender');
        if ($from) {
            $payload['from'] = $from;
        }

        try {
            $response = Http::withBasicAuth((string) $this->cred('username'), (string) $this->cred('api_key'))
                ->timeout(15)
                ->post($this->apiUrl, ['messages' => [$payload]]);

            $this->lastResponseBody = $response->body();

            $first = $response->json('data.messages.0') ?? [];

            if ($response->successful()
                && $response->json('response_code') === 'SUCCESS'
                && ($first['status'] ?? '') !== 'INVALID_RECIPIENT') {
                Log::info("ClickSend SMS sent successfully to {$message->to}.", ['message_id' => $first['message_id'] ?? null]);

                return SmsResult::sent($first['message_id'] ?? null, $response->body());
            }

            Log::error("ClickSend SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('response_msg') ?? 'ClickSend rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("ClickSend SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwoFactorGateway extends AbstractSmsGateway
{
    public static function displayName(): string
    {
        return '2Factor';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'countries'   => ['IN'],
            'features'    => [],
            'docs_url'    => 'https://2factor.in/v3/site/docs',
            'fields'      => [
                ['key' => 'api_key', 'label' => 'API Key',   'help' => 'From your 2factor.in dashboard.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'Sender ID', 'help' => 'DLT-approved 6-character sender. Message wording must match a template registered with 2Factor.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'sender')) {
            return $fail;
        }

        $url = 'https://2factor.in/API/V1/' . $this->cred('api_key') . '/ADDON_SERVICES/SEND/TSMS';

        try {
            $response = Http::asForm()->timeout(15)->post($url, [
                'From' => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'To'   => $this->digitsOnly($message->to),
                'Msg'  => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && strcasecmp((string) $response->json('Status'), 'Success') === 0) {
                $id = $response->json('Details');
                Log::info("2Factor SMS sent successfully to {$message->to}.", ['session_id' => $id]);

                return SmsResult::sent($id !== null ? (string) $id : null, $response->body());
            }

            Log::error("2Factor SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('Details') ?? '2Factor rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("2Factor SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

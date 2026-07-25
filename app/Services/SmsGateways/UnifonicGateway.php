<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UnifonicGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://el.cloud.unifonic.com/rest/SMS/messages';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Middle East',
            'countries'   => ['SA', 'AE', 'JO', 'EG'],
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://docs.unifonic.com',
            'fields'      => [
                ['key' => 'app_sid', 'label' => 'AppSid',      'help' => 'From your Unifonic (cloud.unifonic.com) application.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'Sender ID',   'help' => 'An approved Unifonic sender ID.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('app_sid', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, [
                'AppSid'    => $this->cred('app_sid'),
                'SenderID'  => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'Recipient' => $this->digitsOnly($message->to),
                'Body'      => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && in_array($response->json('success'), [true, 'true'], true)) {
                $id = $response->json('data.MessageID');
                Log::info("Unifonic SMS sent successfully to {$message->to}.", ['message_id' => $id]);

                return SmsResult::sent($id !== null ? (string) $id : null, $response->body());
            }

            Log::error("Unifonic SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? 'Unifonic rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Unifonic SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HubtelGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://sms.hubtel.com/v1/messages/send';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Africa',
            'countries'   => ['GH'],
            'features'    => ['dlr'],
            'docs_url'    => 'https://developers.hubtel.com',
            'fields'      => [
                ['key' => 'client_id',     'label' => 'Client ID',     'help' => 'From Hubtel → API Accounts.', 'type' => 'text', 'required' => true],
                ['key' => 'client_secret', 'label' => 'Client Secret', 'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',        'label' => 'Sender ID',     'help' => 'An approved Hubtel sender ID.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('client_id', 'client_secret', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::withBasicAuth((string) $this->cred('client_id'), (string) $this->cred('client_secret'))
                ->timeout(15)
                ->get($this->apiUrl, [
                    'from'    => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                    'to'      => '+' . $this->digitsOnly($message->to),
                    'content' => $message->body,
                ]);

            $this->lastResponseBody = $response->body();

            $status = $response->json('status');

            if ($response->successful() && ($status === 0 || $status === '0' || $response->json('messageId') !== null)) {
                $id = $response->json('messageId');
                Log::info("Hubtel SMS sent successfully to {$message->to}.", ['message_id' => $id]);

                return SmsResult::sent($id !== null ? (string) $id : null, $response->body());
            }

            Log::error("Hubtel SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed('Hubtel rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Hubtel SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

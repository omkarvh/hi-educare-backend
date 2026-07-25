<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SemaphoreGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.semaphore.co/api/v4/messages';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Philippines',
            'countries'   => ['PH'],
            'features'    => ['bulk'],
            'docs_url'    => 'https://semaphore.co/docs',
            'fields'      => [
                ['key' => 'api_key', 'label' => 'API Key',              'help' => 'From your semaphore.co account.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'Sender Name (optional)', 'help' => 'An approved sender name; leave blank for the default.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key')) {
            return $fail;
        }

        $params = [
            'apikey'  => $this->cred('api_key'),
            'number'  => $this->digitsOnly($message->to),
            'message' => $message->body,
        ];
        $sender = $message->senderId !== '' ? $message->senderId : $this->cred('sender');
        if ($sender) {
            $params['sendername'] = $sender;
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, $params);

            $this->lastResponseBody = $response->body();

            $first = $response->json('0') ?? [];

            if ($response->successful() && !empty($first['message_id'])) {
                Log::info("Semaphore SMS sent successfully to {$message->to}.", ['message_id' => $first['message_id']]);

                return SmsResult::sent((string) $first['message_id'], $response->body());
            }

            Log::error("Semaphore SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed('Semaphore rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Semaphore SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

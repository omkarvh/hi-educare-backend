<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyLkGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://app.notify.lk/api/v1/send';

    public static function displayName(): string
    {
        return 'Notify.lk';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Sri Lanka',
            'countries'   => ['LK'],
            'features'    => ['unicode'],
            'docs_url'    => 'https://developer.notify.lk',
            'fields'      => [
                ['key' => 'user_id',   'label' => 'User ID',   'help' => 'From notify.lk → Settings → API.', 'type' => 'text', 'required' => true],
                ['key' => 'api_key',   'label' => 'API Key',   'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender_id', 'label' => 'Sender ID', 'help' => 'Approved sender, or "NotifyDEMO" for testing.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('user_id', 'api_key', 'sender_id')) {
            return $fail;
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, [
                'user_id'   => $this->cred('user_id'),
                'api_key'   => $this->cred('api_key'),
                'sender_id' => $message->senderId !== '' ? $message->senderId : $this->cred('sender_id'),
                'to'        => $this->digitsOnly($message->to),
                'message'   => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && $response->json('status') === 'success') {
                Log::info("Notify.lk SMS sent successfully to {$message->to}.");

                return SmsResult::sent(null, $response->body());
            }

            Log::error("Notify.lk SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? 'Notify.lk rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Notify.lk SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SparrowSMSGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.sparrowsms.com/v2/sms/';

    public static function displayName(): string
    {
        return 'Sparrow SMS';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Nepal',
            'countries'   => ['NP'],
            'features'    => ['unicode'],
            'docs_url'    => 'https://docs.sparrowsms.com',
            'fields'      => [
                ['key' => 'token',  'label' => 'Token',           'help' => 'From your Sparrow SMS account.', 'type' => 'password', 'required' => true],
                ['key' => 'sender', 'label' => 'From (identity)', 'help' => 'Your approved Sparrow identity, e.g. Demo or your brand code.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('token', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, [
                'token' => $this->cred('token'),
                'from'  => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'to'    => $this->digitsOnly($message->to),
                'text'  => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && (int) ($response->json('response_code') ?? 0) === 200) {
                Log::info("Sparrow SMS sent successfully to {$message->to}.");

                return SmsResult::sent(null, $response->body());
            }

            Log::error("Sparrow SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('response') ?? 'Sparrow SMS rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Sparrow SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

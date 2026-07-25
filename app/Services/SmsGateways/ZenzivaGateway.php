<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZenzivaGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://console.zenziva.net/reguler/api/sendsms/';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Indonesia',
            'countries'   => ['ID'],
            'features'    => [],
            'docs_url'    => 'https://www.zenziva.id/dokumentasi-api',
            'fields'      => [
                ['key' => 'userkey', 'label' => 'User Key', 'help' => 'From your Zenziva console.', 'type' => 'text', 'required' => true],
                ['key' => 'passkey', 'label' => 'Pass Key', 'help' => '', 'type' => 'password', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('userkey', 'passkey')) {
            return $fail;
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, [
                'userkey' => $this->cred('userkey'),
                'passkey' => $this->cred('passkey'),
                'to'      => $this->digitsOnly($message->to),
                'message' => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && (string) ($response->json('status') ?? '') === '1') {
                $id = $response->json('messageId');
                Log::info("Zenziva SMS sent successfully to {$message->to}.", ['message_id' => $id]);

                return SmsResult::sent($id !== null ? (string) $id : null, $response->body());
            }

            Log::error("Zenziva SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('text') ?? 'Zenziva rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Zenziva SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

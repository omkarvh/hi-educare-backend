<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MsegatGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://www.msegat.com/gw/sendsms.php';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Middle East',
            'countries'   => ['SA', 'AE', 'KW', 'BH', 'QA', 'OM'],
            'features'    => ['unicode'],
            'docs_url'    => 'https://msegat.docs.apiary.io',
            'fields'      => [
                ['key' => 'username', 'label' => 'Username',  'help' => 'Your Msegat account username.', 'type' => 'text', 'required' => true],
                ['key' => 'api_key',  'label' => 'API Key',   'help' => 'From Msegat → Settings → API Key.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',   'label' => 'Sender Name', 'help' => 'An approved Msegat sender name.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('username', 'api_key', 'sender')) {
            return $fail;
        }

        // Arabic and other non-Latin content needs UTF8 encoding declared.
        $encoding = preg_match('/[^\x20-\x7E\r\n]/', $message->body) ? 'UTF8' : 'windows-1256';

        try {
            $response = Http::timeout(15)->post($this->apiUrl, [
                'userName'    => $this->cred('username'),
                'apiKey'      => $this->cred('api_key'),
                'numbers'     => $this->digitsOnly($message->to),
                'userSender'  => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'msg'         => $message->body,
                'msgEncoding' => $encoding,
            ]);

            $body = trim($response->body());
            $this->lastResponseBody = $body;

            $code = $response->json('code');

            // Msegat returns {"code":"1","message":"Success"} (or plain "1" on legacy).
            if ($response->successful() && ((string) $code === '1' || $body === '1' || strcasecmp((string) $response->json('message'), 'Success') === 0)) {
                Log::info("Msegat SMS sent successfully to {$message->to}.");

                return SmsResult::sent($response->json('id') !== null ? (string) $response->json('id') : null, $body);
            }

            Log::error("Msegat SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($body, 0, 500)]);

            return SmsResult::failed($response->json('message') ?? "Msegat response: {$body}", $body);
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Msegat SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

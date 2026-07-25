<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BeemGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://apisms.beem.africa/v1/send';

    public static function displayName(): string
    {
        return 'Beem Africa';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Africa',
            'countries'   => ['TZ', 'KE', 'UG', 'RW'],
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://docs.beem.africa/sms.html',
            'fields'      => [
                ['key' => 'api_key',    'label' => 'API Key',    'help' => 'From beem.africa → API & Integrations.', 'type' => 'text', 'required' => true],
                ['key' => 'secret_key', 'label' => 'Secret Key', 'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',     'label' => 'Sender Name', 'help' => 'An approved Beem sender name.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'secret_key', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::withBasicAuth((string) $this->cred('api_key'), (string) $this->cred('secret_key'))
                ->timeout(15)
                ->post($this->apiUrl, [
                    'source_addr' => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                    'encoding'    => 0,
                    'message'     => $message->body,
                    'recipients'  => [[
                        'recipient_id' => 1,
                        'dest_addr'    => $this->digitsOnly($message->to),
                    ]],
                ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && in_array($response->json('successful'), [true, 'true'], true)) {
                $id = $response->json('request_id');
                Log::info("Beem SMS sent successfully to {$message->to}.", ['request_id' => $id]);

                return SmsResult::sent($id !== null ? (string) $id : null, $response->body());
            }

            Log::error("Beem SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? 'Beem rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Beem SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

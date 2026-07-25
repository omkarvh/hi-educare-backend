<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClickatellGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://platform.clickatell.com/messages';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Africa',
            'countries'   => ['ZA', 'NG', 'KE'],
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://docs.clickatell.com',
            'fields'      => [
                ['key' => 'api_key', 'label' => 'API Key', 'help' => 'From a Clickatell Platform SMS integration.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'From (optional)', 'help' => 'A registered two-way number or sender ID; leave blank for the integration default.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key')) {
            return $fail;
        }

        $payload = [
            'content' => $message->body,
            'to'      => [$this->digitsOnly($message->to)],
        ];
        $from = $message->senderId !== '' ? $message->senderId : $this->cred('sender');
        if ($from) {
            $payload['from'] = $from;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => (string) $this->cred('api_key'),
                'Accept'        => 'application/json',
            ])->timeout(15)->post($this->apiUrl, $payload);

            $this->lastResponseBody = $response->body();

            $first = $response->json('messages.0') ?? [];

            if ($response->successful() && ($first['accepted'] ?? false)) {
                Log::info("Clickatell SMS sent successfully to {$message->to}.", ['id' => $first['apiMessageId'] ?? null]);

                return SmsResult::sent($first['apiMessageId'] ?? null, $response->body());
            }

            Log::error("Clickatell SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($first['error'] ?? $response->json('error') ?? 'Clickatell rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Clickatell SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

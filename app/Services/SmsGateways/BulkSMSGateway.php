<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BulkSMSGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.bulksms.com/v1/messages';

    public static function displayName(): string
    {
        return 'BulkSMS.com';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Africa',
            'countries'   => ['ZA', 'GB', 'US'],
            'features'    => ['unicode', 'dlr', 'bulk'],
            'docs_url'    => 'https://www.bulksms.com/developer/json/v1/',
            'fields'      => [
                ['key' => 'username', 'label' => 'Username / Token ID',      'help' => 'Your bulksms.com username, or an API token ID.', 'type' => 'text', 'required' => true],
                ['key' => 'password', 'label' => 'Password / Token Secret',  'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',   'label' => 'From (optional)',          'help' => 'A registered number or alphanumeric sender ID.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('username', 'password')) {
            return $fail;
        }

        $payload = [
            'to'   => '+' . $this->digitsOnly($message->to),
            'body' => $message->body,
        ];
        $from = $message->senderId !== '' ? $message->senderId : $this->cred('sender');
        if ($from) {
            $payload['from'] = $from;
        }

        try {
            $response = Http::withBasicAuth((string) $this->cred('username'), (string) $this->cred('password'))
                ->timeout(15)
                ->post($this->apiUrl, $payload);

            $this->lastResponseBody = $response->body();

            $first = $response->json('0') ?? [];

            if ($response->successful() && !empty($first['id'])) {
                Log::info("BulkSMS.com SMS sent successfully to {$message->to}.", ['id' => $first['id']]);

                return SmsResult::sent((string) $first['id'], $response->body());
            }

            Log::error("BulkSMS.com SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('detail') ?? "HTTP {$response->status()} from BulkSMS.com.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("BulkSMS.com SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OneWaySMSGateway extends AbstractSmsGateway
{
    public static function displayName(): string
    {
        return 'OneWaySMS';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Malaysia',
            'countries'   => ['MY', 'SG', 'TH', 'VN'],
            'features'    => [],
            'docs_url'    => 'https://onewaysms.com/api-sms',
            'fields'      => [
                ['key' => 'base_url',     'label' => 'Gateway URL', 'help' => 'The gateway host from your OneWaySMS account email (varies per account).', 'type' => 'text', 'required' => true, 'default' => 'https://gateway.onewaysms.com.my'],
                ['key' => 'api_username', 'label' => 'API Username', 'help' => '', 'type' => 'text', 'required' => true],
                ['key' => 'api_password', 'label' => 'API Password', 'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender_id',    'label' => 'Sender ID',    'help' => 'An approved sender ID.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('base_url', 'api_username', 'api_password', 'sender_id')) {
            return $fail;
        }

        $base = rtrim((string) $this->cred('base_url'), '/');

        try {
            $response = Http::timeout(15)->get($base . '/api.aspx', [
                'apiusername'  => $this->cred('api_username'),
                'apipassword'  => $this->cred('api_password'),
                'senderid'     => $message->senderId !== '' ? $message->senderId : $this->cred('sender_id'),
                'mobileno'     => $this->digitsOnly($message->to),
                'message'      => $message->body,
                'languagetype' => preg_match('/[^\x20-\x7E\r\n]/', $message->body) ? '2' : '1',
            ]);

            $body = trim($response->body());
            $this->lastResponseBody = $body;

            // OneWaySMS returns a numeric MT id: positive = accepted, negative = error code.
            $mtId = (int) $body;

            if ($response->successful() && $mtId > 0) {
                Log::info("OneWaySMS sent successfully to {$message->to}.", ['mt_id' => $mtId]);

                return SmsResult::sent((string) $mtId, $body);
            }

            Log::error("OneWaySMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($body, 0, 500)]);

            return SmsResult::failed("OneWaySMS error code: {$body}", $body);
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("OneWaySMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BulkSMSBDGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://bulksmsbd.net/api/smsapi';

    public static function displayName(): string
    {
        return 'BulkSMSBD';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Bangladesh',
            'countries'   => ['BD'],
            'features'    => ['unicode', 'bulk'],
            'docs_url'    => 'https://bulksmsbd.com/developer-api',
            'fields'      => [
                ['key' => 'api_key',   'label' => 'API Key',   'help' => 'From your bulksmsbd.net panel.', 'type' => 'password', 'required' => true],
                ['key' => 'sender_id', 'label' => 'Sender ID', 'help' => 'Your approved masking/non-masking sender.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'sender_id')) {
            return $fail;
        }

        try {
            $response = Http::timeout(15)->get($this->apiUrl, [
                'api_key'  => $this->cred('api_key'),
                'type'     => 'text',
                'number'   => $this->digitsOnly($message->to),
                'senderid' => $message->senderId !== '' ? $message->senderId : $this->cred('sender_id'),
                'message'  => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            $code = $response->json('response_code');

            // BulkSMSBD signals success with response_code 202.
            if ($response->successful() && (int) $code === 202) {
                Log::info("BulkSMSBD SMS sent successfully to {$message->to}.");

                return SmsResult::sent(null, $response->body());
            }

            Log::error("BulkSMSBD SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('error_message') ?? "BulkSMSBD response code: {$code}.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("BulkSMSBD SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

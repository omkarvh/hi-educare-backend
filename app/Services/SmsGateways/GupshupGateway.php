<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GupshupGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.gupshup.io/sm/api/v1/msg';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'countries'   => ['IN'],
            'features'    => ['unicode'],
            'docs_url'    => 'https://docs.gupshup.io',
            'fields'      => [
                ['key' => 'key_id',     'label' => 'API Key',       'help' => 'From the Gupshup dashboard.', 'type' => 'text', 'required' => true],
                ['key' => 'key_secret', 'label' => 'App Name',      'help' => 'The Gupshup app name (stored in the legacy key_secret slot).', 'type' => 'text', 'required' => true],
                ['key' => 'other',      'label' => 'Source Number', 'help' => 'Approved source/sender number, without "+".', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        $apiKey  = $this->cred('key_id');
        $appName = $this->cred('key_secret');
        $from    = $this->cred('other');

        if (!$apiKey || !$appName || !$from) {
            Log::error('Gupshup Gateway could not be initialized. Credentials missing.');

            return SmsResult::failed('Gupshup credentials missing (API Key, App Name, or Source Number).');
        }

        // Gupshup API requires the phone number without the leading '+'
        $recipient = ltrim($message->to, '+');

        try {
            $response = Http::withHeaders([
                'apiKey'       => $apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ])->asForm()->post($this->apiUrl, [
                'channel'     => 'sms',
                'source'      => $from,
                'destination' => $recipient,
                'message'     => $message->body,
                'src.name'    => $appName,
            ]);

            $this->lastResponseBody = $response->body();

            // Gupshup's success response is a 202 Accepted status.
            if ($response->successful() && $response->status() == 202) {
                Log::info("Gupshup SMS sent successfully to {$recipient}.");

                return SmsResult::sent($response->json('messageId'), $response->body());
            }

            Log::error("Failed to send Gupshup SMS to {$recipient}.", ['response' => $response->body()]);

            return SmsResult::failed('Gupshup rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Gupshup SMS Exception for {$recipient}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

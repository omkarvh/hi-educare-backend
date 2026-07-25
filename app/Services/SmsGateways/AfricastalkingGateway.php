<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AfricastalkingGateway extends AbstractSmsGateway
{
    public static function displayName(): string
    {
        return "Africa's Talking";
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Africa',
            'countries'   => ['KE', 'NG', 'UG', 'TZ', 'RW', 'MW', 'ZM', 'GH', 'CI', 'SN'],
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://developers.africastalking.com/docs/sms/overview',
            'fields'      => [
                ['key' => 'key_id',     'label' => 'Username',              'help' => "Your Africa's Talking username. Use \"sandbox\" for testing.", 'type' => 'text', 'required' => true],
                ['key' => 'key_secret', 'label' => 'API Key',               'help' => 'Found under Settings → API Key in your AT dashboard.', 'type' => 'password', 'required' => true],
                ['key' => 'other',      'label' => 'Sender ID / Shortcode', 'help' => "Optional. Leave blank to use Africa's Talking default sender.", 'type' => 'text', 'required' => false],
            ],
            'setup_steps' => [
                'Get your credentials from account.africastalking.com.',
                'Use "sandbox" as the username for testing.',
                'Phone numbers must be in international format (e.g. +254711XXXYYY).',
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        $username = (string) $this->cred('key_id', '');
        $apiKey   = (string) $this->cred('key_secret', '');
        $senderId = $this->cred('other');

        if ($username === '' || $apiKey === '') {
            Log::error("Africa's Talking Gateway: Username or API Key missing.");

            return SmsResult::failed("Africa's Talking credentials missing (Username or API Key).");
        }

        // Sandbox uses a different API endpoint
        $apiUrl = strtolower($username) === 'sandbox'
            ? 'https://api.sandbox.africastalking.com/version1/messaging'
            : 'https://api.africastalking.com/version1/messaging';

        $params = [
            'username' => $username,
            'to'       => $message->to,
            'message'  => $message->body,
        ];

        // Only include 'from' if a Sender ID is configured.
        // AT uses its default sender when 'from' is omitted.
        if ($senderId) {
            $params['from'] = $senderId;
        }

        try {
            $response = Http::withHeaders([
                'apiKey'       => $apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept'       => 'application/json',
            ])->asForm()->post($apiUrl, $params);

            $this->lastResponseBody = $response->body();

            if (!$response->successful()) {
                Log::error("Africa's Talking SMS HTTP error for {$message->to}.", [
                    'status' => $response->status(),
                    'body'   => mb_substr($response->body(), 0, 500),
                ]);

                return SmsResult::failed("HTTP {$response->status()} from Africa's Talking.", $response->body());
            }

            $recipients = $response->json('SMSMessageData.Recipients') ?? [];

            if (empty($recipients)) {
                Log::error("Africa's Talking SMS: No recipients in response for {$message->to}.", [
                    'response' => mb_substr($response->body(), 0, 500),
                ]);

                return SmsResult::failed('No recipients in provider response.', $response->body());
            }

            $statusCode = (int) ($recipients[0]['statusCode'] ?? 0);
            $status     = $recipients[0]['status'] ?? 'Unknown';

            // AT status codes: 100 = Processed (queued), 101 = Sent
            if ($statusCode === 100 || $statusCode === 101) {
                Log::info("Africa's Talking SMS sent successfully to {$message->to}.", [
                    'status'      => $status,
                    'status_code' => $statusCode,
                    'cost'        => $recipients[0]['cost'] ?? 'N/A',
                ]);

                return SmsResult::sent($recipients[0]['messageId'] ?? null, $response->body());
            }

            Log::warning("Africa's Talking SMS to {$message->to} failed with status: {$status}", [
                'status_code' => $statusCode,
                'response'    => mb_substr($response->body(), 0, 500),
            ]);

            return SmsResult::failed("Provider status: {$status}", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Africa's Talking SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

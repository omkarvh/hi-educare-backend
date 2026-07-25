<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MessageBirdGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://rest.messagebird.com/messages';

    public static function displayName(): string
    {
        return 'MessageBird (Bird)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://developers.messagebird.com/api/sms-messaging',
            'fields'      => [
                ['key' => 'access_key', 'label' => 'Live Access Key', 'help' => 'From the MessageBird dashboard → Developers → API access.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',     'label' => 'Originator',      'help' => 'A number or alphanumeric sender ID (max 11 chars).', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    /**
     * MessageBird status webhook (GET query): id + status
     * (delivered final-good; delivery_failed/expired final-bad).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        $id = (string) $request->input('id', '');
        $status = strtolower((string) $request->input('status', ''));

        if ($id === '' || $status === '') {
            return [];
        }

        if ($status === 'delivered') {
            return [['provider_message_id' => $id, 'delivered' => true, 'detail' => $status]];
        }

        if (in_array($status, ['delivery_failed', 'expired'], true)) {
            return [['provider_message_id' => $id, 'delivered' => false, 'detail' => $status]];
        }

        return [];
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('access_key', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'AccessKey ' . $this->cred('access_key'),
            ])->asForm()->timeout(15)->post($this->apiUrl, [
                'originator' => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'recipients' => $this->digitsOnly($message->to),
                'body'       => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful()) {
                $id = $response->json('id');
                Log::info("MessageBird SMS sent successfully to {$message->to}.", ['id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("MessageBird SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('errors.0.description') ?? "HTTP {$response->status()} from MessageBird.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("MessageBird SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

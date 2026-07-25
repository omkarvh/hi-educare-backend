<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelnyxGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.telnyx.com/v2/messages';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://developers.telnyx.com/docs/messaging',
            'fields'      => [
                ['key' => 'api_key',              'label' => 'API Key',                       'help' => 'A v2 API key from the Telnyx portal.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',               'label' => 'From (number or sender ID)',    'help' => 'A Telnyx number in E.164 format, or an approved alphanumeric ID.', 'type' => 'text', 'required' => true],
                ['key' => 'messaging_profile_id', 'label' => 'Messaging Profile ID (optional)', 'help' => 'Required when sending from an alphanumeric sender ID.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    /**
     * Telnyx webhook: JSON {data: {event_type: "message.finalized", payload:
     * {id, to: [{status}]}}} — per-recipient status delivered final-good;
     * delivery_failed/sending_failed final-bad.
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        if ((string) $request->input('data.event_type') !== 'message.finalized') {
            return [];
        }

        $id = (string) $request->input('data.payload.id', '');
        $status = strtolower((string) $request->input('data.payload.to.0.status', ''));

        if ($id === '' || $status === '') {
            return [];
        }

        if ($status === 'delivered') {
            return [['provider_message_id' => $id, 'delivered' => true, 'detail' => $status]];
        }

        if (in_array($status, ['delivery_failed', 'sending_failed', 'delivery_unconfirmed'], true)) {
            return [['provider_message_id' => $id, 'delivered' => false, 'detail' => $status]];
        }

        return [];
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'sender')) {
            return $fail;
        }

        $payload = [
            'from' => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
            'to'   => $message->to,
            'text' => $message->body,
        ];
        if ($profile = $this->cred('messaging_profile_id')) {
            $payload['messaging_profile_id'] = $profile;
        }

        try {
            $response = Http::withToken((string) $this->cred('api_key'))
                ->timeout(15)
                ->post($this->apiUrl, $payload);

            $this->lastResponseBody = $response->body();

            if ($response->successful()) {
                $id = $response->json('data.id');
                Log::info("Telnyx SMS sent successfully to {$message->to}.", ['id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("Telnyx SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('errors.0.detail') ?? "HTTP {$response->status()} from Telnyx.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Telnyx SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

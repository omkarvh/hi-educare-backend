<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InfobipGateway extends AbstractSmsGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr', 'bulk'],
            'docs_url'    => 'https://www.infobip.com/docs/api/channels/sms',
            'fields'      => [
                ['key' => 'base_url', 'label' => 'API Base URL', 'help' => 'Your personal Infobip endpoint, e.g. xxxxx.api.infobip.com (shown on the API-key page).', 'type' => 'text', 'required' => true],
                ['key' => 'api_key',  'label' => 'API Key',      'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',   'label' => 'Sender',       'help' => 'Registered number or alphanumeric sender ID.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    /**
     * Infobip delivery-report webhook: JSON {results: [{messageId, status:
     * {groupName}}]} — DELIVERED final-good; REJECTED/UNDELIVERABLE/EXPIRED
     * final-bad; PENDING ignored. One event per result (batched reports).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        $events = [];

        foreach ((array) $request->input('results', []) as $result) {
            $id = (string) ($result['messageId'] ?? '');
            $group = strtoupper((string) ($result['status']['groupName'] ?? ''));

            if ($id === '' || $group === '') {
                continue;
            }

            if ($group === 'DELIVERED') {
                $events[] = ['provider_message_id' => $id, 'delivered' => true, 'detail' => $group];
            } elseif (in_array($group, ['REJECTED', 'UNDELIVERABLE', 'EXPIRED'], true)) {
                $detail = $group . (!empty($result['status']['description']) ? ': ' . $result['status']['description'] : '');
                $events[] = ['provider_message_id' => $id, 'delivered' => false, 'detail' => $detail];
            }
        }

        return $events;
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('base_url', 'api_key', 'sender')) {
            return $fail;
        }

        $base = rtrim((string) $this->cred('base_url'), '/');
        if (!str_starts_with($base, 'http')) {
            $base = 'https://' . $base;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->cred('api_key'),
                'Accept'        => 'application/json',
            ])->timeout(15)->post($base . '/sms/2/text/advanced', [
                'messages' => [[
                    'from'         => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                    'destinations' => [['to' => $this->digitsOnly($message->to)]],
                    'text'         => $message->body,
                ]],
            ]);

            $this->lastResponseBody = $response->body();

            $first = $response->json('messages.0') ?? [];
            $groupName = $first['status']['groupName'] ?? null;

            if ($response->successful() && $groupName !== 'REJECTED') {
                Log::info("Infobip SMS sent successfully to {$message->to}.", ['message_id' => $first['messageId'] ?? null]);

                return SmsResult::sent($first['messageId'] ?? null, $response->body());
            }

            Log::error("Infobip SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($first['status']['description'] ?? 'Infobip rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Infobip SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

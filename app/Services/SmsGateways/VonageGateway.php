<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VonageGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://rest.nexmo.com/sms/json';

    public static function displayName(): string
    {
        return 'Vonage (Nexmo)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://developer.vonage.com/en/messaging/sms/overview',
            'fields'      => [
                ['key' => 'api_key',    'label' => 'API Key',    'help' => 'From the Vonage API dashboard.', 'type' => 'text', 'required' => true],
                ['key' => 'api_secret', 'label' => 'API Secret', 'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',     'label' => 'From (number or brand name)', 'help' => 'A Vonage number, or an alphanumeric sender ID where the destination country allows it.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    /**
     * Vonage DLR callback (GET or JSON POST): messageId + status
     * (delivered is final-good; failed/rejected/expired/undeliverable final-bad).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        $id = (string) ($request->input('messageId') ?? $request->input('message-id') ?? '');
        $status = strtolower((string) $request->input('status', ''));

        if ($id === '' || $status === '') {
            return [];
        }

        if ($status === 'delivered') {
            return [['provider_message_id' => $id, 'delivered' => true, 'detail' => $status]];
        }

        if (in_array($status, ['failed', 'rejected', 'expired', 'undeliverable'], true)) {
            $detail = $status . ($request->filled('err-code') ? ' (err ' . $request->input('err-code') . ')' : '');
            return [['provider_message_id' => $id, 'delivered' => false, 'detail' => $detail]];
        }

        return []; // buffered/accepted — not final
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'api_secret', 'sender')) {
            return $fail;
        }

        $params = [
            'api_key'    => $this->cred('api_key'),
            'api_secret' => $this->cred('api_secret'),
            'from'       => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
            'to'         => $this->digitsOnly($message->to),
            'text'       => $message->body,
        ];

        // Non-GSM content (e.g. Devanagari, Arabic) must be flagged as unicode.
        if (preg_match('/[^\x20-\x7E\r\n]/', $message->body)) {
            $params['type'] = 'unicode';
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, $params);
            $this->lastResponseBody = $response->body();

            $first = $response->json('messages.0') ?? [];

            if ($response->successful() && (string) ($first['status'] ?? '') === '0') {
                Log::info("Vonage SMS sent successfully to {$message->to}.", ['message_id' => $first['message-id'] ?? null]);

                return SmsResult::sent($first['message-id'] ?? null, $response->body());
            }

            Log::error("Vonage SMS failed for {$message->to}.", ['body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($first['error-text'] ?? 'Vonage rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Vonage SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

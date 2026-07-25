<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generic WA-panel gateway (SendWAPI / MPWA-style): POST {api_key, sender,
 * number, message[, footer]} to the panel URL. This is the legacy free-text
 * path WhatsAppChannel always used — ported verbatim, including the
 * sender-prefix number heuristic.
 */
class SendWapiGateway extends AbstractWhatsAppGateway
{
    public static function displayName(): string
    {
        return 'WA Panel (SendWAPI / MPWA)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'supports'    => ['free_text'],
            'docs_url'    => 'https://sendwapi.com',
            'fields'      => [
                ['key' => 'api_url', 'label' => 'API Endpoint URL',  'help' => 'Your panel\'s send-message endpoint.', 'type' => 'text', 'required' => true, 'default' => 'https://wa.multischoolerp.com/send-message'],
                ['key' => 'api_key', 'label' => 'API Key',           'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'Sender Number/ID',  'help' => 'The connected WhatsApp number, with country code (e.g. 919876543210).', 'type' => 'text', 'required' => true],
                ['key' => 'footer',  'label' => 'Footer Text',       'help' => 'Appended under each message by the panel.', 'type' => 'text', 'required' => false],
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('api_url', 'api_key', 'sender')) {
            return $fail;
        }

        $sender = (string) $this->cred('sender');
        $number = $this->normalizeWithSenderPrefix($message->to, $sender);

        $payload = [
            'api_key' => $this->cred('api_key'),
            'sender'  => $sender,
            'number'  => $number,
            'message' => $message->body,
        ];
        if ($footer = $this->cred('footer')) {
            $payload['footer'] = $footer;
        }

        try {
            $response = Http::timeout(15)->post((string) $this->cred('api_url'), $payload);
            $this->lastResponseBody = $response->body();

            // MPWA panels answer {"status":true|false, "msg": "..."} — an
            // explicit false inside HTTP 200 is a real failure.
            $bodyStatus = $response->json('status');

            if ($response->successful() && !in_array($bodyStatus, [false, 'false', 0, '0'], true)) {
                Log::info("[WA panel] message sent to {$number}.");

                return WhatsAppResult::sent(null, $response->body());
            }

            Log::error("[WA panel] send failed for {$number}.", [
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
            ]);

            return WhatsAppResult::failed(
                (string) ($response->json('msg') ?? $response->json('message') ?? "HTTP {$response->status()} from WA panel."),
                $response->body()
            );
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error('[WA panel] exception: ' . $e->getMessage(), ['to' => $number]);

            return WhatsAppResult::failed($e->getMessage());
        }
    }
}

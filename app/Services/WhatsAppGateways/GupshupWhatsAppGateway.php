<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GupshupWhatsAppGateway extends AbstractWhatsAppGateway
{
    protected string $apiUrl = 'https://api.gupshup.io/wa/api/v1/msg';

    public static function displayName(): string
    {
        return 'Gupshup WhatsApp';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'supports'    => ['free_text'],
            'docs_url'    => 'https://docs.gupshup.io/docs/whatsapp-api-overview',
            'fields'      => [
                ['key' => 'api_key',  'label' => 'API Key',       'help' => 'From the Gupshup dashboard.', 'type' => 'password', 'required' => true],
                ['key' => 'app_name', 'label' => 'App Name',      'help' => 'Your Gupshup WhatsApp app name.', 'type' => 'text', 'required' => true],
                ['key' => 'sender',   'label' => 'Source Number', 'help' => 'Your approved WhatsApp business number, with country code, no "+".', 'type' => 'text', 'required' => true],
            ],
            'setup_steps' => [
                'Session (free-text) messages only reach users inside the 24-hour window.',
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('api_key', 'app_name', 'sender')) {
            return $fail;
        }

        $destination = $this->digitsOnly($message->to);

        try {
            $response = Http::withHeaders([
                'apikey'       => (string) $this->cred('api_key'),
                'Content-Type' => 'application/x-www-form-urlencoded',
            ])->asForm()->timeout(15)->post($this->apiUrl, [
                'channel'     => 'whatsapp',
                'source'      => $this->digitsOnly((string) $this->cred('sender')),
                'destination' => $destination,
                'message'     => json_encode(['type' => 'text', 'text' => $message->body]),
                'src.name'    => $this->cred('app_name'),
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && strtolower((string) $response->json('status')) === 'submitted') {
                Log::info("[GupshupWA] message sent to {$destination}.", ['message_id' => $response->json('messageId')]);

                return WhatsAppResult::sent($response->json('messageId'), $response->body());
            }

            Log::error("[GupshupWA] send failed for {$destination}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return WhatsAppResult::failed($response->json('message') ?? 'Gupshup rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("[GupshupWA] exception for {$destination}: " . $e->getMessage());

            return WhatsAppResult::failed($e->getMessage());
        }
    }
}

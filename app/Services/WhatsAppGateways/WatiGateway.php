<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WatiGateway extends AbstractWhatsAppGateway
{
    public static function displayName(): string
    {
        return 'Wati';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'supports'    => ['free_text'],
            'docs_url'    => 'https://docs.wati.io',
            'fields'      => [
                ['key' => 'base_url', 'label' => 'API Endpoint', 'help' => 'Your tenant endpoint, e.g. https://live-server-12345.wati.io (shown under API Docs in Wati).', 'type' => 'text', 'required' => true],
                ['key' => 'token',    'label' => 'Access Token', 'help' => 'Bearer token from Wati → API Docs.', 'type' => 'password', 'required' => true],
            ],
            'setup_steps' => [
                'Session (free-text) messages only reach users inside the 24-hour window; use Wati broadcasts/templates otherwise.',
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('base_url', 'token')) {
            return $fail;
        }

        $to = $this->digitsOnly($message->to);
        $base = rtrim((string) $this->cred('base_url'), '/');

        try {
            $response = Http::withToken((string) $this->cred('token'))
                ->timeout(15)
                ->post($base . '/api/v1/sendSessionMessage/' . $to, [
                    'messageText' => $message->body,
                ]);

            $this->lastResponseBody = $response->body();

            $result = $response->json('result');

            if ($response->successful() && !in_array($result, [false, 'false'], true)) {
                Log::info("[Wati] message sent to {$to}.");

                return WhatsAppResult::sent(null, $response->body());
            }

            Log::error("[Wati] send failed for {$to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return WhatsAppResult::failed(
                is_string($response->json('info')) ? $response->json('info') : 'Wati rejected the message.',
                $response->body()
            );
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("[Wati] exception for {$to}: " . $e->getMessage());

            return WhatsAppResult::failed($e->getMessage());
        }
    }
}

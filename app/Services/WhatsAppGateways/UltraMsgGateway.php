<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UltraMsgGateway extends AbstractWhatsAppGateway
{
    public static function displayName(): string
    {
        return 'UltraMsg';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'supports'    => ['free_text'],
            'docs_url'    => 'https://docs.ultramsg.com',
            'fields'      => [
                ['key' => 'instance_id', 'label' => 'Instance ID', 'help' => 'e.g. instance12345, from your UltraMsg dashboard.', 'type' => 'text', 'required' => true],
                ['key' => 'token',       'label' => 'Token',       'help' => '', 'type' => 'password', 'required' => true],
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('instance_id', 'token')) {
            return $fail;
        }

        $to = $this->digitsOnly($message->to);
        $url = 'https://api.ultramsg.com/' . $this->cred('instance_id') . '/messages/chat';

        try {
            $response = Http::asForm()->timeout(15)->post($url, [
                'token' => $this->cred('token'),
                'to'    => $to,
                'body'  => $message->body,
            ]);

            $this->lastResponseBody = $response->body();

            $sent = $response->json('sent');

            if ($response->successful() && in_array($sent, [true, 'true'], true)) {
                Log::info("[UltraMsg] message sent to {$to}.", ['id' => $response->json('id')]);

                return WhatsAppResult::sent(
                    $response->json('id') !== null ? (string) $response->json('id') : null,
                    $response->body()
                );
            }

            Log::error("[UltraMsg] send failed for {$to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return WhatsAppResult::failed(
                is_string($response->json('error')) ? $response->json('error') : 'UltraMsg rejected the message.',
                $response->body()
            );
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("[UltraMsg] exception for {$to}: " . $e->getMessage());

            return WhatsAppResult::failed($e->getMessage());
        }
    }
}

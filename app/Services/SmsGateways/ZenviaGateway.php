<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZenviaGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.zenvia.com/v2/channels/sms/messages';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Latin America',
            'countries'   => ['BR', 'MX', 'AR', 'CO'],
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://zenvia.github.io/zenvia-openapi-spec/',
            'fields'      => [
                ['key' => 'api_token', 'label' => 'API Token', 'help' => 'From app.zenvia.com → API console → generate token.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',    'label' => 'From (identifier)', 'help' => 'The identifier of your Zenvia SMS sender integration.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_token', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::withHeaders([
                'X-API-TOKEN' => (string) $this->cred('api_token'),
            ])->timeout(15)->post($this->apiUrl, [
                'from'     => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'to'       => $this->digitsOnly($message->to),
                'contents' => [['type' => 'text', 'text' => $message->body]],
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && $response->json('id') !== null) {
                $id = (string) $response->json('id');
                Log::info("Zenvia SMS sent successfully to {$message->to}.", ['id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("Zenvia SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? "HTTP {$response->status()} from Zenvia.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Zenvia SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

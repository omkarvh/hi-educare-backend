<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TextLocalGateway extends AbstractSmsGateway
{
    protected string $apiUrl = 'https://api.textlocal.in/send/';

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'countries'   => ['IN'],
            'features'    => ['unicode', 'bulk'],
            'docs_url'    => 'https://api.textlocal.in/docs',
            'fields'      => [
                ['key' => 'api_key', 'label' => 'API Key',   'help' => 'From Textlocal → Settings → API Keys.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'Sender ID', 'help' => 'DLT-approved 6-character sender, e.g. TXTLCL. Message wording must match a registered template (matched server-side).', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'sender')) {
            return $fail;
        }

        try {
            $response = Http::asForm()->timeout(15)->post($this->apiUrl, [
                'apikey'  => $this->cred('api_key'),
                'numbers' => $this->digitsOnly($message->to),
                'message' => $message->body,
                'sender'  => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && $response->json('status') === 'success') {
                $id = $response->json('messages.0.id');
                Log::info("Textlocal SMS sent successfully to {$message->to}.", ['id' => $id]);

                return SmsResult::sent($id !== null ? (string) $id : null, $response->body());
            }

            Log::error("Textlocal SMS failed for {$message->to}.", ['body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('errors.0.message') ?? 'Textlocal rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Textlocal SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

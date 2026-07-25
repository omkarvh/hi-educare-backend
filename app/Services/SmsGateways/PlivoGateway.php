<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PlivoGateway extends AbstractSmsGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://www.plivo.com/docs/sms',
            'fields'      => [
                ['key' => 'auth_id',    'label' => 'Auth ID',    'help' => 'From the Plivo console overview page.', 'type' => 'text', 'required' => true],
                ['key' => 'auth_token', 'label' => 'Auth Token', 'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',     'label' => 'From (number or sender ID)', 'help' => 'A Plivo number, or an alphanumeric sender ID where allowed.', 'type' => 'text', 'required' => true],
            ],
        ]);
    }

    /**
     * Plivo delivery-report callback: MessageUUID + Status
     * (delivered final-good; undelivered/failed/rejected final-bad).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        $id = (string) ($request->input('MessageUUID') ?? $request->input('message_uuid') ?? '');
        $status = strtolower((string) ($request->input('Status') ?? $request->input('status') ?? ''));

        if ($id === '' || $status === '') {
            return [];
        }

        if ($status === 'delivered') {
            return [['provider_message_id' => $id, 'delivered' => true, 'detail' => $status]];
        }

        if (in_array($status, ['undelivered', 'failed', 'rejected'], true)) {
            return [['provider_message_id' => $id, 'delivered' => false, 'detail' => $status]];
        }

        return []; // queued/sent — not final
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('auth_id', 'auth_token', 'sender')) {
            return $fail;
        }

        $authId = $this->cred('auth_id');
        $url = "https://api.plivo.com/v1/Account/{$authId}/Message/";

        try {
            $response = Http::withBasicAuth($authId, (string) $this->cred('auth_token'))
                ->timeout(15)
                ->post($url, [
                    'src'  => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                    'dst'  => $this->digitsOnly($message->to),
                    'text' => $message->body,
                ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful()) {
                $uuid = $response->json('message_uuid.0');
                Log::info("Plivo SMS sent successfully to {$message->to}.", ['uuid' => $uuid]);

                return SmsResult::sent($uuid, $response->body());
            }

            Log::error("Plivo SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('error') ?? "HTTP {$response->status()} from Plivo.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Plivo SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

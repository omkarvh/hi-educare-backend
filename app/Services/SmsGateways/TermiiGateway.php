<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TermiiGateway extends AbstractSmsGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Africa',
            'countries'   => ['NG', 'GH', 'KE', 'ZA', 'CI'],
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://developers.termii.com',
            'fields'      => [
                ['key' => 'api_key',  'label' => 'API Key',   'help' => 'From the Termii dashboard.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',   'label' => 'Sender ID', 'help' => 'An approved Termii sender ID.', 'type' => 'text', 'required' => true],
                ['key' => 'base_url', 'label' => 'API Base URL', 'help' => 'Leave the default unless Termii assigns you a different endpoint.', 'type' => 'text', 'required' => false, 'default' => 'https://api.ng.termii.com'],
            ],
        ]);
    }

    /**
     * Termii DLR webhook: JSON with message_id + status ("DELIVERED" final-good;
     * failure texts like "Message Failed"/"Rejected"/"Expired"/"DND Active on
     * Phone Number" final-bad; "Sent" ignored as non-final).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        $id = (string) $request->input('message_id', '');
        $status = trim((string) $request->input('status', ''));

        if ($id === '' || $status === '' || strcasecmp($status, 'sent') === 0) {
            return [];
        }

        return [[
            'provider_message_id' => $id,
            'delivered'           => strcasecmp($status, 'delivered') === 0,
            'detail'              => $status,
        ]];
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('api_key', 'sender')) {
            return $fail;
        }

        $base = rtrim((string) $this->cred('base_url', 'https://api.ng.termii.com'), '/');

        try {
            $response = Http::timeout(15)->post($base . '/api/sms/send', [
                'api_key' => $this->cred('api_key'),
                'to'      => $this->digitsOnly($message->to),
                'from'    => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                'sms'     => $message->body,
                'type'    => 'plain',
                'channel' => 'generic',
            ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && $response->json('message_id') !== null) {
                $id = (string) $response->json('message_id');
                Log::info("Termii SMS sent successfully to {$message->to}.", ['message_id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("Termii SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('message') ?? 'Termii rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Termii SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KaleyraGateway extends AbstractSmsGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'India',
            'countries'   => ['IN', 'AE', 'SA'],
            'features'    => ['dlt', 'unicode', 'dlr'],
            'docs_url'    => 'https://developers.kaleyra.io',
            'fields'      => [
                ['key' => 'sid',     'label' => 'SID',       'help' => 'Your kaleyra.io account SID, e.g. HXIN...', 'type' => 'text', 'required' => true],
                ['key' => 'api_key', 'label' => 'API Key',   'help' => 'From kaleyra.io → Developers → API Keys.', 'type' => 'password', 'required' => true],
                ['key' => 'sender',  'label' => 'Sender ID', 'help' => 'DLT-approved sender, e.g. KLRHXA.', 'type' => 'text', 'required' => true],
                ['key' => 'type',    'label' => 'Message Type', 'help' => '', 'type' => 'select', 'required' => true, 'default' => 'TXN', 'options' => ['TXN' => 'Transactional', 'OTP' => 'OTP', 'MKT' => 'Marketing']],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('sid', 'api_key', 'sender')) {
            return $fail;
        }

        $url = 'https://api.kaleyra.io/v1/' . $this->cred('sid') . '/messages';

        $params = [
            'to'     => '+' . $this->digitsOnly($message->to),
            'sender' => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
            'type'   => (string) $this->cred('type', 'TXN'),
            'body'   => $message->body,
        ];

        // DLT binding: kaleyra.io accepts the registered template ID directly.
        if ($message->dltTemplateId !== '') {
            $params['template_id'] = $message->dltTemplateId;
        }

        try {
            $response = Http::withHeaders(['api-key' => (string) $this->cred('api_key')])
                ->asForm()->timeout(15)->post($url, $params);

            $this->lastResponseBody = $response->body();

            if ($response->successful() && $response->json('id') !== null) {
                $id = (string) $response->json('id');
                Log::info("Kaleyra SMS sent successfully to {$message->to}.", ['id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("Kaleyra SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('error.message') ?? 'Kaleyra rejected the message.', $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Kaleyra SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}

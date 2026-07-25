<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class TwilioWhatsAppGateway extends AbstractWhatsAppGateway
{
    public static function displayName(): string
    {
        return 'Twilio WhatsApp';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'supports'    => ['free_text'],
            'docs_url'    => 'https://www.twilio.com/docs/whatsapp',
            'fields'      => [
                ['key' => 'key_id',     'label' => 'Account SID',              'help' => '', 'type' => 'text', 'required' => true],
                ['key' => 'key_secret', 'label' => 'Auth Token',               'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',     'label' => 'WhatsApp-enabled Number',  'help' => 'E.164 format, e.g. +14155238886 (the Twilio sandbox or your approved number).', 'type' => 'text', 'required' => true],
            ],
            'setup_steps' => [
                'Free-text messages only reach users inside the 24-hour session window; business-initiated conversations need approved templates.',
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('key_id', 'key_secret', 'sender')) {
            return $fail;
        }

        $to = '+' . $this->digitsOnly($message->to);
        $from = '+' . $this->digitsOnly((string) $this->cred('sender'));

        try {
            $sent = (new Client($this->cred('key_id'), $this->cred('key_secret')))->messages->create(
                'whatsapp:' . $to,
                [
                    'from' => 'whatsapp:' . $from,
                    'body' => $message->body,
                ]
            );

            $this->lastResponseBody = $sent->sid;
            Log::info("[TwilioWA] message sent to {$to}.", ['sid' => $sent->sid]);

            return WhatsAppResult::sent($sent->sid);
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("[TwilioWA] send failed for {$to}: " . $e->getMessage());

            return WhatsAppResult::failed($e->getMessage());
        }
    }
}

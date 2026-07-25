<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use App\Services\Gateways\ThreeSixtyDialogGateway as ThreeSixtyDialogWhatsApp;

/**
 * 360dialog is a WhatsApp Business provider, not an SMS carrier — this
 * adapter exists because a 360dialog row lives in the sms_gateways table
 * and can be set as platform default. It delegates free-text sends to the
 * WhatsApp-domain class (app/Services/Gateways), which also handles the
 * approved-template sends used by WhatsAppChannel.
 */
class ThreeSixtyDialogGateway extends AbstractSmsGateway
{
    public static function displayName(): string
    {
        return '360dialog (WhatsApp)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'channel'     => 'whatsapp',
            'region'      => 'Global',
            'docs_url'    => 'https://docs.360dialog.com',
            'fields'      => [
                ['key' => 'key_id',    'label' => 'D360 API Key',   'help' => 'From the 360dialog hub.', 'type' => 'password', 'required' => true],
                ['key' => 'namespace', 'label' => 'WABA Namespace', 'help' => 'Required only for approved-template sends.', 'type' => 'text', 'required' => false],
            ],
            'setup_steps' => [
                'This provider delivers via WhatsApp, not SMS — recipients must be on WhatsApp.',
                'Free-text messages only reach users inside the 24-hour customer-care window; use approved templates otherwise.',
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        $gateway = new ThreeSixtyDialogWhatsApp($this->credentials);
        $ok = $gateway->send($message->to, $message->body);

        return $ok
            ? SmsResult::sent()
            : SmsResult::failed('360dialog rejected the message (see logs).');
    }
}

<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use App\Services\Gateways\ThreeSixtyDialogGateway as LegacyThreeSixtyDialog;

/**
 * 360dialog WhatsApp Business API — wraps the legacy class (which also
 * serves the sms_gateways adapter and the template path in WhatsAppChannel).
 */
class ThreeSixtyDialogGateway extends AbstractWhatsAppGateway
{
    public static function displayName(): string
    {
        return '360dialog (Official)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'supports'    => ['free_text', 'template'],
            'docs_url'    => 'https://docs.360dialog.com',
            'fields'      => [
                ['key' => 'key_id',    'label' => 'D360 API Key',   'help' => 'From the 360dialog hub.', 'type' => 'password', 'required' => true],
                ['key' => 'namespace', 'label' => 'WABA Namespace', 'help' => 'Required for approved-template sends.', 'type' => 'text', 'required' => false],
            ],
            'setup_steps' => [
                'Free-text messages only reach users inside the 24-hour customer-care window.',
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('key_id')) {
            return $fail;
        }

        $ok = (new LegacyThreeSixtyDialog($this->credentials))->send($message->to, $message->body);

        return $ok
            ? WhatsAppResult::sent()
            : WhatsAppResult::failed('360dialog rejected the message (see logs).');
    }

    public function sendTemplate(string $to, string $name, string $lang, array $components): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('key_id')) {
            return $fail;
        }

        $ok = (new LegacyThreeSixtyDialog($this->credentials))->sendTemplate($to, $name, $lang, $components);

        return $ok
            ? WhatsAppResult::sent()
            : WhatsAppResult::failed('360dialog rejected the template send (see logs).');
    }
}

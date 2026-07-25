<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use App\Exceptions\TransientWhatsAppException;
use App\Services\Gateways\MetaWhatsAppGateway;

/**
 * Official Meta Cloud (Graph) API — wraps the existing MetaWhatsAppGateway
 * service, which owns error classification (transient vs permanent).
 *
 * sendText() swallows transient errors into a failed result (the free-text
 * path never retries); sendTemplate() lets TransientWhatsAppException
 * propagate so the template path keeps its retry-policy semantics.
 */
class MetaCloudGateway extends AbstractWhatsAppGateway
{
    public static function displayName(): string
    {
        return 'Meta Cloud API (Official)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'supports'    => ['free_text', 'template'],
            'docs_url'    => 'https://developers.facebook.com/docs/whatsapp/cloud-api',
            'fields'      => [
                ['key' => 'phone_number_id',      'label' => 'Phone Number ID',       'help' => 'Meta Business Suite → WhatsApp → API Setup.', 'type' => 'text', 'required' => true],
                ['key' => 'access_token',         'label' => 'Permanent Access Token', 'help' => 'System-user token with whatsapp_business_messaging permission.', 'type' => 'password', 'required' => true],
                ['key' => 'default_country_code', 'label' => 'Default Country Code',  'help' => 'Prefixed to bare 10-digit numbers.', 'type' => 'text', 'required' => false, 'default' => '91'],
            ],
            'setup_steps' => [
                'Free-text messages only reach users inside the 24-hour customer-care window; alerts outside it need approved templates.',
            ],
        ]);
    }

    public function sendText(WhatsAppMessage $message): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('phone_number_id', 'access_token')) {
            return $fail;
        }

        try {
            $ok = app(MetaWhatsAppGateway::class)->sendText($this->credentials, $message->to, $message->body);

            return $ok
                ? WhatsAppResult::sent()
                : WhatsAppResult::failed('Meta rejected the message (see logs).');
        } catch (TransientWhatsAppException $e) {
            $this->lastResponseBody = $e->getMessage();

            return WhatsAppResult::failed('Transient Meta error: ' . $e->getMessage());
        }
    }

    /**
     * @throws TransientWhatsAppException on retryable Meta failures
     */
    public function sendTemplate(string $to, string $name, string $lang, array $components): WhatsAppResult
    {
        if ($fail = $this->missingCredentials('phone_number_id', 'access_token')) {
            return $fail;
        }

        $ok = app(MetaWhatsAppGateway::class)->sendTemplate($this->credentials, $to, $name, $lang, $components);

        return $ok
            ? WhatsAppResult::sent()
            : WhatsAppResult::failed('Meta rejected the template send (see logs).');
    }
}

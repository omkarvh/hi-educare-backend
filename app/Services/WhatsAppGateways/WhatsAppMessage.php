<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

/**
 * One outbound free-text (session) WhatsApp message. Approved-template sends
 * use AbstractWhatsAppGateway::sendTemplate() with explicit arguments instead
 * — templates carry provider-specific structure that doesn't belong here.
 */
final class WhatsAppMessage
{
    public function __construct(
        public readonly string $to,
        public readonly string $body,
    ) {
    }
}

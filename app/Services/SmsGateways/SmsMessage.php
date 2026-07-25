<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

/**
 * One outbound SMS. Every provider receives the SAME object, so per-message
 * DLT bindings (Indian regulatory) and sender overrides reach all gateways —
 * previously only CustomGateway accepted them and the rest silently dropped
 * them via PHP's extra-argument tolerance.
 */
final class SmsMessage
{
    public function __construct(
        public readonly string $to,
        public readonly string $body,
        public readonly string $dltTemplateId = '',
        public readonly string $dltPeId = '',
        public readonly string $senderId = '',
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

/**
 * Outcome of one WhatsApp send — mirror of the SMS side's SmsResult.
 * `ok` means the provider accepted the message, not that it was delivered.
 */
final class WhatsAppResult
{
    private function __construct(
        public readonly bool $ok,
        public readonly ?string $providerMessageId,
        public readonly ?string $error,
        public readonly ?string $raw,
    ) {
    }

    public static function sent(?string $providerMessageId = null, ?string $raw = null): self
    {
        return new self(true, $providerMessageId, null, self::clip($raw));
    }

    public static function failed(?string $error = null, ?string $raw = null): self
    {
        return new self(false, null, $error, self::clip($raw));
    }

    private static function clip(?string $raw): ?string
    {
        return $raw !== null ? mb_substr($raw, 0, 1000) : null;
    }
}

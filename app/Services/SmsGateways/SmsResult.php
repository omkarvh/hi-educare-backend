<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

/**
 * Outcome of one send. `ok` means the provider ACCEPTED the message (HTTP
 * level) — not that it was delivered. `providerMessageId` is the provider's
 * handle for delivery-report lookups (persisted for DLR reconciliation in a
 * later phase). `raw` keeps a truncated provider response so test tools can
 * show the provider's own words instead of a generic failure.
 */
final class SmsResult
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

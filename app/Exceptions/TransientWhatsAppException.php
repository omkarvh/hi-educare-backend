<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Signals a TRANSIENT WhatsApp send failure (rate limit, pair/spam rate, HTTP
 * 429/5xx, connect/timeout) that is worth retrying — as opposed to a permanent
 * failure (bad token, template paused, param mismatch, undeliverable recipient)
 * which must not be retried.
 *
 * Carries the raw Meta `error` payload so callers can log error.code /
 * error_subcode / fbtrace_id for Meta support without re-parsing.
 *
 * See docs/notification-templates-plan.md §3 (error classification + retry).
 */
class TransientWhatsAppException extends RuntimeException
{
    /** @var array<string, mixed> */
    public array $metaError;

    /**
     * @param array<string, mixed> $metaError  Meta's `error` object (or [] for network errors).
     */
    public function __construct(string $message = '', array $metaError = [], ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->metaError = $metaError;
    }

    public function fbtraceId(): ?string
    {
        return $this->metaError['fbtrace_id'] ?? null;
    }

    public function metaCode(): ?int
    {
        return isset($this->metaError['code']) ? (int) $this->metaError['code'] : null;
    }
}

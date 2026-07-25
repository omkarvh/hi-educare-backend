<?php

namespace App\Support;

/**
 * Outcome of an ExamGateService visibility check. Carries a machine-readable
 * `code` (for branching / analytics) and a human `reason` (for UI messaging).
 */
class GateResult
{
    public function __construct(
        public readonly bool $allowed,
        public readonly string $code = 'ok',
        public readonly string $reason = '',
    ) {
    }

    public static function allow(string $code = 'ok', string $reason = ''): self
    {
        return new self(true, $code, $reason);
    }

    public static function deny(string $code, string $reason): self
    {
        return new self(false, $code, $reason);
    }

    public function denied(): bool
    {
        return !$this->allowed;
    }
}

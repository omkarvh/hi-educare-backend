<?php

namespace App\Services\Asset;

use RuntimeException;

/**
 * Domain-level exception for the Asset Management module.
 *
 * Thrown by the Asset* services when a business rule is violated (illegal state
 * transition, invalid depreciation config, etc.). Controllers catch this at the
 * boundary and surface $e->getMessage() as a friendly flash — never a 500.
 */
class AssetException extends RuntimeException
{
    public static function make(string $message): self
    {
        return new self($message);
    }
}

<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Thrown when M-Pesa OAuth token authentication fails after retries.
 */
class MpesaAuthException extends \RuntimeException
{
    public function __construct(string $message = 'M-Pesa authentication failed.', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

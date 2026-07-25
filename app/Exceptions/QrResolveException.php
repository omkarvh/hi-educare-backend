<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a scanned QR/barcode payload cannot be safely resolved to a
 * student or staff record. Carries a machine-readable reason code so the
 * controller can return a precise, localizable message.
 */
class QrResolveException extends Exception
{
    public const INVALID         = 'invalid';          // malformed / bad signature
    public const WRONG_SCHOOL    = 'wrong_school';     // token belongs to another tenant
    public const AMBIGUOUS       = 'ambiguous';        // plain code matched both a student and staff
    public const NOT_FOUND       = 'not_found';        // no matching active record
    public const SIGNED_REQUIRED = 'signed_required';  // strict mode: plain codes rejected
    public const INACTIVE        = 'inactive';         // record exists but is not active

    public string $reason;

    public function __construct(string $reason, string $message = '')
    {
        $this->reason = $reason;
        parent::__construct($message !== '' ? $message : $reason);
    }
}

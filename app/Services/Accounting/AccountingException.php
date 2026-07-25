<?php

namespace App\Services\Accounting;

use RuntimeException;

/**
 * Thrown when an accounting invariant is violated — an unbalanced journal,
 * a post into a locked financial year, an empty voucher, etc. Always thrown
 * inside the caller's database transaction so the whole operation rolls back.
 */
class AccountingException extends RuntimeException
{
}

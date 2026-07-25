<?php

namespace App\Services\Academic;

use RuntimeException;

/**
 * Thrown when a year-end rollover request is invalid (bad sessions, a mapping
 * that points outside the school, same source/target, etc.). Caught at the
 * controller boundary and shown as a friendly message — never a 500.
 */
class RolloverException extends RuntimeException
{
}

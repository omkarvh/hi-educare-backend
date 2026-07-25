<?php

namespace App\Services\Academic;

use RuntimeException;

/**
 * Thrown when code requires a current academic session but the school has none.
 *
 * Centralising this as a typed exception lets a single handler
 * (see bootstrap/app.php) turn the "no current session" condition into a
 * friendly message instead of the ~70 raw 500s that scattered
 * `AcademicSession::where('is_current', true)->firstOrFail()` calls produce.
 */
class NoCurrentSessionException extends RuntimeException
{
}

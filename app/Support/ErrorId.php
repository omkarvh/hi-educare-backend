<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Support-friendly error reporting: log the full exception under a short
 * reference ID and give the user only that ID — never raw exception text
 * (which leaks server paths, SQL, and credentials hints).
 *
 * Support workflow: user reports the ID, we grep the log for it.
 */
class ErrorId
{
    /**
     * Log the exception with a generated reference ID and return the ID.
     */
    public static function report(string $context, \Throwable $e): string
    {
        // 8 chars from an alphabet without 0/O/1/I/L — easy to read over the phone.
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $id = '';
        for ($i = 0; $i < 8; $i++) {
            $id .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        Log::error("[ERR-{$id}] {$context}: {$e->getMessage()}", [
            'error_id' => $id,
            'exception' => get_class($e),
            'file' => $e->getFile() . ':' . $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        return $id;
    }

    /**
     * Log the exception and return a safe, user-facing message.
     */
    public static function userMessage(string $context, \Throwable $e): string
    {
        $id = self::report($context, $e);

        return ucfirst($context) . ' failed. Error ID: ERR-' . $id
            . ' — share this ID with support to get help fast.';
    }
}

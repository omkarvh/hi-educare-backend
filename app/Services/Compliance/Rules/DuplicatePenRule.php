<?php

namespace App\Services\Compliance\Rules;

use Illuminate\Database\Eloquent\Model;

/**
 * Flags PEN numbers shared by more than one student in the school. Relies on
 * $ctx['pen_counts'] precomputed once by the engine (pen => count).
 */
class DuplicatePenRule extends BaseRule
{
    public function key(): string
    {
        return 'duplicate_pen';
    }

    public function label(): string
    {
        return 'Duplicate PEN number';
    }

    public function appliesTo(): string
    {
        return 'student';
    }

    public function severity(): string
    {
        return self::SEVERITY_ERROR;
    }

    public function check(Model $record, array $ctx): ?string
    {
        $pen = trim((string) $record->pen_number);
        if ($pen === '') {
            return null; // absence is handled elsewhere; this rule is about clashes
        }
        $count = $ctx['pen_counts'][$pen] ?? 0;
        return $count > 1 ? "PEN '{$pen}' is used by {$count} students." : null;
    }
}

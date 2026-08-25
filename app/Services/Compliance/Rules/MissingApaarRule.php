<?php

namespace App\Services\Compliance\Rules;

use Illuminate\Database\Eloquent\Model;

/** Flags students without an APAAR ID (or with a malformed one). */
class MissingApaarRule extends BaseRule
{
    public function key(): string
    {
        return 'missing_apaar';
    }

    public function label(): string
    {
        return 'Missing / invalid APAAR ID';
    }

    public function appliesTo(): string
    {
        return 'student';
    }

    public function check(Model $record, array $ctx): ?string
    {
        $apaar = trim((string) $record->apaar_id);
        if ($apaar === '') {
            return 'APAAR ID is not set.';
        }
        if (!preg_match('/^\d{12}$/', $apaar)) {
            return 'APAAR ID must be exactly 12 digits.';
        }
        return null;
    }
}

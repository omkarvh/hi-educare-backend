<?php

namespace App\Services\Compliance\Rules;

use Illuminate\Database\Eloquent\Model;

/** Flags bank IFSC codes that do not match the RBI format (AAAA0NNNNNN). */
class InvalidIfscRule extends BaseRule
{
    public function key(): string
    {
        return 'invalid_ifsc';
    }

    public function label(): string
    {
        return 'Invalid IFSC code';
    }

    public function appliesTo(): string
    {
        return 'student';
    }

    public function check(Model $record, array $ctx): ?string
    {
        $ifsc = strtoupper(trim((string) $record->ifsc_code));
        if ($ifsc === '') {
            return null;
        }
        return preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)
            ? null
            : "IFSC '{$ifsc}' is not in the valid format (e.g. SBIN0001234).";
    }
}

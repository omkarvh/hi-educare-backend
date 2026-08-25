<?php

namespace App\Services\Compliance\Rules;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** Flags missing or implausible dates of birth (age outside 2–25 years). */
class DobAgeMismatchRule extends BaseRule
{
    public function key(): string
    {
        return 'dob_age_mismatch';
    }

    public function label(): string
    {
        return 'Missing / implausible date of birth';
    }

    public function appliesTo(): string
    {
        return 'student';
    }

    public function check(Model $record, array $ctx): ?string
    {
        if (empty($record->date_of_birth)) {
            return 'Date of birth is not set.';
        }

        try {
            $age = Carbon::parse($record->date_of_birth)->age;
        } catch (\Throwable) {
            return 'Date of birth is not a valid date.';
        }

        if ($age < 2 || $age > 25) {
            return "Age ({$age}) is outside the expected 2–25 range — check the date of birth.";
        }
        return null;
    }
}

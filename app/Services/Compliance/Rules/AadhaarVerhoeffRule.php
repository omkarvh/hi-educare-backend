<?php

namespace App\Services\Compliance\Rules;

use Illuminate\Database\Eloquent\Model;

/**
 * Flags 12-digit Aadhaar numbers that fail the Verhoeff checksum (data-entry
 * errors). Checks the student's own national ID and both parents' Aadhaar.
 * Values that are not 12 digits are skipped (a different rule handles format).
 */
class AadhaarVerhoeffRule extends BaseRule
{
    public function key(): string
    {
        return 'aadhaar_verhoeff';
    }

    public function label(): string
    {
        return 'Invalid Aadhaar checksum';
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
        $bad = [];
        foreach ([
            'National ID / Aadhaar' => $record->national_id_number,
            'Father Aadhaar'        => $record->father_aadhaar,
            'Mother Aadhaar'        => $record->mother_aadhaar,
        ] as $label => $value) {
            $value = preg_replace('/\s+/', '', (string) $value);
            if (preg_match('/^\d{12}$/', $value) && !Verhoeff::isValid($value)) {
                $bad[] = $label;
            }
        }

        return $bad ? ('Failed Aadhaar checksum: ' . implode(', ', $bad) . '.') : null;
    }
}

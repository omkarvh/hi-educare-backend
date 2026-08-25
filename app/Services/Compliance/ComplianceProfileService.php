<?php

namespace App\Services\Compliance;

use App\Models\ComplianceProfile;
use App\Models\School;
use App\Services\Compliance\Packs\FieldDefinition;

/**
 * Reads/writes the School Compliance Profile and applies the storage binding for
 * the SCHOOL owner type:
 *
 *   - storage = column  → a real column on school_compliance_profiles
 *                         (udise_code, affiliation_no, …)
 *   - storage = custom  → the profile's `extra` JSON blob, keyed by field key
 *
 * This is the single consistent read path Phase 4 government reports use for
 * school-level pack fields, regardless of where a field is physically stored.
 * (student/staff value binding via custom_field_values lands in Phase 3.)
 */
class ComplianceProfileService
{
    public function __construct(private FieldLayerService $fields)
    {
    }

    /** The school's profile row, created on first access. */
    public function forSchool(School $school): ComplianceProfile
    {
        return ComplianceProfile::firstOrCreate(['school_id' => $school->id]);
    }

    /**
     * Read one active school-level pack field's value through the binding.
     */
    public function readFieldValue(ComplianceProfile $profile, array $resolvedField): mixed
    {
        if (($resolvedField['storage'] ?? FieldDefinition::STORAGE_CUSTOM) === FieldDefinition::STORAGE_COLUMN) {
            $col = $resolvedField['column'] ?? $resolvedField['key'];
            return $profile->getAttribute($col);
        }
        $extra = $profile->extra ?? [];
        return $extra[$resolvedField['key']] ?? null;
    }

    /**
     * Values for every active school-level pack field, keyed by field key.
     *
     * @return array<string, mixed>
     */
    public function fieldValues(School $school): array
    {
        $profile = $this->forSchool($school);
        $out = [];
        foreach ($this->fields->activeFields($school, FieldDefinition::APPLIES_SCHOOL, includeHidden: true) as $f) {
            $out[$f['key']] = $this->readFieldValue($profile, $f);
        }
        return $out;
    }

    /**
     * Write active school-level pack field values through the binding. Column
     * fields go to their column; custom fields merge into `extra`. Unknown keys
     * are ignored. Returns the saved profile.
     *
     * @param array<string, mixed> $values field key => value
     */
    public function saveFieldValues(School $school, array $values): ComplianceProfile
    {
        $profile = $this->forSchool($school);
        $active = $this->fields->activeFields($school, FieldDefinition::APPLIES_SCHOOL, includeHidden: true)->keyBy('key');
        $extra = $profile->extra ?? [];

        foreach ($values as $key => $value) {
            $field = $active->get($key);
            if (!$field) {
                continue;
            }
            if ($field['storage'] === FieldDefinition::STORAGE_COLUMN) {
                $profile->setAttribute($field['column'] ?? $key, $value === '' ? null : $value);
            } else {
                if ($value === '' || $value === null) {
                    unset($extra[$key]);
                } else {
                    $extra[$key] = $value;
                }
            }
        }

        $profile->extra = $extra;
        $profile->save();

        return $profile;
    }
}

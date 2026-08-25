<?php

namespace App\Services\Compliance\Packs;

/**
 * A single compliance field declared by a Pack.
 *
 * This is the atom of the unified field layer. A field can be backed by two
 * kinds of storage (see $storage):
 *
 *   - 'column' : a real column on the owning table (students / staff /
 *                school_compliance_profiles). Used for HOT fields that need
 *                uniqueness, indexing or heavy validation (apaar_id, udise_code).
 *                The additive migration for the column ships with its phase; the
 *                field stays fully toggle-able regardless.
 *   - 'custom' : stored in the existing custom_field_values EAV table keyed by
 *                the field $key. Zero migration per field — the default, and
 *                what keeps the product multi-country without schema churn.
 *
 * Definitions live in code (Pack classes are the source of truth). Per-school
 * ACTIVATION and overrides live in the database (school_pack_installs,
 * school_field_overrides). This is the "hardcode the definition, data-drive the
 * activation" contract from docs/compliance-module-plan.md §3.0.
 */
class FieldDefinition
{
    public const APPLIES_STUDENT = 'student';
    public const APPLIES_STAFF   = 'staff';
    public const APPLIES_SCHOOL  = 'school';

    public const STORAGE_COLUMN = 'column';
    public const STORAGE_CUSTOM = 'custom';

    /**
     * @param string      $key         Stable machine key, unique within appliesTo (e.g. 'apaar_id').
     * @param string      $label       Default human label (a school may override it).
     * @param string      $appliesTo   student|staff|school
     * @param string      $type        text|number|date|select|boolean|textarea
     * @param string      $group       UI group heading (e.g. 'UDISE Identity').
     * @param string      $storage     column|custom (see class docblock).
     * @param string|null $column      Column name when $storage === 'column'; defaults to $key.
     * @param array       $options     value=>label map for select types.
     * @param string      $validation  Laravel validation rule string (e.g. 'nullable|digits:12').
     * @param bool        $sensitive   PII (Aadhaar/bank) — masked in UI, excluded from audit.
     * @param bool        $requiredByDefault Whether the pack considers it required.
     * @param string|null $help        Optional helper/hint text.
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $appliesTo,
        public string $type = 'text',
        public string $group = 'General',
        public string $storage = self::STORAGE_CUSTOM,
        public ?string $column = null,
        public array $options = [],
        public string $validation = 'nullable|string|max:255',
        public bool $sensitive = false,
        public bool $requiredByDefault = false,
        public ?string $help = null,
    ) {
        if ($this->storage === self::STORAGE_COLUMN && $this->column === null) {
            $this->column = $this->key;
        }
    }

    /** Convenience named constructor for a column-backed field. */
    public static function column(string $key, string $label, string $appliesTo, array $overrides = []): self
    {
        return new self(
            key: $key,
            label: $label,
            appliesTo: $appliesTo,
            storage: self::STORAGE_COLUMN,
            column: $overrides['column'] ?? $key,
            type: $overrides['type'] ?? 'text',
            group: $overrides['group'] ?? 'General',
            options: $overrides['options'] ?? [],
            validation: $overrides['validation'] ?? 'nullable|string|max:255',
            sensitive: $overrides['sensitive'] ?? false,
            requiredByDefault: $overrides['requiredByDefault'] ?? false,
            help: $overrides['help'] ?? null,
        );
    }

    /** Convenience named constructor for a custom-field (EAV) backed field. */
    public static function custom(string $key, string $label, string $appliesTo, array $overrides = []): self
    {
        return new self(
            key: $key,
            label: $label,
            appliesTo: $appliesTo,
            storage: self::STORAGE_CUSTOM,
            type: $overrides['type'] ?? 'text',
            group: $overrides['group'] ?? 'General',
            options: $overrides['options'] ?? [],
            validation: $overrides['validation'] ?? 'nullable|string|max:255',
            sensitive: $overrides['sensitive'] ?? false,
            requiredByDefault: $overrides['requiredByDefault'] ?? false,
            help: $overrides['help'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'key'                => $this->key,
            'label'              => $this->label,
            'applies_to'         => $this->appliesTo,
            'type'               => $this->type,
            'group'              => $this->group,
            'storage'            => $this->storage,
            'column'             => $this->column,
            'options'            => $this->options,
            'validation'         => $this->validation,
            'sensitive'          => $this->sensitive,
            'required_by_default'=> $this->requiredByDefault,
            'help'               => $this->help,
        ];
    }
}

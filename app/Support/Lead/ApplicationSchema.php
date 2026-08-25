<?php

namespace App\Support\Lead;

use App\Models\StudentCategory;

/**
 * The admission application field catalogue — ONE declarative definition of
 * every field an admission needs, read by every surface that touches it:
 *
 *   • the staff Application tab on a lead
 *   • the conversion prefill + Quick Admit
 *   • (Phase C) the public /apply form and the parent self-fill link
 *
 * Why a PHP catalogue and not a table: the mapping to the student record is
 * code-level truth (it must match StudentAdmissionService::STUDENT_ATTRIBUTES),
 * while the ANSWERS are per-lead data. Making the definition data too would mean
 * a school could silently break the mapping. Per-school show/hide/require config
 * lands in `lead_application_fields` when the public form needs it (Phase C) and
 * filters this list — it never replaces it.
 *
 * ── Field definition ──────────────────────────────────────────────────────
 *   label     string   what the human sees
 *   type      string   text|textarea|date|select|number|tel|email|checkbox
 *   options   string   an option-source key resolved by options() (select only)
 *   maps_to   string   'student:{col}' — the ONLY mapping target in v1. Adding
 *                      'enrolment:'/'custom_field:' later changes the mapper,
 *                      never the surfaces.
 *   required  bool     required to ADMIT (mirrors StoreStudentRequest), which is
 *                      what the readiness meter and Quick Admit key off. It is
 *                      NOT a "required to save the application" flag — the tab
 *                      saves partially on purpose.
 *   lead_from string   the lead column that already answers this field, so a
 *                      counsellor never re-types what the enquiry captured.
 *   public    bool     default visibility on the PARENT-facing surfaces (the
 *                      self-fill link and the public form). Defaults to true;
 *                      set false for things only the school can answer (the
 *                      login username it assigns, a government PEN, RTE/BPL
 *                      status it verifies, a height it measures). A school
 *                      overrides this per field in `lead_application_fields`.
 *
 * ADDING A FIELD: append it here. Never repurpose an existing key — old
 * applications are stored against these keys and carry a form_version.
 *
 * @see \App\Support\Lead\ApplicationMapper
 * @see backend-web/docs/lead-to-admission-capture-plan.md §4
 */
class ApplicationSchema
{
    /** Bump when the meaning of existing keys changes (it should not). */
    public const VERSION = 1;

    /**
     * Sections in capture order. Grouped the way an admission form reads, not
     * the way the students table is laid out.
     *
     * @return array<string, array{label: string, icon: string, fields: array<string, array<string, mixed>>}>
     */
    public static function sections(): array
    {
        return [
            'student' => [
                'label' => 'Student details',
                'icon'  => 'fa-user',
                'fields' => [
                    'first_name'  => ['label' => 'First name', 'type' => 'text', 'maps_to' => 'student:first_name', 'required' => true, 'lead_from' => 'student_name.first'],
                    'middle_name' => ['label' => 'Middle name', 'type' => 'text', 'maps_to' => 'student:middle_name'],
                    'last_name'   => ['label' => 'Last name', 'type' => 'text', 'maps_to' => 'student:last_name', 'lead_from' => 'student_name.rest'],
                    'gender'         => ['label' => 'Gender', 'type' => 'select', 'options' => 'gender', 'maps_to' => 'student:gender', 'required' => true],
                    'date_of_birth'  => ['label' => 'Date of birth', 'type' => 'date', 'maps_to' => 'student:date_of_birth', 'required' => true],
                    'place_of_birth' => ['label' => 'Place of birth', 'type' => 'text', 'maps_to' => 'student:place_of_birth'],
                    'nationality'    => ['label' => 'Nationality', 'type' => 'text', 'maps_to' => 'student:nationality'],
                    'religion'       => ['label' => 'Religion', 'type' => 'select', 'options' => 'religion', 'maps_to' => 'student:religion'],
                    'student_category_id' => ['label' => 'Category', 'type' => 'select', 'options' => 'student_category', 'maps_to' => 'student:student_category_id'],
                    'caste'          => ['label' => 'Caste', 'type' => 'text', 'maps_to' => 'student:caste'],
                    'sub_caste'      => ['label' => 'Sub caste', 'type' => 'text', 'maps_to' => 'student:sub_caste'],
                    'mother_tongue'  => ['label' => 'Mother tongue', 'type' => 'text', 'maps_to' => 'student:mother_tongue'],
                    'national_id_number' => ['label' => 'Aadhaar / national ID', 'type' => 'text', 'maps_to' => 'student:national_id_number'],
                    'pen_number'     => ['label' => 'PEN number', 'type' => 'text', 'maps_to' => 'student:pen_number', 'public' => false],
                    'is_bpl'         => ['label' => 'BPL', 'type' => 'checkbox', 'maps_to' => 'student:is_bpl', 'public' => false],
                    'is_rte'         => ['label' => 'RTE', 'type' => 'checkbox', 'maps_to' => 'student:is_rte', 'public' => false],
                    'student_phone'  => ['label' => 'Student mobile number', 'type' => 'tel', 'maps_to' => 'student:student_phone'],
                    'student_email'  => ['label' => 'Student email (login)', 'type' => 'email', 'maps_to' => 'student:student_email', 'public' => false],
                ],
            ],

            'parents' => [
                'label' => 'Parents',
                'icon'  => 'fa-users',
                'fields' => [
                    'father_name'          => ['label' => 'Father name', 'type' => 'text', 'maps_to' => 'student:father_name', 'required' => true, 'lead_from' => 'parent_name'],
                    'father_middle_name'   => ['label' => 'Father middle name', 'type' => 'text', 'maps_to' => 'student:father_middle_name'],
                    'father_phone'         => ['label' => 'Father mobile number', 'type' => 'tel', 'maps_to' => 'student:father_phone', 'required' => true, 'lead_from' => 'phone'],
                    'father_occupation'    => ['label' => 'Father occupation', 'type' => 'text', 'maps_to' => 'student:father_occupation'],
                    'father_qualification' => ['label' => 'Father qualification', 'type' => 'text', 'maps_to' => 'student:father_qualification'],
                    'father_annual_income' => ['label' => 'Father annual income', 'type' => 'text', 'maps_to' => 'student:father_annual_income'],
                    'father_aadhaar'       => ['label' => 'Father Aadhaar', 'type' => 'text', 'maps_to' => 'student:father_aadhaar'],
                    'mother_name'          => ['label' => 'Mother name', 'type' => 'text', 'maps_to' => 'student:mother_name'],
                    'mother_middle_name'   => ['label' => 'Mother middle name', 'type' => 'text', 'maps_to' => 'student:mother_middle_name'],
                    'mother_phone'         => ['label' => 'Mother mobile number', 'type' => 'tel', 'maps_to' => 'student:mother_phone'],
                    'mother_occupation'    => ['label' => 'Mother occupation', 'type' => 'text', 'maps_to' => 'student:mother_occupation'],
                    'mother_qualification' => ['label' => 'Mother qualification', 'type' => 'text', 'maps_to' => 'student:mother_qualification'],
                    'mother_aadhaar'       => ['label' => 'Mother Aadhaar', 'type' => 'text', 'maps_to' => 'student:mother_aadhaar'],
                    'parent_email'         => ['label' => 'Parent login email', 'type' => 'email', 'maps_to' => 'student:parent_email', 'lead_from' => 'email'],
                    'guardian_is'          => ['label' => 'Primary guardian is', 'type' => 'select', 'options' => 'guardian_is', 'maps_to' => 'student:guardian_is'],
                    'guardian_name'        => ['label' => 'Guardian name', 'type' => 'text', 'maps_to' => 'student:guardian_name'],
                    'guardian_relation'    => ['label' => 'Guardian relation', 'type' => 'text', 'maps_to' => 'student:guardian_relation'],
                    'guardian_phone'       => ['label' => 'Guardian mobile number', 'type' => 'tel', 'maps_to' => 'student:guardian_phone'],
                    'guardian_occupation'  => ['label' => 'Guardian occupation', 'type' => 'text', 'maps_to' => 'student:guardian_occupation'],
                ],
            ],

            'address' => [
                'label' => 'Address & emergency contact',
                'icon'  => 'fa-map-marker-alt',
                'fields' => [
                    'current_address'         => ['label' => 'Current address', 'type' => 'textarea', 'maps_to' => 'student:current_address'],
                    'permanent_address'       => ['label' => 'Permanent address', 'type' => 'textarea', 'maps_to' => 'student:permanent_address'],
                    'guardian_address'        => ['label' => 'Guardian address', 'type' => 'textarea', 'maps_to' => 'student:guardian_address'],
                    'emergency_contact_name'  => ['label' => 'Emergency contact name', 'type' => 'text', 'maps_to' => 'student:emergency_contact_name'],
                    'emergency_contact_phone' => ['label' => 'Emergency contact number', 'type' => 'tel', 'maps_to' => 'student:emergency_contact_phone'],
                ],
            ],

            'health' => [
                'label' => 'Health',
                'icon'  => 'fa-heartbeat',
                'fields' => [
                    'blood_group'     => ['label' => 'Blood group', 'type' => 'select', 'options' => 'blood_group', 'maps_to' => 'student:blood_group'],
                    'height'          => ['label' => 'Height', 'type' => 'text', 'maps_to' => 'student:height', 'public' => false],
                    'weight'          => ['label' => 'Weight', 'type' => 'text', 'maps_to' => 'student:weight', 'public' => false],
                    'medical_history' => ['label' => 'Medical history / allergies', 'type' => 'textarea', 'maps_to' => 'student:medical_history'],
                ],
            ],

            'previous_school' => [
                'label' => 'Previous school',
                'icon'  => 'fa-school',
                'fields' => [
                    // The student record has ONE free-text column for all of this.
                    // Rather than add a table nobody else reads, these are captured
                    // structurally here and composed into that column at conversion
                    // (see ApplicationMapper — several fields, one target). The
                    // answers stay individually queryable in the application JSON,
                    // which is what a TC check or a compliance export needs.
                    'previous_school_name'   => ['label' => 'School name', 'type' => 'text', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'School'],
                    'previous_board'         => ['label' => 'Board', 'type' => 'text', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'Board'],
                    'previous_class'         => ['label' => 'Last class attended', 'type' => 'text', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'Last class'],
                    'previous_result'        => ['label' => 'Last result (% or grade)', 'type' => 'text', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'Result'],
                    'tc_number'              => ['label' => 'Transfer certificate no.', 'type' => 'text', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'TC No'],
                    'tc_date'                => ['label' => 'Transfer certificate date', 'type' => 'date', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'TC date'],
                    'leaving_reason'         => ['label' => 'Reason for leaving', 'type' => 'text', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'Reason for leaving'],
                    'previous_school_details' => ['label' => 'Anything else', 'type' => 'textarea', 'maps_to' => 'student:previous_school_details', 'compose_label' => 'Notes'],
                ],
            ],
        ];
    }

    /**
     * Every field, flattened to key => definition (with `section` folded in).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fields(): array
    {
        static $flat = null;

        if ($flat === null) {
            $flat = [];
            foreach (self::sections() as $sectionKey => $section) {
                foreach ($section['fields'] as $key => $definition) {
                    $flat[$key] = $definition + ['section' => $sectionKey, 'key' => $key];
                }
            }
        }

        return $flat;
    }

    public static function field(string $key): ?array
    {
        return self::fields()[$key] ?? null;
    }

    /**
     * The catalogue as a parent sees it: sections stripped to the fields this
     * school shows publicly, with each field's `required_public` resolved.
     *
     * Overrides come from `lead_application_fields`, where a MISSING row means
     * "use the catalogue default" — so a field added to the catalogue later is
     * live everywhere immediately. Sections that end up empty are dropped so no
     * surface renders a heading with nothing under it.
     *
     * Must be given an explicit school id: the public surfaces run with no
     * authenticated user, so the model's school scope cannot fill it in.
     *
     * @return array<string, array{label: string, icon: string, fields: array<string, array<string, mixed>>}>
     */
    public static function surfaceSections(int $schoolId): array
    {
        $overrides = \App\Models\Lead\LeadApplicationField::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->get()
            ->keyBy('field_key');

        $result = [];

        foreach (self::sections() as $sectionKey => $section) {
            $fields = [];

            foreach ($section['fields'] as $key => $definition) {
                $override = $overrides->get($key);

                $visible = $override
                    ? (bool) $override->show_on_public
                    : ($definition['public'] ?? true);

                if (!$visible) {
                    continue;
                }

                $definition['required_public'] = $override ? (bool) $override->is_required : false;
                $fields[$key] = $definition;
            }

            if ($fields !== []) {
                $result[$sectionKey] = ['label' => $section['label'], 'icon' => $section['icon'], 'fields' => $fields];
            }
        }

        return $result;
    }

    /** Keys that must be answered before a student can be admitted. */
    public static function requiredKeys(): array
    {
        return array_keys(array_filter(
            self::fields(),
            fn (array $definition) => ($definition['required'] ?? false) === true
        ));
    }

    /**
     * Option lists for `select` fields. DB-backed sources are school-scoped by
     * the models' own global scope, so this must only ever run in a request that
     * already has a school context.
     *
     * @return array<string, string> value => label
     */
    public static function options(string $source): array
    {
        return match ($source) {
            'gender' => ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other'],
            'blood_group' => array_combine(
                ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
                ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
            ),
            'religion' => array_combine(
                ['Hindu', 'Muslim', 'Christian', 'Sikh', 'Buddhist', 'Jain', 'Parsi', 'Jewish', 'Other'],
                ['Hindu', 'Muslim', 'Christian', 'Sikh', 'Buddhist', 'Jain', 'Parsi', 'Jewish', 'Other'],
            ),
            'guardian_is' => ['father' => 'Father', 'mother' => 'Mother', 'other' => 'Other'],
            'student_category' => StudentCategory::orderBy('name')->pluck('name', 'id')->all(),
            default => [],
        };
    }
}

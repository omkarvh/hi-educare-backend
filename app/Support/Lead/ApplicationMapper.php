<?php

namespace App\Support\Lead;

use App\Models\AdmissionEnquiry;

/**
 * Turns the catalogue + a lead's stored application into the three answers the
 * rest of the module needs:
 *
 *   effective()          what we know about this applicant right now
 *   readiness()          can this lead be admitted, and what is still missing
 *   toAdmissionPayload() the array StudentAdmissionService::admit() consumes
 *
 * The `lead_from` fallbacks are the reason a counsellor never re-types the
 * enquiry: the lead already holds the child's name, the parent's name, the phone
 * and the email, so those fields count as answered without anyone touching the
 * application form.
 *
 * @see \App\Support\Lead\ApplicationSchema
 */
class ApplicationMapper
{
    /**
     * Every catalogue key resolved to its current value: the saved application
     * answer if there is one, otherwise whatever the lead record already knows.
     *
     * @return array<string, mixed>
     */
    public static function effective(AdmissionEnquiry $lead): array
    {
        $stored = $lead->application?->data ?? [];
        $values = [];

        foreach (ApplicationSchema::fields() as $key => $definition) {
            $value = $stored[$key] ?? null;

            if (self::isBlank($value) && !empty($definition['lead_from'])) {
                $value = self::fromLead($lead, $definition['lead_from']);
            }

            $values[$key] = self::isBlank($value) ? null : $value;
        }

        return $values;
    }

    /**
     * Readiness = the share of ADMISSION-REQUIRED fields answered, so 100% means
     * "this can be admitted right now" rather than "every optional box is
     * ticked" (a meter that can never reach 100% teaches people to ignore it).
     * The wider fill count is returned alongside for context.
     *
     * @return array{pct: int, ready: bool, missing: array<int, string>, answered: int, total: int}
     */
    public static function readiness(AdmissionEnquiry $lead): array
    {
        $values = self::effective($lead);
        $fields = ApplicationSchema::fields();
        $required = ApplicationSchema::requiredKeys();

        $missing = [];
        foreach ($required as $key) {
            if (self::isBlank($values[$key] ?? null)) {
                $missing[] = $fields[$key]['label'] ?? $key;
            }
        }

        $requiredTotal = count($required);
        $requiredDone = $requiredTotal - count($missing);

        return [
            'pct'      => $requiredTotal === 0 ? 100 : (int) round($requiredDone / $requiredTotal * 100),
            'ready'    => $missing === [],
            'missing'  => $missing,
            // How much of the whole application is filled in — context, not a gate.
            'answered' => count(array_filter($values, fn ($v) => !self::isBlank($v))),
            'total'    => count($fields),
        ];
    }

    /**
     * The admission payload: catalogue values keyed by their student column.
     *
     * Blank values are dropped rather than written as empty strings — an empty
     * string in `gender` would satisfy `filled()` checks downstream and store a
     * meaningless value on the student.
     *
     * @return array<string, mixed>
     */
    public static function toAdmissionPayload(AdmissionEnquiry $lead): array
    {
        $values = self::effective($lead);

        // Collect by target column first: several catalogue fields may share one
        // student column (the previous-school block is captured as seven
        // questions but the student record has a single text column for it).
        $byTarget = [];

        foreach (ApplicationSchema::fields() as $key => $definition) {
            $target = $definition['maps_to'] ?? null;
            if (!is_string($target) || !str_starts_with($target, 'student:')) {
                continue;
            }

            $value = $values[$key] ?? null;
            if (self::isBlank($value)) {
                continue;
            }

            $byTarget[substr($target, strlen('student:'))][] = [
                'label' => $definition['compose_label'] ?? $definition['label'],
                'value' => $value,
            ];
        }

        $payload = [];

        foreach ($byTarget as $column => $parts) {
            // The common case: one field, one column — pass the value through
            // untouched so nothing gains a stray label.
            if (count($parts) === 1) {
                $payload[$column] = $parts[0]['value'];
                continue;
            }

            $payload[$column] = implode("\n", array_map(
                fn (array $part) => "{$part['label']}: {$part['value']}",
                $parts
            ));
        }

        return $payload;
    }

    /**
     * Read a `lead_from` source off the enquiry. `student_name` is split because
     * a lead captures one free-text name while a student has first/middle/last.
     */
    private static function fromLead(AdmissionEnquiry $lead, string $source): mixed
    {
        return match ($source) {
            'student_name.first' => self::splitName($lead->student_name)[0],
            'student_name.rest'  => self::splitName($lead->student_name)[1],
            default              => $lead->{$source} ?? null,
        };
    }

    /** @return array{0: string, 1: string} */
    private static function splitName(?string $full): array
    {
        $parts = preg_split('/\s+/', trim((string) $full), 2);

        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    private static function isBlank(mixed $value): bool
    {
        if (is_array($value)) {
            return $value === [];
        }

        return $value === null || trim((string) $value) === '';
    }
}

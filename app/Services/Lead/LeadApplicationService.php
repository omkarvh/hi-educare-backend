<?php

namespace App\Services\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadApplication;
use App\Support\Lead\ApplicationMapper;
use App\Support\Lead\ApplicationSchema;

/**
 * The one place application answers are written.
 *
 * Two very different surfaces feed it — a counsellor saving one section of the
 * staff tab, and a parent submitting the self-fill link with no login at all —
 * and both must obey the same rules: only whitelisted keys are written, a
 * cleared field is removed rather than stored as "", and the cached readiness
 * is recomputed on every write.
 *
 * `school_id` is always set explicitly. The public surface has no authenticated
 * user, so BelongsToSchool cannot fill it and the insert would die as a raw
 * 1364 (see the queue-context trap this codebase has hit before).
 *
 * @see \App\Support\Lead\ApplicationSchema
 */
class LeadApplicationService
{
    /**
     * Merge $values into the lead's application.
     *
     * @param  array<string, mixed>  $values      raw input, keyed by catalogue key
     * @param  array<string, array>  $allowed     the field definitions this surface may write
     * @param  string                $via         LeadApplication::VIA_*
     * @param  int|null              $userId      the staff member, or null for a parent submission
     */
    public function save(
        AdmissionEnquiry $lead,
        array $values,
        array $allowed,
        string $via,
        ?int $userId = null,
    ): LeadApplication {
        $application = $lead->application
            ?? LeadApplication::withoutGlobalScopes()->firstOrNew(['admission_enquiry_id' => $lead->id]);

        $application->school_id = $lead->school_id;
        $data = $application->data ?? [];

        foreach ($allowed as $key => $definition) {
            if (($definition['type'] ?? null) === 'checkbox') {
                // An unchecked box is simply absent from the payload — but only
                // treat that as "no" when this surface actually rendered it.
                $data[$key] = array_key_exists($key, $values) ? '1' : '0';
                continue;
            }

            if (!array_key_exists($key, $values)) {
                continue;
            }

            $value = is_string($values[$key]) ? trim($values[$key]) : $values[$key];

            // Clearing a field must remove it, not store "" — a blank string
            // would read as answered everywhere downstream.
            if ($value === null || $value === '') {
                unset($data[$key]);
                continue;
            }

            $data[$key] = $value;
        }

        $application->data = $data;
        $application->form_version = ApplicationSchema::VERSION;
        $application->submitted_via = $via;
        $application->submitted_by = $userId;
        $application->submitted_at = now();
        $application->save();

        $this->refreshReadiness($lead, $application);

        return $application;
    }

    /**
     * Cache the readiness verdict on the row so lists and boards can filter on
     * it without recomputing the catalogue for every lead.
     */
    private function refreshReadiness(AdmissionEnquiry $lead, LeadApplication $application): void
    {
        // The relation is stale right after a save, and readiness() reads it.
        $lead->setRelation('application', $application);
        $readiness = ApplicationMapper::readiness($lead);

        $wasReady = $application->getOriginal('completeness_pct') === 100;

        $application->completeness_pct = $readiness['pct'];
        $application->missing_required = $readiness['missing'];
        $application->saveQuietly();

        // Worth a timeline entry exactly once: the moment the application became
        // admittable. Every partial save would be noise.
        if (!$wasReady && $readiness['ready']) {
            LeadActivity::create([
                'school_id' => $lead->school_id,
                'admission_enquiry_id' => $lead->id,
                'user_id' => auth()->id(),
                'type' => LeadActivity::TYPE_SYSTEM,
                'subject' => 'Application complete — ready to admit',
                'completed_at' => now(),
            ]);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Certificate;
use App\Models\ExamAdmitCardSetting;
use App\Models\School;
use Illuminate\Support\Facades\Log;

/**
 * Resolves which admit card design to print with, and guarantees there is always
 * one — the same contract FeeReceiptFallbackService provides for receipts.
 *
 * Resolution order:
 *   1. The exam's own design           (exam_admit_card_settings.template_id)
 *   2. The school default              (schools.admit_card_template_id)
 *   3. An auto-provisioned copy of the classic design, persisted as the default
 *
 * Step 3 is what makes this change invisible on the day it ships: a school that
 * has never opened the designer still prints the card it printed yesterday.
 */
class AdmitCardFallbackService
{
    public function __construct(private AdmitCardTemplateLibrary $library)
    {
    }

    /**
     * The design this exam should print with.
     */
    public function resolveTemplate(School $school, ?ExamAdmitCardSetting $setting = null): Certificate
    {
        // 1. Exam-level choice.
        if ($setting && $setting->template_id) {
            if ($chosen = Certificate::find($setting->template_id)) {
                return $chosen;
            }

            // The design was deleted out from under this exam. Clear the dangling
            // pointer so the settings page stops showing a template that is gone.
            Log::warning("AdmitCardFallback: template #{$setting->template_id} for exam #{$setting->exam_id} no longer exists. Falling back to the school default.");
            $setting->forceFill(['template_id' => null])->saveQuietly();
        }

        return $this->resolveSchoolDefault($school);
    }

    /**
     * The school-wide default design, provisioning it on first use.
     */
    public function resolveSchoolDefault(School $school): Certificate
    {
        if ($school->admit_card_template_id) {
            if ($existing = Certificate::find($school->admit_card_template_id)) {
                return $existing;
            }
            Log::warning("AdmitCardFallback: school default template #{$school->admit_card_template_id} for school {$school->id} not found. Re-provisioning.");
        }

        // An admit card design may already exist for this school without being set
        // as the default — adopt it rather than creating a near-duplicate.
        $existing = Certificate::admitCards()
            ->where('school_id', $school->id)
            ->oldest('id')
            ->first();

        $template = $existing ?: Certificate::create([
            'name'        => 'Classic Admit Card',
            'content'     => $this->library->classicHtml(),
            'type'        => 'admit_card',
            'category'    => 'admit_card',
            'editor_type' => 'summernote',
            'school_id'   => $school->id,
        ]);

        $school->admit_card_template_id = $template->id;
        $school->saveQuietly();

        Log::info("AdmitCardFallback: default admit card template #{$template->id} set for school #{$school->id} ({$school->name}).");

        return $template;
    }
}

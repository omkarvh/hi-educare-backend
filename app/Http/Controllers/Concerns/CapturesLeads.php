<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadPipelineStage;
use App\Models\Lead\LeadSource;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Services\Lead\LeadDefaults;
use Illuminate\Http\Request;

/**
 * Shared lead-capture logic so every entry point that logs an enquiry (the
 * Front Office form, the in-module quick-create, later the website) feeds the
 * SAME structured Lead columns — source/class/stage/session — keeping the
 * legacy `source`/`class_name` strings as snapshots.
 */
trait CapturesLeads
{
    /** Dropdown data for any lead create/edit form. */
    protected function leadFormOptions(): array
    {
        $schoolId = auth()->user()->school_id;

        return [
            'staff'   => Staff::where('school_id', $schoolId)->with('user')->get(),
            'sources' => LeadSource::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'classes' => SchoolClass::orderedByLevel()->get(),
        ];
    }

    /** Map the structured class/source selections onto the enquiry + snapshots. */
    protected function applyStructuredLeadFields(AdmissionEnquiry $enquiry, Request $request): void
    {
        $schoolId = auth()->user()->school_id;

        if ($request->filled('school_class_id')) {
            $class = SchoolClass::where('school_id', $schoolId)->find($request->input('school_class_id'));
            if ($class) {
                $enquiry->school_class_id = $class->id;
                $enquiry->class_name = $class->name; // snapshot
            }
        }

        if ($request->filled('admission_source_id')) {
            $source = LeadSource::where('school_id', $schoolId)->find($request->input('admission_source_id'));
            if ($source) {
                $enquiry->admission_source_id = $source->id;
                $enquiry->source = $source->name; // snapshot
            }
        }
    }

    /** Stamp a NEW enquiry with the entry stage + current session. */
    protected function seedNewLeadFunnelFields(AdmissionEnquiry $enquiry, int $schoolId): void
    {
        $enquiry->pipeline_stage_id = $enquiry->pipeline_stage_id ?: $this->entryStageId($schoolId);
        $enquiry->academic_session_id = $enquiry->academic_session_id
            ?: optional(app(\App\Services\Academic\AcademicYearService::class)->currentOrNull())->id;
    }

    /**
     * Stamp the structured funnel fields on a PUBLIC lead (from /apply or the
     * website form) — no auth context, so everything is looked up with an
     * explicit school_id and withoutGlobalScopes(). Matches the free-text class
     * name to a real class, attributes the lead to the school's website source,
     * and drops it on the entry stage in the current session.
     */
    protected function stampFunnelForPublicLead(AdmissionEnquiry $enquiry, int $schoolId, ?string $className): void
    {
        if (LeadPipelineStage::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->count() === 0) {
            LeadDefaults::ensureForSchool($schoolId);
        }

        $stage = LeadPipelineStage::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)
                ->where('kind', LeadPipelineStage::KIND_LEAD)->orderBy('sort_order')->first()
            ?? LeadPipelineStage::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)
                ->orderBy('sort_order')->first();
        $enquiry->pipeline_stage_id = $enquiry->pipeline_stage_id ?: optional($stage)->id;

        if ($className) {
            $class = SchoolClass::withoutGlobalScopes()->where('school_id', $schoolId)
                ->whereRaw('LOWER(name) = ?', [strtolower(trim($className))])->first();
            if ($class) {
                $enquiry->school_class_id = $class->id;
            }
        }

        $source = LeadSource::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)
                ->where('category', 'website')->orderBy('sort_order')->first()
            ?? LeadSource::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)
                ->whereIn('name', ['Website', 'Online'])->first();
        if ($source && !$enquiry->admission_source_id) {
            $enquiry->admission_source_id = $source->id;
        }

        $enquiry->academic_session_id = $enquiry->academic_session_id
            ?: optional(app(\App\Services\Academic\AcademicYearService::class)->currentOrNull($schoolId))->id;
    }

    /** A short, per-school-unique public tracking code (for the status page). */
    protected function generateApplicationNo(int $schoolId): string
    {
        do {
            $code = 'APP-' . strtoupper(\Illuminate\Support\Str::random(6));
        } while (AdmissionEnquiry::withoutGlobalScopes()->where('school_id', $schoolId)->where('application_no', $code)->exists());

        return $code;
    }

    /** The entry (kind=lead) pipeline stage id for this school, seeding defaults if needed. */
    protected function entryStageId(int $schoolId): ?int
    {
        if (LeadPipelineStage::where('is_active', true)->count() === 0) {
            LeadDefaults::ensureForSchool($schoolId);
        }

        $stage = LeadPipelineStage::where('is_active', true)->where('kind', LeadPipelineStage::KIND_LEAD)->orderBy('sort_order')->first()
            ?? LeadPipelineStage::where('is_active', true)->orderBy('sort_order')->first();

        return optional($stage)->id;
    }
}

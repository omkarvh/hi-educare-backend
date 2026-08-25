<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\Lead\LeadDocumentRequirement;
use App\Models\Lead\LeadPipelineStage;
use App\Models\Lead\LeadSource;
use App\Models\SchoolClass;
use App\Services\Lead\LeadDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Configure the funnel: lead sources + pipeline stages. Stage `kind` is fixed
 * system vocabulary and is chosen once at creation (drives module behaviour).
 */
class LeadSettingController extends Controller
{
    public function index()
    {
        $schoolId = (int) auth()->user()->school_id;
        if (LeadPipelineStage::count() === 0) {
            LeadDefaults::ensureForSchool($schoolId);
        }

        $sources = LeadSource::orderBy('sort_order')->orderBy('name')->get();
        $stages = LeadPipelineStage::orderBy('sort_order')->get();
        $requirements = LeadDocumentRequirement::with('schoolClass')->orderBy('sort_order')->get();
        $classes = SchoolClass::orderedByLevel()->get();

        // The application form as parents will see it (catalogue + this school's
        // overrides). Absence of an override row means "catalogue default".
        $appSections = \App\Support\Lead\ApplicationSchema::sections();
        $appOverrides = \App\Models\Lead\LeadApplicationField::where('school_id', $schoolId)->get()->keyBy('field_key');

        return view('school.lead.settings', compact(
            'sources', 'stages', 'requirements', 'classes', 'appSections', 'appOverrides'
        ));
    }

    /**
     * Whether a paid admission fee is carried into the student's fee ledger on
     * conversion. Off by default — see the migration for why.
     */
    public function saveConversionSettings(Request $request): RedirectResponse
    {
        $school = auth()->user()->school;
        $school->lead_post_admission_fee = $request->boolean('lead_post_admission_fee');
        $school->save();

        return back()->with('success', 'Conversion settings updated.');
    }

    /**
     * Save which application fields parents see, and which they must answer.
     *
     * Writes one override row per field. A field the catalogue gains later has
     * no row and simply falls back to its default, which is why this must never
     * become the source of truth for the field list itself.
     */
    public function saveApplicationFields(Request $request): RedirectResponse
    {
        $schoolId = (int) auth()->user()->school_id;

        $shown = (array) $request->input('show', []);
        $required = (array) $request->input('required', []);

        foreach (\App\Support\Lead\ApplicationSchema::fields() as $key => $definition) {
            $isShown = array_key_exists($key, $shown);

            \App\Models\Lead\LeadApplicationField::updateOrCreate(
                ['school_id' => $schoolId, 'field_key' => $key],
                [
                    'show_on_public' => $isShown,
                    // "Required" only means anything on a field parents can see.
                    'is_required' => $isShown && array_key_exists($key, $required),
                ]
            );
        }

        return back()->with('success', 'Application form updated.');
    }

    // ---- Document requirements -------------------------------------------

    public function storeRequirement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_required' => ['nullable', 'boolean'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ]);

        LeadDocumentRequirement::create([
            'name' => $data['name'],
            'is_required' => $request->boolean('is_required'),
            'school_class_id' => $data['school_class_id'] ?? null,
            'max_size_mb' => 5,
            'sort_order' => (int) LeadDocumentRequirement::max('sort_order') + 1,
            'is_active' => true,
        ]);

        return back()->with('success', 'Document requirement added.');
    }

    public function updateRequirement(Request $request, LeadDocumentRequirement $requirement): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_required' => ['nullable', 'boolean'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $requirement->update([
            'name' => $data['name'],
            'is_required' => $request->boolean('is_required'),
            'school_class_id' => $data['school_class_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Document requirement updated.');
    }

    public function destroyRequirement(LeadDocumentRequirement $requirement): RedirectResponse
    {
        $requirement->delete();

        return back()->with('success', 'Document requirement removed.');
    }

    // ---- Sources ---------------------------------------------------------

    public function storeSource(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:walk_in,website,referral,sibling,social,search,print,event,agent,other'],
        ]);

        LeadSource::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSourceSlug($data['name']),
            'category' => $data['category'],
            'is_active' => true,
            'sort_order' => (int) LeadSource::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Source added.');
    }

    public function updateSource(Request $request, LeadSource $source): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:walk_in,website,referral,sibling,social,search,print,event,agent,other'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $source->update([
            'name' => $data['name'],
            'category' => $data['category'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Source updated.');
    }

    public function destroySource(LeadSource $source): RedirectResponse
    {
        $source->delete();

        return back()->with('success', 'Source removed.');
    }

    // ---- Stages ----------------------------------------------------------

    public function storeStage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', 'in:lead,contact,application,documents,entrance,counselling,offer,won,lost'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        LeadPipelineStage::create([
            'name' => $data['name'],
            'slug' => $this->uniqueStageSlug($data['name']),
            'kind' => $data['kind'],
            'color' => $data['color'] ?? '#64748b',
            'sort_order' => (int) LeadPipelineStage::max('sort_order') + 1,
            'is_active' => true,
        ]);

        return back()->with('success', 'Stage added.');
    }

    public function updateStage(Request $request, LeadPipelineStage $stage): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // `kind` is intentionally immutable — module logic keys off it.
        $stage->update([
            'name' => $data['name'],
            'color' => $data['color'] ?? $stage->color,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Stage updated.');
    }

    public function reorderStages(Request $request): RedirectResponse
    {
        $data = $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer']]);

        foreach ($data['order'] as $position => $id) {
            LeadPipelineStage::where('id', $id)->update(['sort_order' => $position + 1]);
        }

        return back()->with('success', 'Stage order saved.');
    }

    public function destroyStage(LeadPipelineStage $stage): RedirectResponse
    {
        // Don't strand leads: block deleting a stage that still holds leads.
        if ($stage->enquiries()->exists()) {
            return back()->with('error', 'Cannot delete a stage that still has leads. Move them first.');
        }

        $stage->delete();

        return back()->with('success', 'Stage removed.');
    }

    // ---- Helpers ---------------------------------------------------------

    private function uniqueSourceSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'source';
        $slug = $base;
        $i = 1;
        while (LeadSource::where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }

    private function uniqueStageSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'stage';
        $slug = $base;
        $i = 1;
        while (LeadPipelineStage::where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }
}

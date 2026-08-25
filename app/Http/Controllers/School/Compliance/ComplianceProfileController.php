<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Services\Compliance\ComplianceProfileService;
use App\Services\Compliance\FieldLayerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * School Compliance Profile editor (UDISE+/SARAS/OASIS/SQAAF). Which SECTIONS
 * render is pack-driven (FieldLayerService::profileSections), so an international
 * school never sees UDISE infrastructure or CBSE SQAAF.
 */
class ComplianceProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only('edit');
        $this->middleware('permission:compliance.manage')->only('update');
    }

    public function edit(FieldLayerService $fields, ComplianceProfileService $profiles)
    {
        $school   = Auth::user()->school;
        $profile  = $profiles->forSchool($school);
        $sections = $fields->profileSections($school);

        return view('school.compliance.profile.edit', [
            'profile'  => $profile,
            'sections' => $sections,
            'hasPacks' => count($fields->installedPacks($school)) > 0,
            'ref'      => config('compliance'),
        ]);
    }

    public function update(Request $request, FieldLayerService $fields, ComplianceProfileService $profiles)
    {
        $school   = Auth::user()->school;
        $sections = $fields->profileSections($school);

        $data = $request->validate([
            // Identity
            'udise_code'        => 'nullable|string|max:20',
            'recognition_no'    => 'nullable|string|max:255',
            'recognition_date'  => 'nullable|date',
            'management_type'   => 'nullable|string|max:40',
            'school_category'   => 'nullable|string|max:40',
            'board'             => 'nullable|string|max:20',
            'mediums'           => 'nullable|array',
            'mediums.*'         => 'string|max:20',
            'minority_group'    => 'nullable|string|max:40',
            'established_year'  => 'nullable|integer|min:1800|max:' . (int) date('Y'),
            // Society
            'society_name'      => 'nullable|string|max:255',
            'society_reg_no'    => 'nullable|string|max:255',
            'trust_name'        => 'nullable|string|max:255',
            // Affiliation
            'affiliation_no'         => 'nullable|string|max:255',
            'affiliation_valid_from' => 'nullable|date',
            'affiliation_valid_to'   => 'nullable|date',
            'affiliation_category'   => 'nullable|string|max:20',
            // Blobs
            'infra'  => 'nullable|array',
            'sqaaf'  => 'nullable|array',
        ]);

        $profile = $profiles->forSchool($school);

        // Only persist columns for sections this school actually shows.
        $fill = [];
        if (in_array('identity', $sections, true)) {
            $fill += $request->only([
                'udise_code', 'recognition_no', 'recognition_date', 'management_type',
                'school_category', 'board', 'minority_group', 'established_year',
            ]);
            $fill['mediums'] = $data['mediums'] ?? [];
        }
        if (in_array('society', $sections, true)) {
            $fill += $request->only(['society_name', 'society_reg_no', 'trust_name']);
        }
        if (in_array('affiliation', $sections, true)) {
            $fill += $request->only([
                'affiliation_no', 'affiliation_valid_from', 'affiliation_valid_to', 'affiliation_category',
            ]);
        }
        if (in_array('infrastructure', $sections, true)) {
            $fill['infra'] = $this->normaliseInfra($data['infra'] ?? []);
        }
        if (in_array('sqaaf', $sections, true)) {
            $fill['sqaaf'] = array_filter(
                array_map(fn ($v) => $v === '' || $v === null ? null : (int) $v, $data['sqaaf'] ?? []),
                fn ($v) => $v !== null
            );
        }

        // Normalise empty strings to null for date/int columns.
        foreach (['recognition_date', 'affiliation_valid_from', 'affiliation_valid_to', 'established_year'] as $k) {
            if (array_key_exists($k, $fill) && $fill[$k] === '') {
                $fill[$k] = null;
            }
        }

        $profile->fill($fill)->save();

        app(\App\Services\Compliance\ComplianceActionService::class)->forget($school);

        return redirect()
            ->route('school.compliance.profile.edit')
            ->with('success', 'School compliance profile saved.');
    }

    /** Cast infra values by their configured type (bool/int/text/select). */
    private function normaliseInfra(array $input): array
    {
        $out = [];
        foreach (config('compliance.infrastructure', []) as $group => $items) {
            foreach ($items as $key => $meta) {
                $raw = $input[$key] ?? null;
                $out[$key] = match ($meta['type']) {
                    'bool' => (bool) ($raw),
                    'int'  => ($raw === '' || $raw === null) ? null : (int) $raw,
                    default => ($raw === '' ? null : $raw),
                };
            }
        }
        return $out;
    }
}

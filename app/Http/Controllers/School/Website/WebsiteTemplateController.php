<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Config;
use App\Models\SchoolWebsite\Disclosure;
use App\Models\SchoolWebsite\Slide;
use App\Services\SchoolWebsite\Blueprints\BlueprintRegistry;
use App\Services\SchoolWebsite\BlueprintApplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WebsiteTemplateController extends Controller
{
    public function __construct(
        private BlueprintRegistry $registry,
        private BlueprintApplier $applier,
    ) {
    }

    public function index(): View
    {
        $blueprints = $this->registry->all();
        $school = Auth::user()->school;
        $config = Config::firstOrNew(['school_id' => $school->id]);

        // Quick-facts prefill for the apply wizard.
        $prefill = [
            'established_year' => Disclosure::where('field_key', 'year_established')->value('value'),
            'city'             => data_get($config->header_config, 'city')
                ?: BlueprintApplier::cityFromAddress($school->address),
            'affiliation'      => data_get($config->header_config, 'affiliation', 'Affiliated to C.B.S.E., New Delhi'),
        ];

        return view('school.website.templates.index', compact('blueprints', 'prefill'));
    }

    public function apply(Request $request, string $key): RedirectResponse
    {
        $blueprint = $this->registry->find($key);
        if (!$blueprint) {
            return redirect()->back()->with('error', 'Template not found.');
        }

        $data = $request->validate([
            'established_year' => 'nullable|integer|min:1800|max:' . date('Y'),
            'city'             => 'nullable|string|max:40',
            'affiliation'      => 'nullable|string|max:80',
            'photos'           => 'nullable|array|max:3',
            'photos.*'         => 'image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);

        $school = Auth::user()->school;

        // 1. Persist quick facts FIRST so token personalisation picks them up.
        //    The year doubles as the CBSE disclosure "Year of Establishment".
        if (filled($data['established_year'] ?? null)) {
            Disclosure::updateOrCreate(
                ['school_id' => $school->id, 'field_key' => 'year_established'],
                [
                    'category'    => 'A',
                    'field_label' => 'Year of Establishment',
                    'value_type'  => 'text',
                    'value'       => (string) $data['established_year'],
                ]
            );
        }

        $config = Config::withoutGlobalScopes()->firstOrNew(['school_id' => $school->id]);
        $headerConfig = $config->header_config ?? [];
        if (filled($data['city'] ?? null)) {
            $headerConfig['city'] = trim($data['city']);
        }
        if (filled($data['affiliation'] ?? null)) {
            $headerConfig['affiliation'] = trim($data['affiliation']);
        }
        $config->school_id = $school->id;
        $config->header_config = $headerConfig;
        $config->save();

        // 2. Seed the complete site.
        $this->applier->apply($blueprint, $school);

        // 3. Attach uploaded hero photos to the freshly created slides, in order.
        $slides = Slide::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('sort_order')
            ->get();
        foreach (array_values($request->file('photos', [])) as $i => $photo) {
            $slide = $slides->get($i);
            if (!$slide) {
                break;
            }
            $slide->image = $photo->store('school-website/slides', 'public');
            $slide->save();
        }

        return redirect()
            ->route('school.website.dashboard')
            ->with('success', "\"{$blueprint->name()}\" applied! Your full website is ready — customise any section, then go live.");
    }
}

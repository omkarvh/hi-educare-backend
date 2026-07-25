<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteFacilityController extends Controller
{
    public function index(): View
    {
        $facilities = Facility::orderBy('sort_order')->get();

        return view('school.website.facilities.index', compact('facilities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $facility = new Facility();
        $facility->school_id = Auth::user()->school_id;
        $this->fill($facility, $data, $request);
        $facility->sort_order = (int) Facility::max('sort_order') + 1;
        $facility->save();

        return redirect()->back()->with('success', 'Facility added.');
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->fill($facility, $data, $request);
        $facility->save();

        return redirect()->back()->with('success', 'Facility updated.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        if ($facility->image) {
            Storage::disk('public')->delete($facility->image);
        }
        $facility->delete();

        return redirect()->back()->with('success', 'Facility deleted.');
    }

    /** @return array<string, mixed> */
    private function validateData(Request $request): array
    {
        return $request->validate([
            'title'        => 'required|string|max:255',
            'description'  => 'nullable|string|max:1000',
            'icon'         => 'nullable|string|max:20',
            'is_published' => 'nullable|boolean',
            'image'        => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);
    }

    /** @param array<string, mixed> $data */
    private function fill(Facility $facility, array $data, Request $request): void
    {
        $facility->title = $data['title'];
        $facility->description = $data['description'] ?? null;
        $facility->icon = $data['icon'] ?? null;
        $facility->is_published = (bool) ($data['is_published'] ?? true);

        if ($request->hasFile('image')) {
            if ($facility->image) {
                Storage::disk('public')->delete($facility->image);
            }
            $facility->image = $request->file('image')->store('school-website/facilities', 'public');
        }
    }
}

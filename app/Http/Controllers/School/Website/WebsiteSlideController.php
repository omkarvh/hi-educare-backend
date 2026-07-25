<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Slide;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteSlideController extends Controller
{
    public function index(): View
    {
        $slides = Slide::orderBy('sort_order')->get();

        return view('school.website.slides.index', compact('slides'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSlide($request);

        $slide = new Slide();
        $slide->school_id = Auth::user()->school_id;
        $this->fill($slide, $data, $request);
        $slide->sort_order = (int) Slide::max('sort_order') + 1;
        $slide->save();

        return redirect()->back()->with('success', 'Slide added.');
    }

    public function update(Request $request, Slide $slide): RedirectResponse
    {
        $data = $this->validateSlide($request);
        $this->fill($slide, $data, $request);
        $slide->save();

        return redirect()->back()->with('success', 'Slide updated.');
    }

    public function destroy(Slide $slide): RedirectResponse
    {
        if ($slide->image) {
            Storage::disk('public')->delete($slide->image);
        }
        $slide->delete();

        return redirect()->back()->with('success', 'Slide deleted.');
    }

    public function reorder(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer',
        ]);

        foreach ($data['order'] as $position => $id) {
            // Auto-scoped update — a school can only reorder its own slides.
            Slide::where('id', $id)->update(['sort_order' => $position]);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSlide(Request $request): array
    {
        return $request->validate([
            'title'     => 'nullable|string|max:255',
            'subtitle'  => 'nullable|string|max:500',
            'cta_text'  => 'nullable|string|max:60',
            'cta_link'  => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            // Optional everywhere: slides without a photo fall back to the
            // built-in themed artwork on the public site.
            'image'     => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function fill(Slide $slide, array $data, Request $request): void
    {
        $slide->title = $data['title'] ?? null;
        $slide->subtitle = $data['subtitle'] ?? null;
        $slide->cta_text = $data['cta_text'] ?? null;
        $slide->cta_link = $data['cta_link'] ?? null;
        $slide->is_active = (bool) ($data['is_active'] ?? false);

        if ($request->hasFile('image')) {
            if ($slide->image) {
                Storage::disk('public')->delete($slide->image);
            }
            $slide->image = $request->file('image')->store('school-website/slides', 'public');
        }
    }
}

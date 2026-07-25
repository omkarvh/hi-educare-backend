<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteTestimonialController extends Controller
{
    public function index(): View
    {
        $testimonials = Testimonial::orderBy('sort_order')->get();

        return view('school.website.testimonials.index', compact('testimonials'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $t = new Testimonial();
        $t->school_id = Auth::user()->school_id;
        $this->fill($t, $data, $request);
        $t->sort_order = (int) Testimonial::max('sort_order') + 1;
        $t->save();

        return redirect()->back()->with('success', 'Testimonial added.');
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->fill($testimonial, $data, $request);
        $testimonial->save();

        return redirect()->back()->with('success', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        if ($testimonial->image) {
            Storage::disk('public')->delete($testimonial->image);
        }
        $testimonial->delete();

        return redirect()->back()->with('success', 'Testimonial deleted.');
    }

    /** @return array<string, mixed> */
    private function validateData(Request $request): array
    {
        return $request->validate([
            'name'         => 'required|string|max:255',
            'role'         => 'nullable|string|max:255',
            'content'      => 'required|string|max:2000',
            'is_published' => 'nullable|boolean',
            'image'        => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);
    }

    /** @param array<string, mixed> $data */
    private function fill(Testimonial $t, array $data, Request $request): void
    {
        $t->name = $data['name'];
        $t->role = $data['role'] ?? null;
        $t->content = $data['content'];
        $t->is_published = (bool) ($data['is_published'] ?? true);

        if ($request->hasFile('image')) {
            if ($t->image) {
                Storage::disk('public')->delete($t->image);
            }
            $t->image = $request->file('image')->store('school-website/testimonials', 'public');
        }
    }
}

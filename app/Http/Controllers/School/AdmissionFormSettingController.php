<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AdmissionFormField;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class AdmissionFormSettingController extends Controller
{
    public function index()
    {
        $school = auth()->user()->school;
        $fields = AdmissionFormField::where('school_id', $school->id)->orderBy('sort_order')->get();
        // If the school doesn't have a slug, generate and save a unique one
        if (empty($school->slug)) {
            $baseSlug = Str::slug($school->name);
            $slug = $baseSlug;
            $count = 1;

            // Check for uniqueness across all schools
            while (\App\Models\School::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $count;
                $count++;
            }

            $school->slug = $slug;
            $school->save();
        }

        // Builder schools serve the admission form natively as a website page,
        // so promote that on-brand URL instead of the legacy /apply link:
        //   - active custom domain → https://domain/admission
        //   - otherwise            → the /sw2/{slug}/admission preview
        // Non-builder schools keep the standalone /apply/{slug} link.
        $usesBuilder = school_website_uses_builder($school);
        if ($usesBuilder) {
            $admissionUrl = ($school->custom_domain && $school->domain_status === 'active')
                ? 'https://'.$school->custom_domain.'/admission'
                : route('school.website.builder.admission.slug', $school->slug);
        } else {
            $admissionUrl = route('public.admission.show', ['slug' => $school->slug]);
        }

        return view('school.admission-settings.index', compact('school', 'fields', 'admissionUrl', 'usesBuilder'));
    }

    public function storeField(Request $request)
    {
        $request->validate([
            'field_label' => 'required|string|max:255',
            'field_type' => 'required|string|in:text,number,select,date,textarea,file',
            'options' => 'nullable|string|max:1000',
            'is_required' => 'nullable',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        AdmissionFormField::create([
            'school_id' => auth()->user()->school_id,
            'field_label' => $request->field_label,
            'field_name' => Str::slug($request->field_label, '_'),
            'field_type' => $request->field_type,
            'options' => $request->options,
            'is_required' => $request->has('is_required'),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return back()->with('success', 'Field added successfully.');
    }

    public function updateField(Request $request, $id)
    {
        $field = AdmissionFormField::where('id', $id)
            ->where('school_id', auth()->user()->school_id)
            ->firstOrFail();

        $request->validate([
            'field_label' => 'required|string|max:255',
            'field_type' => 'required|string|in:text,number,select,date,textarea,file',
            'options' => 'nullable|string|max:1000',
            'is_required' => 'nullable',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $field->update([
            'field_label' => $request->field_label,
            'field_name' => Str::slug($request->field_label, '_'),
            'field_type' => $request->field_type,
            'options' => $request->options,
            'is_required' => $request->has('is_required'),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return back()->with('success', 'Field updated successfully.');
    }

    public function destroyField($id)
    {
        AdmissionFormField::where('id', $id)->where('school_id', auth()->user()->school_id)->delete();
        return back()->with('success', 'Field deleted successfully.');
    }

    public function updateSettings(Request $request)
    {
        $school = auth()->user()->school;

        $request->validate([
            'slug' => 'nullable|string|max:255|unique:schools,slug,' . $school->id,
            'admission_fee_amount' => 'nullable|numeric|min:0|max:999999',
            'admission_qr_code' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        $isEnabled = $request->has('admission_fee_enabled');
        $amount = $request->input('admission_fee_amount', 0);

        // Handle Slug Generation / Update
        $slug = $request->input('slug') ? Str::slug($request->input('slug')) : Str::slug($school->name);

        // Ensure uniqueness if generating from name
        if (!$request->input('slug')) {
            $baseSlug = $slug;
            $count = 1;
            while (\App\Models\School::where('slug', $slug)->where('id', '!=', $school->id)->exists()) {
                $slug = $baseSlug . '-' . $count;
                $count++;
            }
        }

        $data = [
            'slug' => $slug,
            'admission_fee_enabled' => $isEnabled,
            'admission_fee_amount'  => $amount,
        ];

        if ($request->hasFile('admission_qr_code')) {
            if ($school->admission_qr_code) {
                Storage::disk('public')->delete($school->admission_qr_code);
            }

            $path = $request->file('admission_qr_code')->store('school_qrs', 'public');
            $data['admission_qr_code'] = $path;
        }

        $school->update($data);

        return back()->with('success', 'Settings updated successfully.');
    }
}

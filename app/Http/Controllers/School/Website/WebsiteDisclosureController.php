<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Disclosure;
use App\Services\SchoolWebsite\DisclosureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteDisclosureController extends Controller
{
    public function __construct(private DisclosureService $service)
    {
    }

    public function edit(): View
    {
        $school = Auth::user()->school;
        $schema = $this->service->schema();
        $saved = $this->service->saved($school);
        $prefill = $this->service->prefill($school);
        $customRows = $this->service->customRows($school);
        $categories = $this->service->categories();

        return view('school.website.disclosure.index', compact('schema', 'saved', 'prefill', 'customRows', 'categories'));
    }

    public function update(Request $request): RedirectResponse
    {
        $school = Auth::user()->school;
        $schema = $this->service->schema();

        foreach ($schema as $category => $group) {
            $valueType = $group['value_type'] ?? 'text';

            foreach ($group['fields'] as $fieldKey => $label) {
                $value = $request->input("fields.$fieldKey");

                // Document upload for this field?
                if ($request->hasFile("files.$fieldKey")) {
                    $existing = Disclosure::withoutGlobalScopes()
                        ->where('school_id', $school->id)->where('field_key', $fieldKey)->first();
                    if ($existing && $existing->value_type === 'document' && $existing->value) {
                        Storage::disk('public')->delete($existing->value);
                    }
                    $value = $request->file("files.$fieldKey")->store('school-website/disclosure', 'public');
                    $valueTypeToStore = 'document';
                } else {
                    $valueTypeToStore = $valueType === 'document' ? 'document' : 'text';
                    // Preserve an already-uploaded document when no new file + no text supplied.
                    if ($valueType === 'document' && ($value === null || $value === '')) {
                        continue;
                    }
                }

                if ($value === null || $value === '') {
                    continue;
                }

                Disclosure::withoutGlobalScopes()->updateOrCreate(
                    ['school_id' => $school->id, 'field_key' => $fieldKey],
                    ['category' => $category, 'field_label' => $label, 'value_type' => $valueTypeToStore, 'value' => $value]
                );
            }
        }

        // --- School-added custom rows: update values / uploads -------------
        foreach ((array) $request->input('custom_fields', []) as $id => $value) {
            $row = Disclosure::withoutGlobalScopes()
                ->where('school_id', $school->id)->where('id', (int) $id)->first();
            if (!$row) {
                continue;
            }
            if ($row->value_type !== 'document' && trim((string) $value) !== '' && $value !== $row->value) {
                $row->value = trim((string) $value);
                $row->save();
            }
        }
        foreach ($request->file('custom_files', []) as $id => $file) {
            $row = Disclosure::withoutGlobalScopes()
                ->where('school_id', $school->id)->where('id', (int) $id)->first();
            if (!$row || $row->value_type !== 'document') {
                continue;
            }
            if ($row->value) {
                Storage::disk('public')->delete($row->value);
            }
            $row->value = $file->store('school-website/disclosure', 'public');
            $row->save();
        }

        // --- New custom row (CBSE format changed? School just adds it.) ----
        $newLabel = trim((string) $request->input('new_label', ''));
        if ($newLabel !== '') {
            $request->validate([
                'new_category' => 'required|in:' . implode(',', array_keys($this->service->categories())),
                'new_type'     => 'required|in:text,document',
                'new_file'     => 'nullable|file|mimes:pdf,png,jpg,jpeg,webp|max:8192',
                'new_value'    => 'nullable|string|max:2000',
            ]);

            $fieldKey = 'custom_' . \Illuminate\Support\Str::slug($newLabel, '_');
            while (Disclosure::withoutGlobalScopes()->where('school_id', $school->id)->where('field_key', $fieldKey)->exists()) {
                $fieldKey .= '_' . substr(uniqid(), -4);
            }

            $isDoc = $request->input('new_type') === 'document';
            $value = $isDoc
                ? ($request->hasFile('new_file') ? $request->file('new_file')->store('school-website/disclosure', 'public') : null)
                : trim((string) $request->input('new_value', ''));

            Disclosure::create([
                'school_id'   => $school->id,
                'category'    => $request->input('new_category'),
                'field_key'   => $fieldKey,
                'field_label' => $newLabel,
                'value_type'  => $isDoc ? 'document' : 'text',
                'value'       => $value ?: null,
                'sort_order'  => 999,
            ]);
        }

        return redirect()->back()->with('success', 'Mandatory disclosure saved.');
    }

    /** Remove a school-added custom row (baseline CBSE fields cannot be deleted). */
    public function destroyCustom(int $id): RedirectResponse
    {
        $school = Auth::user()->school;

        $schemaKeys = [];
        foreach ($this->service->schema() as $group) {
            $schemaKeys = array_merge($schemaKeys, array_keys($group['fields']));
        }

        $row = Disclosure::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('id', $id)
            ->whereNotIn('field_key', $schemaKeys)
            ->first();

        if ($row) {
            if ($row->value_type === 'document' && $row->value) {
                Storage::disk('public')->delete($row->value);
            }
            $row->delete();

            return redirect()->back()->with('success', 'Row removed.');
        }

        return redirect()->back()->with('error', 'Row not found (baseline CBSE fields cannot be removed).');
    }
}

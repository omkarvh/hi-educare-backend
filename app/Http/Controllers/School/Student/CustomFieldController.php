<?php

namespace App\Http\Controllers\School\Student;
use App\Http\Controllers\Controller;
use App\Models\CustomField;
use Illuminate\Http\Request;

class CustomFieldController extends Controller {

    public function index() {
        $customFields = CustomField::latest()->get();
        return view('school.student.custom-fields.index', compact('customFields'));
    }

    public function create() {
        return view('school.student.custom-fields.create');
    }

    public function store(Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:text,number,date,textarea,dropdown,file',
            'belongs_to' => 'required|string|in:student,staff',
            'is_required' => 'nullable|boolean',
            'options' => 'nullable|string',
        ]);

        $validated['is_required'] = $request->has('is_required');
        
        if ($validated['type'] === 'dropdown' && !empty($validated['options'])) {
            $optionsArray = array_map('trim', explode(',', $validated['options']));
            $validated['options'] = array_values(array_filter($optionsArray));
        } else {
            $validated['options'] = null;
        }

        CustomField::create($validated);
        return redirect()->route('school.custom-fields.index')->with('success', 'Custom Field created successfully.');
    }

    public function edit(CustomField $customField) {
        return view('school.student.custom-fields.edit', compact('customField'));
    }

    public function update(Request $request, CustomField $customField) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:text,number,date,textarea,dropdown,file',
            'belongs_to' => 'required|string|in:student,staff',
            'is_required' => 'nullable|boolean',
            'options' => 'nullable|string',
        ]);

        $validated['is_required'] = $request->has('is_required');

        if ($validated['type'] === 'dropdown' && !empty($validated['options'])) {
            $optionsArray = array_map('trim', explode(',', $validated['options']));
            $validated['options'] = array_values(array_filter($optionsArray));
        } else {
            $validated['options'] = null;
        }

        // Saved answers are stored against the owner this field had when they were
        // written, so re-pointing it at the other form (or changing how its value is
        // stored) would strand every one of them. Rename freely, re-home only while empty.
        $hasValues = \App\Models\CustomFieldValue::where('custom_field_id', $customField->id)->exists();
        if ($hasValues && ($validated['belongs_to'] !== $customField->belongs_to || $validated['type'] !== $customField->type)) {
            return redirect()->route('school.custom-fields.index')
                ->with('error', 'This field already has saved answers, so its form and type can no longer be changed. Create a new field instead.');
        }

        $customField->update($validated);
        return redirect()->route('school.custom-fields.index')->with('success', 'Custom Field updated successfully.');
    }

    public function destroy(CustomField $customField) {
        // S5 FIX: Safe-delete — block if field has saved values
        if (\App\Models\CustomFieldValue::where('custom_field_id', $customField->id)->exists()) {
            $owner = $customField->belongs_to === 'staff' ? 'staff' : 'student';
            return redirect()->route('school.custom-fields.index')
                ->with('error', "Cannot delete this field because it has saved values on {$owner} records. Remove those values first.");
        }

        $customField->delete();
        return redirect()->route('school.custom-fields.index')->with('success', 'Custom Field deleted successfully.');
    }
    
}
<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\StudyCenter;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Syllabus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudyMaterialController extends Controller
{
    public function index(Request $request): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $selected_class_id = $request->get('class_id');
        $selected_subject_id = $request->get('subject_id');
        $subjects = collect();
        $materials = collect();

        if ($selected_class_id) {
            $subjects = Subject::whereHas('schoolClasses', function ($query) use ($selected_class_id) {
                $query->where('school_class_id', $selected_class_id);
            })->get();
        }

        if ($selected_class_id && $selected_subject_id) {
            $materials = StudyMaterial::where('subject_id', $selected_subject_id)
                ->with('syllabus')
                ->latest()
                ->get()
                ->groupBy('syllabus.title'); // Group materials by their syllabus topic
        }

        if ($request->ajax()) {
            return view('school.study-center.materials._list', compact('materials', 'selected_class_id', 'selected_subject_id'));
        }

        return view('school.study-center.materials.index', compact('classes', 'subjects', 'materials', 'selected_class_id', 'selected_subject_id'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'syllabus_id' => 'nullable|exists:syllabuses,id',
            'title' => 'required|string|max:255',
            'type' => 'required|in:file,video_link,other_link',
            'content_file' => 'nullable|required_if:type,file|file|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png|max:10240',
            'content_link' => 'nullable|required_if:type,video_link,other_link|url',
        ]);

        $content = null;

        if ($validated['type'] === 'file' && $request->hasFile('content_file')) {
            $content = $request->file('content_file')->store('study_materials', 'public');
        } else {
            $content = $validated['content_link'] ?? null;
        }

        // school_id is auto-set by BelongsToSchool trait's creating event
        StudyMaterial::create([
            'subject_id' => $validated['subject_id'],
            'syllabus_id' => $validated['syllabus_id'] ?? null,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'content' => $content,
        ]);

        return redirect()->back()->with('success', 'Study material uploaded successfully.');
    }

    public function show(StudyMaterial $material): JsonResponse
    {
        return response()->json($material);
    }

    public function update(Request $request, StudyMaterial $material): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'syllabus_id' => 'nullable|exists:syllabuses,id',
            'type' => 'required|in:file,video_link,other_link',
            'content_file' => 'nullable|required_if:type,file|file|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png|max:10240',
            'content_link' => 'nullable|required_if:type,video_link,other_link|url',
        ]);

        $data = [
            'title' => $validated['title'],
            'syllabus_id' => $validated['syllabus_id'] ?? null,
            'type' => $validated['type'],
        ];
        $content = $material->content;

        if ($validated['type'] === 'file') {
            if ($request->hasFile('content_file')) {
                if ($material->type === 'file' && $material->content) {
                    Storage::disk('public')->delete($material->content);
                }
                $content = $request->file('content_file')->store('study_materials', 'public');
            }
        } else {
            if ($material->type === 'file' && $material->content) {
                Storage::disk('public')->delete($material->content);
            }
            $content = $validated['content_link'] ?? null;
        }

        $data['content'] = $content;
        $material->update($data);

        return redirect()->back()->with('success', 'Study material updated successfully.');
    }

    public function destroy(StudyMaterial $material): RedirectResponse
    {
        if ($material->type === 'file') {
            Storage::disk('public')->delete($material->content);
        }
        $material->delete();

        return redirect()->back()->with('success', 'Study material deleted successfully.');
    }

    /**
     * Return study materials for a given subject (AJAX endpoint).
     */
    public function getMaterialsBySubject(Subject $subject): JsonResponse
    {
        $materials = StudyMaterial::where('subject_id', $subject->id)
                                  ->get(['id', 'title']);
        return response()->json($materials);
    }
}
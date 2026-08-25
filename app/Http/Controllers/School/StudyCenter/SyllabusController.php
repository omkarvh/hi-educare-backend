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

class SyllabusController extends Controller
{
    public function index(Request $request): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $selected_class_id = $request->get('class_id');
        $selected_subject_id = $request->get('subject_id');
        $subjects = collect();
        $syllabuses = collect();

        if ($selected_class_id) {
            $subjects = Subject::whereHas('schoolClasses', fn($q) => $q->where('school_class_id', $selected_class_id))->get();
        }

        if ($selected_class_id && $selected_subject_id) {
            $syllabuses = Syllabus::where('school_class_id', $selected_class_id)
                ->where('subject_id', $selected_subject_id)
                ->whereNull('parent_id')
                ->with(['children.studyMaterials', 'studyMaterials'])
                ->orderBy('order')
                ->get();
        }

        if ($request->ajax()) {
            return view('school.study-center.syllabus._structure', compact('syllabuses', 'selected_class_id', 'selected_subject_id'));
        }

        return view('school.study-center.syllabus.index', compact('classes', 'subjects', 'syllabuses', 'selected_class_id', 'selected_subject_id'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('school.study-center.syllabus.index')
                         ->with('info', 'Please select a Class and Subject to add a new syllabus item.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:syllabuses,id',
            'description' => 'nullable|string',
        ]);

        // school_id is auto-set by BelongsToSchool trait's creating event
        Syllabus::create($validated);

        return redirect()->back()->with('success', 'Syllabus item created successfully.');
    }

    public function edit(Syllabus $syllabus): View
    {
        $chapters = Syllabus::where('school_class_id', $syllabus->school_class_id)
                            ->where('subject_id', $syllabus->subject_id)
                            ->whereNull('parent_id')
                            ->where('id', '!=', $syllabus->id)
                            ->get();

        return view('school.study-center.syllabus.edit', compact('syllabus', 'chapters'));
    }

    public function update(Request $request, Syllabus $syllabus): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:syllabuses,id',
            'description' => 'nullable|string',
        ]);

        $syllabus->update($validated);

        $queryParams = ['class_id' => $syllabus->school_class_id, 'subject_id' => $syllabus->subject_id];
        return redirect()->route('school.study-center.syllabus.index', $queryParams)->with('success', 'Syllabus item updated successfully.');
    }

    public function destroy(Syllabus $syllabus): RedirectResponse
    {
        // Nullify syllabus_id on linked study materials to prevent orphan references
        StudyMaterial::where('syllabus_id', $syllabus->id)->update(['syllabus_id' => null]);
        // Also handle children's materials
        $childIds = $syllabus->children()->pluck('id');
        if ($childIds->isNotEmpty()) {
            StudyMaterial::whereIn('syllabus_id', $childIds)->update(['syllabus_id' => null]);
        }
        $syllabus->delete();
        return redirect()->back()->with('success', 'Syllabus item and its topics deleted successfully.');
    }

    public function getTopicsBySubject(Subject $subject): JsonResponse
    {
        // The BelongsToSchool trait will automatically scope this query to the current school
        $chapters = Syllabus::where('subject_id', $subject->id)
                            ->whereNull('parent_id')
                            ->orderBy('order')
                            ->with('children')
                            ->get();

        $formatted = [];
        foreach ($chapters as $chapter) {
            $formatted[] = [
                'id' => $chapter->id,
                'title' => $chapter->title,
            ];
            foreach ($chapter->children as $child) {
                $formatted[] = [
                    'id' => $child->id,
                    'title' => '  — ' . $child->title,
                ];
            }
        }

        return response()->json($formatted);
    }
}

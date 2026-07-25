<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudyMaterial;
use App\Models\Syllabus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudyCenterController extends Controller
{
    /**
     * Get the syllabus structure for the active student, with optional search.
     */
    public function getSyllabus(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');
        $searchQuery = $request->input('search'); // <<< ADDED: Get search query

        $student = Student::with('currentSession.schoolClass.subjects')->findOrFail($studentId);
        if (!$student->currentSession) {
            return response()->json(['error' => 'No active session found for this student.'], 422);
        }
        $classId = $student->currentSession->school_class_id;

        // Start with base query for top-level syllabus entries
        $query = Syllabus::where('school_class_id', $classId)
            ->whereNull('parent_id')
            ->orderBy('order');

        // Apply search filter if present
        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('title', 'like', "%$searchQuery%")
                  ->orWhere('description', 'like', "%$searchQuery%")
                  // Also search in related materials and children (more complex eager loading)
                  ->orWhereHas('studyMaterials', function ($mq) use ($searchQuery) {
                      $mq->where('title', 'like', "%$searchQuery%")
                         ->orWhere('content', 'like', "%$searchQuery%");
                  })
                  ->orWhereHas('children', function ($cq) use ($searchQuery) {
                      $cq->where('title', 'like', "%$searchQuery%")
                         ->orWhere('description', 'like', "%$searchQuery%");
                  });
            });
        }

        // Eager load relationships
        $syllabuses = $query->with([
            'children' => fn($q) => $q->orderBy('order')->with(['studyMaterials', 'subject']), // Load subject for children too
            'studyMaterials',
            'subject',
        ])->get();
        
        $formattedSyllabus = $syllabuses->map(function ($syllabus) {
            return $this->_formatSyllabusNode($syllabus);
        });

        return response()->json(['data' => $formattedSyllabus]);
    }

    /**
     * Helper to format a syllabus node (including its children and materials)
     */
    protected function _formatSyllabusNode(Syllabus $syllabus)
    {
        return [
            'id' => $syllabus->id,
            'title' => $syllabus->title,
            'description' => $syllabus->description,
            'subject_name' => $syllabus->subject->name ?? 'N/A',
            'materials' => $syllabus->studyMaterials->map(function ($material) {
                return $this->_formatStudyMaterial($material);
            }),
            'children' => $syllabus->children->map(function ($child) {
                return $this->_formatSyllabusNode($child);
            }),
        ];
    }

    /**
     * Get general study materials not linked to a specific syllabus topic, with optional search.
     */
    public function getStudyMaterials(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');
        $searchQuery = $request->input('search'); // <<< ADDED: Get search query

        $student = Student::with('currentSession.schoolClass.subjects')->findOrFail($studentId);
        if (!$student->currentSession) {
            return response()->json(['error' => 'No active session found for this student.'], 422);
        }
        $classId = $student->currentSession->school_class_id;

        $subjectIds = $student->currentSession->schoolClass->subjects->pluck('id');

        $query = StudyMaterial::whereIn('subject_id', $subjectIds)
            ->whereNull('syllabus_id')
            ->with('subject')
            ->latest();
        
        // Apply search filter if present
        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('title', 'like', "%$searchQuery%")
                  ->orWhere('content', 'like', "%$searchQuery%");
            });
        }

        $generalMaterials = $query->get()->groupBy('subject.name');
        
        $formattedMaterials = $generalMaterials->map(function ($materials, $subjectName) {
            return [
                'subject_name' => $subjectName,
                'materials' => $materials->map(function ($material) {
                    return $this->_formatStudyMaterial($material);
                }),
            ];
        })->values();

        return response()->json(['data' => $formattedMaterials]);
    }

    /**
     * Helper to format a study material for API response.
     */
    protected function _formatStudyMaterial(StudyMaterial $material)
    {
        return [
            'id' => $material->id,
            'title' => $material->title,
            'type' => $material->type,
            // Adjust content based on type for direct link/file access
            'content' => $material->type === 'file' ? \App\Support\Media::url($material->content) : $material->content,
            'subject_name' => $material->subject->name ?? 'N/A',
            'created_at' => $material->created_at->toDateTimeString(),
        ];
    }

    /**
     * Downloads a study material file (no change needed here).
     */
    public function downloadStudyMaterial(Request $request, $materialId)
    {
        $material = StudyMaterial::findOrFail($materialId);

        $studentId = $request->input('student_id');
        $student = Student::with('currentSession')->findOrFail($studentId);
        if (!$student->currentSession) {
            abort(422, 'No active session found for this student.');
        }
        $classId = $student->currentSession->school_class_id;

        if ($material->school_id != $student->school_id || ($material->subject && $material->subject->schoolClasses()->where('school_class_id', $classId)->doesntExist())) {
             abort(403, 'Unauthorized access to this study material.');
        }

        if ($material->type !== 'file' || !Storage::disk('public')->exists($material->content)) {
            abort(404, 'File not found or not a downloadable material.');
        }

        return Storage::disk('public')->download($material->content, $material->title . '.' . pathinfo($material->content, PATHINFO_EXTENSION));
    }
}
<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HomeworkController extends Controller
{
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Homework::where('school_id', $user->school_id)
            ->when($this->currentSessionWindow(), fn ($q, $window) => $q->whereBetween('due_date', $window))
            ->with(['subject:id,name', 'schoolClass:id,name', 'section:id,name'])
            // Submission progress for the list cards: how many students have
            // submitted, and of those how many are graded.
            ->withCount([
                'submissions',
                'submissions as evaluated_count' => fn ($q) => $q->whereNotNull('evaluated_at'),
            ])
            ->latest('due_date');

        if ($staff = $user->staff) {
            $sectionIds = $staff->getAllottedSectionIds();
            $query->where(function($q) use ($staff, $sectionIds) {
                $q->where('staff_id', $staff->id)
                  ->orWhereIn('section_id', $sectionIds);
            });
        }

        $homeworks = $query->paginate(20);

        // Attach the section's student total (the "/ N" denominator) — computed
        // once per unique class+section so a page of 20 costs a handful of
        // counts, not 20. Mirrors the web panel's students_count logic.
        $sessionId = $this->currentSessionId();
        $studentCounts = [];
        foreach ($homeworks->getCollection() as $hw) {
            $key = $hw->school_class_id . '-' . $hw->section_id;
            if (!array_key_exists($key, $studentCounts)) {
                $studentCounts[$key] = \App\Models\Student::whereOnRoster($sessionId)->whereHas('sessions', function ($q) use ($hw, $sessionId) {
                    $q->where('school_class_id', $hw->school_class_id)
                      ->where('section_id', $hw->section_id);
                    if ($sessionId) {
                        $q->where('academic_session_id', $sessionId);
                    }
                })->count();
            }
            $hw->setAttribute('students_count', $studentCounts[$key]);
        }

        return $homeworks;
    }

    private function authorizeHomeworkAccess(Request $request, Homework $homework): void
    {
        if ($homework->school_id !== $request->user()->school_id) {
            abort(403, 'Unauthorized access to this school\'s records.');
        }

        if ($staff = $request->user()->staff) {
            $sectionIds = $staff->getAllottedSectionIds();
            if ($homework->staff_id !== $staff->id && !$sectionIds->contains($homework->section_id)) {
                abort(403, 'This homework belongs to a section outside your allotted classes.');
            }
        }
    }

    public function show(Request $request, Homework $homework)
    {
        $this->authorizeHomeworkAccess($request, $homework);

        $homework->load(['subject:id,name', 'schoolClass:id,name', 'section:id,name']);
        
        $students = $homework->section->students()
            ->select('students.id', 'students.first_name', 'students.last_name', 'students.roll_no', 'student_session.section_id')
            ->orderBy('students.roll_no')
            ->get();
            
        $students->load(['submissions' => function ($query) use ($homework) {
            $query->where('homework_id', $homework->id)
                  ->select('id', 'homework_id', 'student_id', 'file_path', 'marks', 'remarks', 'submitted_at', 'evaluated_by', 'evaluated_at');
        }]);

        return response()->json(['data' => ['homework' => $homework, 'students' => $students]]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'required|date',
            'file' => 'nullable|file|mimes:pdf,doc,docx,jpg,png,zip,jpeg,ppt,pptx,xls,xlsx|max:10240',
        ]);

        $staff = $request->user()->staff;
        if (!$staff) {
            return response()->json(['message' => 'This user account is not linked to a valid staff profile.'], 403);
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('homework_attachments', 'public');
        }

        try {
            DB::beginTransaction();

            $homework = Homework::create([
                'school_id' => $request->user()->school_id,
                'staff_id' => $staff->id,
                'school_class_id' => $request->school_class_id,
                'section_id' => $request->section_id,
                'subject_id' => $request->subject_id,
                'title' => $request->title,
                'description' => $request->description,
                'due_date' => $request->due_date,
                'file_path' => $filePath,
            ]);

            DB::commit();

            return response()->json(['message' => 'Homework created successfully.', 'data' => $homework], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            if ($filePath) {
                Storage::disk('public')->delete($filePath);
            }
            throw $e;
        }
    }

    /**
     * Evaluate a student's submission.
     */
    public function evaluate(Request $request, HomeworkSubmission $submission)
    {
        // Strict scope enforcement:
        $this->authorizeHomeworkAccess($request, $submission->homework);

        $request->validate([
            'marks' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);
        
        $evaluator = $request->user()->staff;
        if (!$evaluator) {
             return response()->json(['message' => 'Your account is not linked to a staff profile.'], 403);
        }

        try {
            DB::beginTransaction();

            $submission->update([
                'marks' => $request->marks,
                'remarks' => $request->remarks,
                'evaluated_by' => $evaluator->id,
                'evaluated_at' => now(),
            ]);

            DB::commit();

            return response()->json(['message' => 'Submission evaluated successfully.', 'data' => $submission]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
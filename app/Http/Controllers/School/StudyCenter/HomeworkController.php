<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\StudyCenter;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\SchoolClass;
use App\Models\Staff;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

// Import Job
use App\Jobs\SendHomeworkNotifications;

class HomeworkController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $showAll = $request->query('session') === 'all';
        return view('school.study-center.homework.index', compact('classes', 'showAll'));
    }

    public function getData(Request $request): JsonResponse
    {
        $query = Homework::with(['schoolClass', 'section', 'subject', 'staff.user', 'submissions'])
            ->where('school_id', Auth::user()->school_id);

        if ($window = $this->sessionWindow($request)) {
            $query->whereBetween('due_date', $window);
        }

        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }

        return DataTables::of($query)
            ->addColumn('class_section', function ($homework) {
                return ($homework->schoolClass->name ?? 'N/A') . ' - ' . ($homework->section->name ?? 'N/A');
            })
            ->editColumn('due_date', function ($homework) {
                return $homework->due_date ? $homework->due_date->format('d M, Y') : 'N/A';
            })
            ->addColumn('assigned_by', function ($homework) {
                return $homework->staff->user->name ?? 'Unassigned';
            })
            ->addColumn('status', function ($homework) {
                $dueDate = $homework->due_date;
                $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
                $studentsCount = \App\Models\Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($homework, $currentSessionId) {
                    $q->where('school_class_id', $homework->school_class_id)
                      ->where('section_id', $homework->section_id);
                    if ($currentSessionId) {
                        $q->where('academic_session_id', $currentSessionId);
                    }
                })->count();
                $evaluatedCount = $homework->submissions->whereNotNull('evaluated_at')->count();

                if ($studentsCount > 0 && $evaluatedCount >= $studentsCount) {
                    return '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Evaluated</span>';
                } elseif ($dueDate && $dueDate->isPast()) {
                    return '<span class="badge badge-danger px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i> Overdue</span>';
                } else {
                    return '<span class="badge badge-primary px-2 py-1"><i class="fas fa-clock mr-1"></i> Active</span>';
                }
            })
            ->addColumn('submissions_stats', function ($homework) {
                $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
                $studentsCount = \App\Models\Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($homework, $currentSessionId) {
                    $q->where('school_class_id', $homework->school_class_id)
                      ->where('section_id', $homework->section_id);
                    if ($currentSessionId) {
                        $q->where('academic_session_id', $currentSessionId);
                    }
                })->count();
                $submissionsCount = $homework->submissions->count();
                $percentage = $studentsCount > 0 ? round(($submissionsCount / $studentsCount) * 100) : 0;

                return '
                    <div class="mb-1"><strong>' . $submissionsCount . ' / ' . $studentsCount . '</strong> (' . $percentage . '%)</div>
                    <div class="progress" style="height: 6px; border-radius: 3px; background-color: #e9ecef;">
                        <div class="progress-bar bg-info" role="progressbar" style="width: ' . $percentage . '%" aria-valuenow="' . $percentage . '" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                ';
            })
            ->addColumn('actions', function ($homework) {
                $submissionsUrl = route('school.study-center.homework.submissions', $homework);
                $editUrl = route('school.study-center.homework.edit', $homework);
                $deleteUrl = route('school.study-center.homework.destroy', $homework);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-info dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            Actions
                        </button>
                        <div class="dropdown-menu">
                            <a class="dropdown-item text-success" href="' . $submissionsUrl . '"><i class="fas fa-clipboard-list mr-1"></i> Submissions</a>
                            <a class="dropdown-item text-primary" href="' . $editUrl . '"><i class="fas fa-edit mr-1"></i> Edit</a>
                            <div class="dropdown-divider"></div>
                            <form action="' . $deleteUrl . '" method="POST" onsubmit="return confirm(\'Are you sure you want to delete this homework assignment?\')" class="d-inline">
                                ' . $csrf . '
                                ' . $method . '
                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash-alt mr-1"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                ';
            })
            ->rawColumns(['status', 'submissions_stats', 'actions'])
            ->make(true);
    }

    public function create(): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $teachers = Staff::with('user')->get(); // Auto-scoped via BelongsToSchool trait
        return view('school.study-center.homework.create', compact('classes', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'staff_id' => 'required|exists:staff,id',
            'due_date' => 'required|date|after_or_equal:today',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,doc,docx,jpg,png,zip|max:10240',
            'study_material_id' => 'nullable|exists:study_materials,id',
        ]);

        $validated['school_id'] = Auth::user()->school_id;

        if ($request->hasFile('file')) {
            $validated['file_path'] = $request->file('file')->store('homework_attachments', 'public');
        }

        // 1. Create Homework
        $homework = Homework::create($validated);

        // 2. Dispatch Notification Job
        SendHomeworkNotifications::dispatch($homework);

        return redirect()->route('school.study-center.homework.index')->with('success', 'Homework created successfully and notifications are being sent.');
    }

    public function edit(Homework $homework): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $teachers = Staff::with('user')->get(); // Auto-scoped via BelongsToSchool trait
        return view('school.study-center.homework.edit', compact('homework', 'classes', 'teachers'));
    }

    public function update(Request $request, Homework $homework): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'staff_id' => 'required|exists:staff,id',
            'due_date' => 'required|date',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,doc,docx,jpg,png,zip|max:10240',
            'study_material_id' => 'nullable|exists:study_materials,id',
        ]);

        if ($request->hasFile('file')) {
            if ($homework->file_path) {
                Storage::disk('public')->delete($homework->file_path);
            }
            $validated['file_path'] = $request->file('file')->store('homework_attachments', 'public');
        }

        $homework->update($validated);
        return redirect()->route('school.study-center.homework.index')->with('success', 'Homework updated successfully.');
    }

    public function destroy(Homework $homework): RedirectResponse
    {
        // Delete all submission files first
        foreach ($homework->submissions as $submission) {
            if ($submission->getRawOriginal('file_path')) {
                \App\Support\Media::delete($submission->getRawOriginal('file_path'));
            }
        }
        $homework->submissions()->delete();

        if ($homework->file_path) {
            Storage::disk('public')->delete($homework->file_path);
        }
        $homework->delete();
        return redirect()->route('school.study-center.homework.index')->with('success', 'Homework and its submissions deleted successfully.');
    }

    public function showSubmissions(Homework $homework): View
    {
        $submissions = $homework->submissions()->with('student.user')->get();
        
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        $totalStudents = \App\Models\Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($homework, $currentSessionId) {
            $q->where('school_class_id', $homework->school_class_id)
              ->where('section_id', $homework->section_id);
            if ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId);
            }
        })->count();
            
        $submittedCount = $submissions->count();
        $evaluatedCount = $submissions->whereNotNull('evaluated_at')->count();
        $pendingCount = $submittedCount - $evaluatedCount;

        return view('school.study-center.homework.submissions', compact(
            'homework',
            'submissions',
            'totalStudents',
            'submittedCount',
            'evaluatedCount',
            'pendingCount'
        ));
    }

    public function evaluateSubmission(Request $request, HomeworkSubmission $homework_submission): RedirectResponse
    {
        $validated = $request->validate([
            'marks' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:2000',
        ]);

        $staff = Staff::where('user_id', Auth::id())->first();
        if (!$staff) {
            return redirect()->back()->with('error', 'You do not have a staff profile to evaluate homework.');
        }

        $homework_submission->update([
            'marks' => $validated['marks'],
            'remarks' => $validated['remarks'] ?? null,
            'evaluated_by' => $staff->id,
            'evaluated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Homework evaluated successfully.');
    }

    public function batchEvaluateSubmission(Request $request, Homework $homework): RedirectResponse
    {
        $validated = $request->validate([
            'evaluations' => 'required|array',
            'evaluations.*.submission_id' => 'required|exists:homework_submissions,id',
            'evaluations.*.marks' => 'nullable|numeric|min:0',
            'evaluations.*.remarks' => 'nullable|string|max:2000',
        ]);

        $staff = Staff::where('user_id', Auth::id())->first();
        if (!$staff) {
            return redirect()->back()->with('error', 'You do not have a staff profile to evaluate homework.');
        }

        foreach ($validated['evaluations'] as $eval) {
            if (isset($eval['marks'])) {
                HomeworkSubmission::where('id', $eval['submission_id'])
                    ->where('homework_id', $homework->id)
                    ->update([
                        'marks' => $eval['marks'],
                        'remarks' => $eval['remarks'] ?? null,
                        'evaluated_by' => $staff->id,
                        'evaluated_at' => now(),
                    ]);
            }
        }

        return redirect()->back()->with('success', 'Batch homework submissions evaluated successfully.');
    }

    /**
     * Get real-time stats for dashboard count cards.
     */
    public function getStats(Request $request): JsonResponse
    {
        $schoolId = Auth::user()->school_id;
        $classId = $request->get('class_id');

        $query = Homework::where('school_id', $schoolId);
        if ($window = $this->sessionWindow($request)) {
            $query->whereBetween('due_date', $window);
        }
        if ($classId) {
            $query->where('school_class_id', $classId);
        }

        $allHomeworks = $query->with('submissions')->get();

        $total = $allHomeworks->count();
        $active = 0;
        $overdue = 0;
        $fullyEvaluated = 0;

        foreach ($allHomeworks as $hw) {
            $isOverdue = $hw->due_date && $hw->due_date->isPast();
            
            $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
            $studentsCount = \App\Models\Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($hw, $currentSessionId) {
                $q->where('school_class_id', $hw->school_class_id)
                  ->where('section_id', $hw->section_id);
                if ($currentSessionId) {
                    $q->where('academic_session_id', $currentSessionId);
                }
            })->count();
            
            $evaluatedCount = $hw->submissions->whereNotNull('evaluated_at')->count();

            if ($isOverdue) {
                $overdue++;
            } else {
                $active++;
            }

            if ($studentsCount > 0 && $evaluatedCount >= $studentsCount) {
                $fullyEvaluated++;
            }
        }

        // Additional Analytics for AJAX / Chart.js
        $classes = SchoolClass::where('school_id', $schoolId)->orderedByLevel()->get();
        $classSubmissionRates = [];
        
        foreach ($classes as $class) {
            $homeworks = Homework::where('school_id', $schoolId)
                ->where('school_class_id', $class->id)
                ->where('created_at', '>=', now()->subDays(30))
                ->get();
            
            $totalExpected = 0;
            $totalActual = 0;
            
            foreach ($homeworks as $hw) {
                $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
                $studentsCount = \App\Models\Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($hw, $currentSessionId) {
                    $q->where('school_class_id', $hw->school_class_id)
                      ->where('section_id', $hw->section_id);
                    if ($currentSessionId) {
                        $q->where('academic_session_id', $currentSessionId);
                    }
                })->count();
                $submissionsCount = $hw->submissions()->count();
                
                $totalExpected += $studentsCount;
                $totalActual += $submissionsCount;
            }
            
            $rate = $totalExpected > 0 ? round(($totalActual / $totalExpected) * 100, 1) : 0;
            
            if ($totalExpected > 0) {
                $classSubmissionRates[$class->name] = $rate;
            }
        }

        $subjects = \App\Models\Subject::where('school_id', $schoolId)->get();
        $subjectAverages = [];
        
        foreach ($subjects as $subject) {
            $avg = HomeworkSubmission::whereHas('homework', function ($q) use ($subject, $schoolId) {
                $q->where('subject_id', $subject->id)->where('school_id', $schoolId);
            })
            ->whereNotNull('marks')
            ->avg('marks');
            
            if ($avg !== null) {
                $subjectAverages[$subject->name] = round((float)$avg, 2);
            }
        }

        return response()->json([
            'total' => $total,
            'active' => $active,
            'overdue' => $overdue,
            'fullyEvaluated' => $fullyEvaluated,
            'classSubmissionRates' => $classSubmissionRates,
            'subjectAverages' => $subjectAverages,
        ]);
    }
}

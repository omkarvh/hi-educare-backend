<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\StudyCenter;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\LiveClass;
use App\Models\StudyMaterial;
use App\Models\Syllabus;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request): View
    {
        $schoolId = Auth::user()->school_id;

        // Recipe B: dated widgets (homework due_date, live-class start_time)
        // follow the effective session's window. Syllabus and study materials
        // are static per-class teaching content with no session axis.
        $window = $this->sessionWindow($request);

        // 1. Quick Stats
        $totalSyllabusItems = Syllabus::where('school_id', $schoolId)->count();
        $totalMaterials = StudyMaterial::where('school_id', $schoolId)->count();

        $activeHomework = Homework::where('school_id', $schoolId)
            ->when($window, fn ($q) => $q->whereBetween('due_date', $window))
            ->where(function ($q) {
                $q->whereNull('due_date')
                  ->orWhere('due_date', '>=', now()->startOfDay());
            })
            ->count();

        $scheduledClasses = LiveClass::where('school_id', $schoolId)
            ->when($window, fn ($q) => $q->whereBetween('start_time', $window))
            ->where('status', 'scheduled')
            ->count();

        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        // 2. Recent Homework (last 5 with submission rate)
        $recentHomework = Homework::where('school_id', $schoolId)
            ->when($window, fn ($q) => $q->whereBetween('due_date', $window))
            ->with(['schoolClass', 'section', 'subject', 'submissions'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($hw) use ($currentSessionId) {
                $studentsCount = Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($hw, $currentSessionId) {
                    $q->where('school_class_id', $hw->school_class_id)
                      ->where('section_id', $hw->section_id);
                    if ($currentSessionId) {
                        $q->where('academic_session_id', $currentSessionId);
                    }
                })->count();
                $submissionsCount = $hw->submissions->count();
                $rate = $studentsCount > 0 ? round(($submissionsCount / $studentsCount) * 100) : 0;
                
                $hw->students_count = $studentsCount;
                $hw->submissions_count = $submissionsCount;
                $hw->submission_rate = $rate;
                return $hw;
            });

        // 3. Upcoming Live Classes (next 5)
        $upcomingLiveClasses = LiveClass::where('school_id', $schoolId)
            ->when($window, fn ($q) => $q->whereBetween('start_time', $window))
            ->whereIn('status', ['scheduled', 'live'])
            ->orderBy('start_time', 'asc')
            ->limit(5)
            ->with(['schoolClass', 'section', 'subject', 'staff.user'])
            ->get();

        // 4. Material Upload Stats
        $materialCounts = StudyMaterial::where('school_id', $schoolId)
            ->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type')
            ->toArray();

        $materialStats = [
            'file' => $materialCounts['file'] ?? 0,
            'video_link' => $materialCounts['video_link'] ?? 0,
            'web_link' => $materialCounts['web_link'] ?? 0,
        ];

        // 5. Chart Data: Submission Rate by Class (last 30 days)
        $classes = SchoolClass::where('school_id', $schoolId)->orderedByLevel()->get();
        $classSubmissionRates = [];
        
        foreach ($classes as $class) {
            $homeworks = Homework::where('school_id', $schoolId)
                ->where('school_class_id', $class->id)
                ->when($window, fn ($q) => $q->whereBetween('due_date', $window))
                ->where('created_at', '>=', now()->subDays(30))
                ->get();
            
            $totalExpected = 0;
            $totalActual = 0;
            
            foreach ($homeworks as $hw) {
                $studentsCount = Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($hw, $currentSessionId) {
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
            
            // Only include classes that have homework assignments in the last 30 days
            if ($totalExpected > 0) {
                $classSubmissionRates[$class->name] = $rate;
            }
        }

        // 6. Chart Data: Average Marks by Subject
        $subjects = Subject::where('school_id', $schoolId)->get();
        $subjectAverages = [];
        
        foreach ($subjects as $subject) {
            $avg = HomeworkSubmission::whereHas('homework', function ($q) use ($subject, $schoolId, $window) {
                $q->where('subject_id', $subject->id)->where('school_id', $schoolId)
                    ->when($window, fn ($qq) => $qq->whereBetween('due_date', $window));
            })
            ->whereNotNull('marks')
            ->avg('marks');
            
            if ($avg !== null) {
                $subjectAverages[$subject->name] = round((float)$avg, 2);
            }
        }

        return view('school.study-center.dashboard', compact(
            'totalSyllabusItems',
            'totalMaterials',
            'activeHomework',
            'scheduledClasses',
            'recentHomework',
            'upcomingLiveClasses',
            'materialStats',
            'classSubmissionRates',
            'subjectAverages'
        ));
    }
    public function guide(): View
    {
        return view('school.study-center.guide');
    }
}

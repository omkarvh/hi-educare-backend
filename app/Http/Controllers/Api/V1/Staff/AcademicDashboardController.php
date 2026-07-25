<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentSession;
use App\Models\Subject;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AcademicDashboardController extends Controller
{
    /**
     * Get data for the Staff App Academics Dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Permission check
        if (! $user->can('academics.dashboard.view') && ! $user->hasRole('school_admin')) {
            return response()->json([
                'message' => 'You do not have permission to view the academics dashboard.'
            ], 403);
        }

        $schoolId = $user->school_id;

        try {
            // Current session
            $currentSession = AcademicSession::where('school_id', $schoolId)
                ->where('is_current', true)
                ->first();

            // Stat cards
            $totalClasses = SchoolClass::where('school_id', $schoolId)->count();
            $totalSections = Section::where('school_id', $schoolId)->count();
            $activeSubjects = Subject::where('school_id', $schoolId)->count();

            // Students in current session
            $studentsToPromote = 0;
            if ($currentSession) {
                $studentsToPromote = StudentSession::where('academic_session_id', $currentSession->id)->count();
            }

            // Timetable completion: sections that have at least one timetable entry vs total sections
            $timetableCompletion = 0;
            $sectionsWithoutTimetable = 0;
            $sectionsWithTimetableIds = [];
            
            if ($totalSections > 0) {
                $sectionIds = Section::where('school_id', $schoolId)->pluck('id');
                $sectionsWithTimetableIds = Timetable::whereIn('section_id', $sectionIds)
                    ->distinct('section_id')
                    ->pluck('section_id')
                    ->toArray();
                
                $sectionsWithTimetableCount = count($sectionsWithTimetableIds);
                $timetableCompletion = (int) round(($sectionsWithTimetableCount / $totalSections) * 100);
                $sectionsWithoutTimetable = $totalSections - $sectionsWithTimetableCount;
            }

            // Class & Section overview (lightweight for mobile)
            $classes = SchoolClass::where('school_id', $schoolId)
                ->with(['sections', 'coordinator.user:id,name'])
                ->orderedByLevel()
                ->get();

            // Attach student counts per class
            $studentCounts = [];
            if ($currentSession) {
                $classIds = $classes->pluck('id')->toArray();
                $studentCounts = StudentSession::where('academic_session_id', $currentSession->id)
                    ->whereIn('school_class_id', $classIds)
                    ->selectRaw('school_class_id, COUNT(*) as student_count')
                    ->groupBy('school_class_id')
                    ->pluck('student_count', 'school_class_id')
                    ->toArray();
            }

            $classOverview = $classes->map(function ($c) use ($studentCounts) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'sections' => $c->sections->pluck('name')->implode(', '),
                    'coordinator_name' => $c->coordinator ? $c->coordinator->user->name : 'Not Assigned',
                    'student_count' => $studentCounts[$c->id] ?? 0,
                ];
            });

            // Today's timetable (next 5 entries)
            $dayOfWeek = strtolower(Carbon::now()->format('l'));
            $todayTimetable = collect();
            
            if ($totalSections > 0) {
                $sectionIds = Section::where('school_id', $schoolId)->pluck('id');
                $todayTimetable = Timetable::whereIn('section_id', $sectionIds)
                    ->where('day_of_week', $dayOfWeek)
                    ->with(['subject:id,name', 'teacher.user:id,name', 'timeSlot:id,start_time,end_time', 'section.schoolClass:id,name'])
                    ->get()
                    ->sortBy(fn($t) => $t->timeSlot?->start_time)
                    ->take(5)
                    ->map(function ($t) {
                        return [
                            'id' => $t->id,
                            'start_time' => $t->timeSlot?->start_time ?? '',
                            'end_time' => $t->timeSlot?->end_time ?? '',
                            'subject_name' => $t->subject?->name ?? 'Unknown',
                            'teacher_name' => $t->teacher ? $t->teacher->user->name : 'Not Assigned',
                            'class_section' => ($t->section?->schoolClass?->name ?? '') . ' - ' . ($t->section?->name ?? ''),
                        ];
                    })->values();
            }

            // Actionable: Sections missing timetables
            $missingTimetableSections = collect();
            if ($sectionsWithoutTimetable > 0) {
                $missingTimetableSections = Section::where('school_id', $schoolId)
                    ->whereNotIn('id', $sectionsWithTimetableIds)
                    ->with('schoolClass:id,name')
                    ->get()
                    ->map(function ($s) {
                        return [
                            'id' => $s->id,
                            'name' => ($s->schoolClass?->name ?? 'Unknown Class') . ' - ' . $s->name,
                        ];
                    });
            }

            // Teacher Workload (Top 5 assigned teachers)
            $teacherWorkload = \App\Models\SectionSubjectStaff::select('staff_id', DB::raw('count(*) as assignment_count'))
                ->whereHas('staff', function($q) use ($schoolId) {
                    $q->where('school_id', $schoolId);
                })
                ->with(['staff.user:id,name'])
                ->groupBy('staff_id')
                ->orderByDesc('assignment_count')
                ->limit(5)
                ->get()
                ->map(function ($tw) {
                    return [
                        'staff_id' => $tw->staff_id,
                        'teacher_name' => $tw->staff ? $tw->staff->user->name : 'Unknown',
                        'subjects_count' => $tw->assignment_count,
                    ];
                });

            return response()->json([
                'summary' => [
                    'current_session' => $currentSession ? $currentSession->name : 'No Active Session',
                    'total_classes' => $totalClasses,
                    'active_subjects' => $activeSubjects,
                    'timetable_completion_percent' => $timetableCompletion,
                    'students_to_promote' => $studentsToPromote,
                ],
                'alerts' => [
                    'missing_timetables_count' => $sectionsWithoutTimetable,
                    'missing_timetables' => $missingTimetableSections,
                ],
                'lists' => [
                    'class_overview' => $classOverview,
                    'today_timetable' => $todayTimetable,
                    'teacher_workload' => $teacherWorkload,
                ]
            ]);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Staff App Academics Dashboard Error: ' . $e->getMessage());
            return response()->json(['message' => 'Unable to load academics dashboard data.'], 500);
        }
    }
}

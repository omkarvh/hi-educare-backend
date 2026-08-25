<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentSession;
use App\Models\Subject;
use App\Models\Timetable;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AcademicDashboardController extends Controller
{
    public function index(): View
    {
        $schoolId = auth()->user()->school_id;
        $schoolId = $schoolId !== null ? (int) $schoolId : null;

        // Current session
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull($schoolId);

        // Stat cards
        $totalClasses = SchoolClass::where('school_id', $schoolId)->count();
        $totalSections = Section::where('school_id', $schoolId)->count();
        $activeSubjects = Subject::where('school_id', $schoolId)->count();

        // Students in current session — only actively enrolled ones (exclude promoted/
        // graduated/left history rows, which would otherwise inflate the count).
        $studentsToPromote = 0;
        if ($currentSession) {
            $studentsToPromote = StudentSession::where('academic_session_id', $currentSession->id)
                ->where('status', StudentSession::STATUS_ACTIVE)
                ->count();
        }

        // Timetable completion: sections that have at least one timetable entry vs total sections
        $timetableCompletion = 0;
        $sectionsWithoutTimetable = 0;
        if ($totalSections > 0) {
            $sectionIds = Section::where('school_id', $schoolId)->pluck('id');
            $sectionsWithTimetable = Timetable::whereIn('section_id', $sectionIds)
                ->when($currentSession, fn ($q) => $q->where('academic_session_id', $currentSession->id))
                ->distinct('section_id')
                ->count('section_id');
            $timetableCompletion = (int) round(($sectionsWithTimetable / $totalSections) * 100);
            $sectionsWithoutTimetable = $totalSections - $sectionsWithTimetable;
        }

        // Class & Section overview (paginated)
        $classes = SchoolClass::where('school_id', $schoolId)
            ->with(['sections', 'coordinator.user'])
            ->withCount(['sections'])
            ->orderedByLevel()
            ->get();

        // Attach student counts per class from student_session
        if ($currentSession) {
            $classIds = $classes->pluck('id')->toArray();
            // Class strength for the session being viewed. In a closed year that means
            // everyone who was on its register — filtering on the enrollment status
            // would report 0 for every class whose students have since been promoted.
            $studentCounts = StudentSession::where('academic_session_id', $currentSession->id)
                ->when(
                    ! \App\Support\AcademicContext::isHistorical(),
                    fn ($q) => $q->where('status', StudentSession::STATUS_ACTIVE)
                )
                ->whereIn('school_class_id', $classIds)
                ->selectRaw('school_class_id, COUNT(*) as student_count')
                ->groupBy('school_class_id')
                ->pluck('student_count', 'school_class_id')
                ->toArray();
        } else {
            $studentCounts = [];
        }

        // Today's timetable (first few entries)
        $dayOfWeek = strtolower(Carbon::now()->format('l')); // e.g. 'monday'
        $todayTimetable = collect();
        $sectionsWithTimetableIds = [];
        if ($totalSections > 0) {
            $sectionIds = Section::where('school_id', $schoolId)->pluck('id');
            $sectionsWithTimetableIds = Timetable::whereIn('section_id', $sectionIds)
                ->when($currentSession, fn ($q) => $q->where('academic_session_id', $currentSession->id))
                ->distinct('section_id')
                ->pluck('section_id')
                ->toArray();

            $todayTimetable = Timetable::whereIn('section_id', $sectionIds)
                ->when($currentSession, fn ($q) => $q->where('academic_session_id', $currentSession->id))
                ->where('day_of_week', $dayOfWeek)
                ->with(['subject', 'teacher.user', 'timeSlot', 'section.schoolClass'])
                ->get()
                ->sortBy(fn($t) => $t->timeSlot?->start_time)
                ->take(5);
        }

        // Actionable: Sections missing timetables
        $missingTimetableSections = collect();
        if ($sectionsWithoutTimetable > 0) {
            $missingTimetableSections = Section::where('school_id', $schoolId)
                ->whereNotIn('id', $sectionsWithTimetableIds)
                ->with('schoolClass')
                ->get();
        }

        // Teacher Workload (Top 5 assigned teachers)
        $teacherWorkload = \App\Models\SectionSubjectStaff::select('staff_id', \DB::raw('count(*) as assignment_count'))
            ->whereHas('staff', function($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            })
            ->with(['staff.user'])
            ->groupBy('staff_id')
            ->orderByDesc('assignment_count')
            ->limit(5)
            ->get();

        // All sessions for sidebar context — each year reports its register (see
        // AcademicSessionController::index), not the shrinking count of who is still
        // active in it.
        $allSessions = AcademicSession::where('school_id', $schoolId)
            ->withCount('registeredStudents as students_count')
            ->orderByDesc('is_current')
            ->orderByDesc('created_at')
            ->get();

        return view('school.academics.dashboard', compact(
            'totalClasses',
            'totalSections',
            'activeSubjects',
            'studentsToPromote',
            'timetableCompletion',
            'sectionsWithoutTimetable',
            'classes',
            'studentCounts',
            'todayTimetable',
            'currentSession',
            'allSessions',
            'missingTimetableSections',
            'teacherWorkload'
        ));
    }

    /**
     * In-app "Module Guide" — explains the full academics workflow for staff.
     */
    public function guide(): View
    {
        return view('school.academics.guide');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBehaviorRecord;
use App\Models\StudentCategory;
use App\Models\StudentHouse;
use App\Models\StudentSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        // --- Primary stat cards -----------------------------------------------
        // Enrollment in the effective session (Recipe C), falling back to
        // all-time active students when the school has no current session.
        $sessionId    = \App\Support\AcademicContext::effectiveId();
        $isHistorical = \App\Support\AcademicContext::isHistorical();

        // The card must agree with the list. Browsing a closed year, that means the
        // REGISTER (everyone who was enrolled, however their year ended); in the
        // current year it stays the roster — who is actually studying right now.
        $totalStudents = $sessionId
            ? StudentSession::where('academic_session_id', $sessionId)
                ->when(! $isHistorical, fn ($q) => $q->where('status', StudentSession::STATUS_ACTIVE))
                ->count()
            : Student::where('status', 'active')->count();

        $newAdmissionsThisMonth = Student::where('status', 'active')
            ->whereNotNull('admission_date')
            ->whereYear('admission_date', $today->year)
            ->whereMonth('admission_date', $today->month)
            ->count();

        // Today's attendance snapshot
        $attendanceToday = StudentAttendance::whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $presentToday = (int) ($attendanceToday['Present'] ?? 0) + (int) ($attendanceToday['Late'] ?? 0);
        $absentToday  = (int) ($attendanceToday['Absent'] ?? 0);
        $markedToday  = (int) $attendanceToday->sum();

        // Behavior incidents this month
        $behaviorThisMonth = StudentBehaviorRecord::whereYear('record_date', $today->year)
            ->whereMonth('record_date', $today->month)
            ->count();

        $positiveBehavior = StudentBehaviorRecord::whereYear('record_date', $today->year)
            ->whereMonth('record_date', $today->month)
            ->where('type', 'positive')
            ->count();

        $negativeBehavior = StudentBehaviorRecord::whereYear('record_date', $today->year)
            ->whereMonth('record_date', $today->month)
            ->where('type', 'negative')
            ->count();

        // --- Students by Class (doughnut chart) --------------------------------
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        $classBreakdown = collect();
        if ($currentSessionId) {
            $classBreakdown = StudentSession::where('academic_session_id', $currentSessionId)
                ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                ->selectRaw('school_classes.name as label, COUNT(*) as total')
                ->groupBy('school_classes.name')
                ->orderByDesc('total')
                ->get();
        }

        // --- Gender distribution (pie chart) -----------------------------------
        // Scoped to the session being viewed, so the pie adds up to the card above it
        // instead of silently counting every student who ever attended the school.
        // Predicate-only scope, not the joined one: a GROUP BY over the joined scope's
        // `select students.*` trips ONLY_FULL_GROUP_BY.
        $genderBreakdown = ($isHistorical ? Student::whereOnRegister() : Student::whereOnRoster())
            ->selectRaw("COALESCE(NULLIF(TRIM(gender), ''), 'Not Specified') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        // --- Recent activity timeline ------------------------------------------
        $recentAdmissions = Student::with('user')
            ->where('status', 'active')
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Student $s) => [
                'label' => 'New admission',
                'name'  => $s->full_name ?: ($s->user?->name ?? 'Unnamed student'),
                'meta'  => $s->admission_no ?: 'Student',
                'icon'  => 'fas fa-user-plus text-success',
                'at'    => $s->created_at,
            ]);

        $recentBehavior = StudentBehaviorRecord::with('student.user')
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (StudentBehaviorRecord $b) => [
                'label' => ucfirst($b->type ?? 'behavior') . ' record',
                'name'  => $b->student?->full_name ?? ($b->student?->user?->name ?? 'Unknown'),
                'meta'  => $b->title ?: 'Behavior',
                'icon'  => match ($b->type) {
                    'positive' => 'fas fa-thumbs-up text-success',
                    'negative' => 'fas fa-exclamation-triangle text-danger',
                    default    => 'fas fa-user-shield text-warning',
                },
                'at'    => $b->created_at,
            ]);

        $recentActivity = $recentAdmissions
            ->concat($recentBehavior)
            ->sortByDesc('at')
            ->take(10)
            ->values();

        // --- Upcoming birthdays (next 30 days) ---------------------------------
        $windowDays = 30;
        $upcomingBirthdays = $this->upcomingBirthdays($today, $windowDays);

        // --- Operations quick stats --------------------------------------------
        $categoriesCount     = StudentCategory::count();
        $housesCount         = StudentHouse::count();
        $disabledStudents    = Student::where('status', 'disabled')->count();
        $classesWithStudents = $currentSessionId
            ? StudentSession::where('academic_session_id', $currentSessionId)
                ->distinct('school_class_id')
                ->count('school_class_id')
            : 0;

        return view('school.student.dashboard', compact(
            'totalStudents',
            'newAdmissionsThisMonth',
            'presentToday',
            'absentToday',
            'markedToday',
            'behaviorThisMonth',
            'positiveBehavior',
            'negativeBehavior',
            'classBreakdown',
            'genderBreakdown',
            'recentActivity',
            'upcomingBirthdays',
            'windowDays',
            'categoriesCount',
            'housesCount',
            'disabledStudents',
            'classesWithStudents'
        ));
    }

    /**
     * In-app "Module Guide" — explains the Student Information workflow.
     */
    public function guide(): View
    {
        return view('school.student.guide');
    }

    /**
     * Compute upcoming student birthdays within the next $days,
     * comparing only month/day so the year is irrelevant.
     *
     * @return \Illuminate\Support\Collection
     */
    private function upcomingBirthdays(Carbon $today, int $days): \Illuminate\Support\Collection
    {
        $end = $today->copy()->addDays($days);

        $students = Student::where('status', 'active')
            ->whereNotNull('date_of_birth')
            ->with('currentSession.schoolClass')
            ->get(['id', 'user_id', 'first_name', 'middle_name', 'last_name', 'date_of_birth']);

        $nextOccurrence = function (?Carbon $date) use ($today): ?Carbon {
            if (!$date) {
                return null;
            }
            $next = Carbon::create($today->year, $date->month, $date->day);
            if ($next->lt($today)) {
                $next->addYear();
            }
            return $next;
        };

        $birthdays = collect();

        foreach ($students as $s) {
            $next = $nextOccurrence($s->date_of_birth);
            if ($next && $next->between($today, $end)) {
                $birthdays->push([
                    'name' => $s->full_name ?: 'Student',
                    'meta' => $s->currentSession?->schoolClass?->name ?? 'Not assigned',
                    'date' => $next,
                ]);
            }
        }

        return $birthdays->sortBy('date')->take(8)->values();
    }
}

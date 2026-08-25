<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBehaviorRecord;
use App\Models\StudentSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StudentDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        
        if (!$schoolId) {
            return response()->json(['message' => 'School ID is required.'], 400);
        }

        $today = Carbon::today();

        // --- Primary stat cards ---
        $totalStudents = Student::where('school_id', $schoolId)->where('status', 'active')->count();

        $newAdmissionsThisMonth = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNotNull('admission_date')
            ->whereYear('admission_date', $today->year)
            ->whereMonth('admission_date', $today->month)
            ->count();

        // Today's attendance snapshot
        $attendanceToday = StudentAttendance::where('school_id', $schoolId)
            ->whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $presentToday = (int) ($attendanceToday['Present'] ?? 0) + (int) ($attendanceToday['Late'] ?? 0);
        $absentToday  = (int) ($attendanceToday['Absent'] ?? 0);

        // Behavior incidents this month
        $behaviorThisMonth = StudentBehaviorRecord::where('school_id', $schoolId)
            ->whereYear('record_date', $today->year)
            ->whereMonth('record_date', $today->month)
            ->count();

        // Students missing a profile photo — scoped to what THIS user can act on
        // (whole school for admins, own allotted sections for teachers), so the
        // number on the card matches the list they can actually fix.
        $canAllPhoto = $user->can('student.photo.update');
        $canOwnPhoto = $user->can('student.photo.update.own');
        $studentsWithoutPhoto = 0;
        if ($canAllPhoto || $canOwnPhoto) {
            $missingQuery = Student::where('school_id', $schoolId)
                ->where('status', 'active')
                ->where(fn ($w) => $w->whereNull('photo')->orWhere('photo', ''));
            if (! $canAllPhoto) {
                $sectionIds = $user->staff?->getAllottedSectionIds() ?? collect();
                $missingQuery->whereHas('currentSession', fn ($s) => $s->whereIn('section_id', $sectionIds));
            }
            $studentsWithoutPhoto = $missingQuery->count();
        }

        // --- Students by Class (doughnut chart) ---
        $currentSessionId = \App\Support\AcademicContext::getSessionId()
            ?? optional(\App\Models\AcademicSession::where('is_current', true)->first())->id;

        $classBreakdown = [];
        if ($currentSessionId) {
            $classBreakdownData = StudentSession::where('academic_session_id', $currentSessionId)
                ->whereHas('student', function($q) use ($schoolId) {
                    $q->where('school_id', $schoolId)->where('status', 'active');
                })
                ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                ->selectRaw('school_classes.name as label, COUNT(*) as total')
                ->groupBy('school_classes.name')
                ->orderByDesc('total')
                ->get();
                
            foreach ($classBreakdownData as $data) {
                $classBreakdown[] = [
                    'label' => $data->label,
                    'total' => $data->total
                ];
            }
        }

        // --- Gender distribution (pie chart) ---
        $genderBreakdownData = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->selectRaw("COALESCE(NULLIF(TRIM(gender), ''), 'Not Specified') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();
            
        $genderBreakdown = [];
        foreach ($genderBreakdownData as $data) {
            $genderBreakdown[] = [
                'label' => $data->label,
                'total' => $data->total
            ];
        }

        // --- Recent activity timeline ---
        $recentAdmissions = Student::with('user')
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Student $s) => [
                'type' => 'admission',
                'label' => 'New admission',
                'name'  => $s->full_name ?: ($s->user?->name ?? 'Unnamed student'),
                'meta'  => $s->admission_no ?: 'Student',
                'at'    => $s->created_at->toIso8601String(),
                'time_ago' => $s->created_at->diffForHumans(),
            ]);

        $recentBehavior = StudentBehaviorRecord::with('student.user')
            ->where('school_id', $schoolId)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (StudentBehaviorRecord $b) => [
                'type' => 'behavior',
                'label' => ucfirst($b->type ?? 'behavior') . ' record',
                'name'  => $b->student?->full_name ?? ($b->student?->user?->name ?? 'Unknown'),
                'meta'  => $b->title ?: 'Behavior',
                'behavior_type' => $b->type, // positive, negative
                'at'    => $b->created_at->toIso8601String(),
                'time_ago' => $b->created_at->diffForHumans(),
            ]);

        $recentActivity = $recentAdmissions
            ->concat($recentBehavior)
            ->sortByDesc('at')
            ->take(10)
            ->values()
            ->toArray();

        // --- Upcoming birthdays ---
        $upcomingBirthdays = $this->upcomingBirthdays($today, 30, $schoolId)->toArray();

        return response()->json([
            'data' => [
                'total_students' => $totalStudents,
                'new_admissions_this_month' => $newAdmissionsThisMonth,
                'present_today' => $presentToday,
                'absent_today' => $absentToday,
                'behavior_this_month' => $behaviorThisMonth,
                'students_without_photo' => $studentsWithoutPhoto,
                'class_breakdown' => $classBreakdown,
                'gender_breakdown' => $genderBreakdown,
                'recent_activity' => $recentActivity,
                'upcoming_birthdays' => $upcomingBirthdays,
            ]
        ]);
    }

    private function upcomingBirthdays(Carbon $today, int $days, $schoolId): \Illuminate\Support\Collection
    {
        $end = $today->copy()->addDays($days);

        $students = Student::where('school_id', $schoolId)
            ->where('status', 'active')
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
                    'date' => $next->format('Y-m-d'),
                    'formatted_date' => $next->format('d M'),
                ]);
            }
        }

        return $birthdays->sortBy('date')->take(8)->values();
    }
}

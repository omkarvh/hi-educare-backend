<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Event;
use App\Models\FeeDeposit;
use App\Models\Homework;
use App\Models\LeaveRequest;
use App\Models\Notice;
use App\Models\StudentAttendance;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $school = $user->school;

            if (!$school) {
                return response()->json(['message' => 'No school associated with your account.'], 403);
            }

            $staff = $user->staff;
            $data = [];

            // --- DATA FOR SCHOOL ADMINS ---
            if ($user->hasRole('school_admin')) {
                $currentMonthStart = Carbon::now()->startOfMonth();
                $currentSession = AcademicSession::where('school_id', $school->id)->where('is_current', true)->first();
                $totalStudentsInSession = $currentSession ? $currentSession->students()->count() : 0;
                $totalStudentsToday = StudentAttendance::where('school_id', $school->id)->whereDate('attendance_date', Carbon::today())->distinct('student_id')->count();
                $presentStudentsToday = StudentAttendance::where('school_id', $school->id)->whereDate('attendance_date', Carbon::today())->where('status', 'Present')->count();

                // ✅ ADDED: Fetch events and notices for the admin
                $upcomingEvents = Event::where('school_id', $user->school_id)
                    ->where('start_date', '>=', Carbon::today())
                    ->where('start_date', '<=', Carbon::today()->addDays(7))
                    ->orderBy('start_date')
                    ->get(['title', 'start_date', 'type'])
                    ->map(fn($event) => [
                        'title' => $event->title,
                        'date'  => Carbon::parse($event->start_date)->format('d M, Y'),
                        'type'  => $event->type,
                    ]);

                $recentNotices = Notice::where('school_id', $user->school_id)
                    ->where('published_at', '>=', Carbon::today()->subDays(7))
                    ->where('published_at', '<=', Carbon::today())
                    ->orderBy('published_at', 'desc')
                    ->limit(3)
                    ->get(['title', 'published_at'])
                    ->map(fn($notice) => [
                        'title' => $notice->title,
                        'date'  => Carbon::parse($notice->published_at)->format('d M, Y'),
                        'type'  => 'notice',
                    ]);

                // ✅ 4. Weekly Trend Analytics for Admin
                $weeklyFees = [];
                $weeklyAttendance = [];
                for ($i = 6; $i >= 0; $i--) {
                    $date = Carbon::today()->subDays($i);
                    $dayLabel = $date->format('D');

                    // Fee trend
                    $dailyFee = (float) FeeDeposit::where('school_id', $school->id)
                        ->whereDate('payment_date', $date)
                        ->sum('amount');
                    $weeklyFees[] = ['day' => $dayLabel, 'amount' => $dailyFee];

                    // Attendance trend
                    $totalS = StudentAttendance::where('school_id', $school->id)
                        ->whereDate('attendance_date', $date)
                        ->distinct('student_id')
                        ->count();
                    $presentS = StudentAttendance::where('school_id', $school->id)
                        ->whereDate('attendance_date', $date)
                        ->where('status', 'Present')
                        ->count();
                    $percent = $totalS > 0 ? round(($presentS / $totalS) * 100) : 0;
                    $weeklyAttendance[] = ['day' => $dayLabel, 'percentage' => $percent];
                }

                $data = [
                    'role' => 'school_admin',
                    'student_limit' => optional($school->plan)->max_students ?? 0,
                    'current_students' => $totalStudentsInSession,
                    'student_attendance_percentage' => $totalStudentsToday > 0 ? round(($presentStudentsToday / $totalStudentsToday) * 100) : 0,
                    'monthly_fee_collected' => (float) FeeDeposit::where('school_id', $school->id)->where('payment_date', '>=', $currentMonthStart)->sum('amount'),
                    'total_fees_due' => (float) $school->students()->withSum('studentFees', 'due_amount')->get()->sum('student_fees_sum_due_amount'),
                    'income_this_month' => (float) $school->incomes()->where('date', '>=', $currentMonthStart)->sum('amount'),
                    'total_staff' => $school->staff()->count(),
                    'staff_on_leave_today' => LeaveRequest::where('school_id', $school->id)->where('status', 'approved')->whereDate('start_date', '<=', Carbon::today())->whereDate('end_date', '>=', Carbon::today())->count(),
                    'currency_symbol' => $school->currency_symbol,
                    'upcoming_events' => $upcomingEvents->concat($recentNotices)->sortBy('date')->values()->take(4),
                    // ✅ NEW ANALYTICS FIELDS
                    'weekly_fee_collection' => $weeklyFees,
                    'weekly_attendance' => $weeklyAttendance,
                ];
            }
            // --- DATA FOR TEACHERS ---
            else if ($user->hasRole('teacher') && $staff) {
                // Teacher logic — now substitution-aware: drop periods handed to a cover
                // teacher today, and add periods this teacher is covering today.
                $today = Carbon::now()->format('l');
                $todayDate = Carbon::today()->toDateString();

                $subsToday = \App\Models\TimetableSubstitution::whereDate('date', $todayDate)
                    ->with(['timetable.timeSlot', 'timetable.subject', 'timetable.section.schoolClass'])
                    ->get();
                $coveredOutTimetableIds = $subsToday->where('original_staff_id', $staff->id)->pluck('timetable_id')->all();

                $mapPeriod = function ($entry, bool $isSubstitute) {
                    return [
                        'start_time'    => Carbon::parse($entry->timeSlot->start_time)->format('h:i A'),
                        'end_time'      => Carbon::parse($entry->timeSlot->end_time)->format('h:i A'),
                        'subject'       => $entry->subject->name,
                        'class_name'    => $entry->section->schoolClass->name,
                        'section_name'  => $entry->section->name,
                        'is_substitute' => $isSubstitute,
                        '_sort'         => $entry->timeSlot->start_time,
                    ];
                };

                $ownPeriods = Timetable::where('staff_id', $staff->id)->where('day_of_week', $today)
                    ->with(['timeSlot', 'subject', 'section.schoolClass'])->get()
                    ->filter(fn($e) => $e->timeSlot && $e->subject && $e->section && $e->section->schoolClass)
                    ->reject(fn($e) => in_array($e->id, $coveredOutTimetableIds))
                    ->map(fn($e) => $mapPeriod($e, false));

                $coverPeriods = $subsToday->where('substitute_staff_id', $staff->id)
                    ->map(fn($s) => $s->timetable)
                    ->filter(fn($e) => $e && $e->timeSlot && $e->subject && $e->section && $e->section->schoolClass)
                    ->map(fn($e) => $mapPeriod($e, true));

                $todaysSchedule = $ownPeriods->concat($coverPeriods)
                    ->sortBy('_sort')
                    ->map(fn($p) => collect($p)->except('_sort')->all())
                    ->values();
                $upcomingEvents = Event::where('school_id', $user->school_id)->where('start_date', '>=', Carbon::today())->where('start_date', '<=', Carbon::today()->addDays(7))->orderBy('start_date')->get(['title', 'start_date', 'type'])->map(fn($event) => ['title' => $event->title, 'date'  => Carbon::parse($event->start_date)->format('d M, Y'), 'type'  => $event->type,]);
                $recentNotices = Notice::where('school_id', $user->school_id)->where('published_at', '>=', Carbon::today()->subDays(7))->where('published_at', '<=', Carbon::today())->orderBy('published_at', 'desc')->limit(3)->get(['title', 'published_at'])->map(fn($notice) => ['title' => $notice->title, 'date'  => Carbon::parse($notice->published_at)->format('d M, Y'), 'type'  => 'notice',]);
                // Use getAllottedSectionIds() which merges:
                // 1. Sections from timetable (where teacher is assigned subjects)
                // 2. ALL sections from classes where this staff is the coordinator/class head
                $allSectionIds = $staff->getAllottedSectionIds();
                $totalAssignedStudents = $allSectionIds->isNotEmpty()
                    ? \App\Models\Section::whereIn('id', $allSectionIds)
                        ->withCount('students')->get()->sum('students_count')
                    : 0;

                $data = ['role' => 'teacher', 'total_assigned_students' => $totalAssignedStudents, 'classes_today' => $todaysSchedule->count(), 'pending_homework_evaluations' => Homework::where('staff_id', $staff->id)->whereHas('submissions', fn($q) => $q->whereNull('marks'))->count(), 'my_approved_leave' => LeaveRequest::where('staff_id', $staff->id)->where('status', 'approved')->count(), 'todays_schedule' => $todaysSchedule, 'upcoming_events' => $upcomingEvents->concat($recentNotices)->sortBy('date')->values()->take(4),];
            }

            // Every staff member gets a role and an action centre, including the
            // non-academic roles (accountant, librarian, receptionist) that fell
            // through both branches above and used to receive an empty payload.
            $data['role'] ??= $user->getRoleNames()->first() ?? 'staff';
            $data['action_center'] = $this->actionCenter($user, $staff, $school);

            return response()->json(['data' => $data]);
        } catch (\Exception $e) {
            \Log::error('Staff Dashboard API error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to load dashboard data.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Things this user owes the school today, as a flat permission-gated list.
     *
     * The app renders whatever it receives, so all the permission logic lives
     * here rather than being duplicated in the client's quick-link builder.
     * Entries with a zero count are dropped — an empty array means "nothing
     * pending", which the app shows as a single collapsed line.
     *
     * @return array<int, array{key: string, count: int, label: string}>
     */
    private function actionCenter($user, $staff, $school): array
    {
        $tz = $school->timezone ?? config('app.timezone');
        $today = Carbon::now($tz)->toDateString();
        $items = [];

        // Sections whose daily attendance is this staff member's job. Only
        // coordinator sections count: a subject teacher timetabled into eight
        // sections does not mark daily attendance for all eight, and badging
        // them for it would make the whole section noise.
        // NOTE: these are the Spatie permission names as they exist in the DB.
        // The staff app's AppPermission enum uses different strings for some of
        // these (`attendance.take`, `homework.manage`) which have no matching
        // permission row — the app only works because it falls back to
        // role-default permission sets. Do not copy the app's strings here.
        if ($staff && $user->can('student.attendance.manage')) {
            $coordinatedClassIds = \App\Models\SchoolClass::where('coordinator_id', $staff->id)->pluck('id');

            // The closure keeps the orWhereIn grouped — an ungrouped orWhere
            // here would escape the BelongsToSchool scope and leak sections
            // from other schools into the count.
            $mySectionIds = \App\Models\Section::where(function ($q) use ($staff, $coordinatedClassIds) {
                $q->where('coordinator_id', $staff->id)
                    ->orWhereIn('school_class_id', $coordinatedClassIds);
            })->pluck('id');

            if ($mySectionIds->isNotEmpty()) {
                $markedSectionIds = StudentAttendance::whereIn('section_id', $mySectionIds)
                    ->whereDate('attendance_date', $today)
                    ->distinct()
                    ->pluck('section_id');

                $unmarked = $mySectionIds->diff($markedSectionIds)->count();
                if ($unmarked > 0) {
                    $items[] = [
                        'key'   => 'attendance',
                        'count' => $unmarked,
                        'label' => $unmarked === 1 ? 'Class not marked' : 'Classes not marked',
                    ];
                }
            }
        }

        if ($staff && $user->can('study.homework.manage')) {
            $pending = Homework::where('staff_id', $staff->id)
                ->whereHas('submissions', fn($q) => $q->whereNull('marks'))
                ->count();

            if ($pending > 0) {
                $items[] = [
                    'key'   => 'homework',
                    'count' => $pending,
                    'label' => $pending === 1 ? 'Submission to grade' : 'Submissions to grade',
                ];
            }
        }

        // Written answers on online exams waiting for a human. Worth a badge
        // because inaction here leaves a student's result reading "pending
        // review" indefinitely — nothing else in that module blocks on a person.
        if ($school->isModuleEnabled('online_exam') && $user->can('exam.online_exam.manage')) {
            // Same class scope the module's own screens use: a teacher's badge
            // must not count answers on papers they cannot open.
            $classIds = $user->user_type === 'school_admin' || $user->can('exam.online_exam.settings')
                ? null
                : ($staff?->getAllottedClassIds()->map(fn ($id) => (int) $id)->all() ?? []);

            $pendingMarking = app(\App\Services\OnlineExam\OnlineExamDashboardService::class)
                ->pendingReview($classIds)['answers'] ?? 0;

            if ($pendingMarking > 0) {
                $items[] = [
                    'key'   => 'online_exam_marking',
                    'count' => $pendingMarking,
                    'label' => $pendingMarking === 1 ? 'Answer to mark' : 'Answers to mark',
                ];
            }
        }

        if ($user->can('hr.leave.approve')) {
            $pending = LeaveRequest::where('school_id', $school->id)
                ->where('status', 'pending')
                ->count();

            if ($pending > 0) {
                $items[] = [
                    'key'   => 'approvals',
                    'count' => $pending,
                    'label' => $pending === 1 ? 'Leave request' : 'Leave requests',
                ];
            }
        }

        // Self-punch has no permission of its own — the API route is open to any
        // authenticated staff member — so having a staff profile is the gate.
        // Punch state is resolved in the school's timezone, not the server's:
        // near midnight those disagree and the badge would be a day out.
        if ($staff) {
            $punchedIn = \App\Models\StaffAttendance::where('school_id', $school->id)
                ->where('staff_id', $staff->id)
                ->whereDate('attendance_date', $today)
                ->whereNotNull('punch_in_time')
                ->exists();

            if (!$punchedIn) {
                $items[] = [
                    'key'   => 'self_punch',
                    'count' => 1,
                    'label' => 'Not punched in',
                ];
            }
        }

        return $items;
    }
}

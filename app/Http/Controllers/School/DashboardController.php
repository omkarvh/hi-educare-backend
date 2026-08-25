<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\FeeDeposit;
use App\Models\Homework;
use App\Models\Income;
use App\Models\LeaveRequest;
use App\Models\Notice;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\PayrollItem;
use App\Models\ExamSchedule;
use App\Models\StudentSession;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /**
     * Display the appropriate dashboard based on the user's role.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        try {
            $user = Auth::user();
            $school = $user->school;

            if (!$school) {
                Log::error('Dashboard: User has no associated school.', ['user_id' => $user->id]);
                return redirect()->route('login')->with('error', 'No school associated with your account. Please contact support.');
            }

            // Force the wizard only until the admin has either finished it or explicitly
            // dismissed it. Dismissing used to write onboarding_completed_at (i.e. it lied about
            // the school being set up); it now writes onboarding_dismissed_at, which silences
            // this redirect while leaving the school honestly marked as incomplete so the
            // setup checklist can keep offering to help.
            if ($user->hasRole('school_admin')
                && !$school->onboarding_completed_at
                && !$school->onboarding_dismissed_at) {
                return redirect()->route('school.onboarding.index');
            }

            // School setting, unless a session-only theme preview is active
            // (the floating "Try Designs" switcher — nothing is persisted).
            $dashboardStyle = \App\Support\DashboardThemes::activeStyle($school);

            // Dispatch to the dedicated controller for the extended "Executive Pro X" theme.
            if ($dashboardStyle === 'executive_pro_x') {
                return app(\App\Http\Controllers\School\Dashboard\ExecutiveDashboardController::class)->index();
            }

            // Dedicated controller for the "Command Center (Warm ERP)" theme — layers
            // richer operational widgets on top of the shared payload.
            if ($dashboardStyle === 'command_warm') {
                return app(\App\Http\Controllers\School\Dashboard\CommandWarmDashboardController::class)->index();
            }

            $viewData = $this->assembleDashboardData($user, $school);

            $viewName = "school.dashboard.{$dashboardStyle}";

            if (!view()->exists($viewName)) {
                $viewName = 'school.dashboard.classic';
            }

            return view($viewName, $viewData);
        } catch (\Exception $e) {
            Log::error('Dashboard failed to load.', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Break infinite redirect loop by logging out and forcing back to login screen explicitly
            Auth::logout();
            return redirect()->route('login')->with('error', 'Dashboard could not be loaded. Our team has been notified. Please try again.');
        }
    }

    /**
     * Session-only dashboard theme preview ("Try Designs" switcher).
     *
     * Lets the user (and especially demo visitors) explore every dashboard
     * design instantly without touching the school's saved dashboard_style.
     * The override lives in the session and dies with it. Pass 'reset' to
     * return to the saved default.
     */
    public function previewTheme(string $theme)
    {
        if ($theme === 'reset') {
            session()->forget(\App\Support\DashboardThemes::PREVIEW_SESSION_KEY);

            return redirect()->route('school.dashboard');
        }

        if (!array_key_exists($theme, \App\Support\DashboardThemes::allowed())) {
            abort(404);
        }

        session([\App\Support\DashboardThemes::PREVIEW_SESSION_KEY => $theme]);

        return redirect()->route('school.dashboard');
    }

    /**
     * Persist the currently previewed theme as the school's saved default.
     * Guarded by permission:settings.school.manage on the route.
     */
    public function applyPreviewTheme()
    {
        $theme = session(\App\Support\DashboardThemes::PREVIEW_SESSION_KEY);

        if (!$theme || !array_key_exists($theme, \App\Support\DashboardThemes::allowed())) {
            return redirect()->route('school.dashboard');
        }

        Auth::user()->school->update(['dashboard_style' => $theme]);
        session()->forget(\App\Support\DashboardThemes::PREVIEW_SESSION_KEY);

        return redirect()->route('school.dashboard')->with('success', 'Dashboard design saved as your school default.');
    }

    /**
     * Assemble the full view-data payload for a role-based dashboard render.
     *
     * Extracted from index() so the dedicated ExecutiveDashboardController can
     * reuse the exact same role prep, staff profile, shared widgets and
     * permission-filtered quick actions without duplicating logic.
     *
     * @param \App\Models\User $user
     * @param \App\Models\School $school
     * @return array
     */
    protected function assembleDashboardData($user, $school): array
    {
        $viewData = ['school' => $school];

        if ($user->hasRole('school_admin')) {
            $this->prepareAdminDashboardData($school, $viewData);
        } elseif ($user->hasRole('teacher')) {
            $this->prepareTeacherDashboardData($user, $viewData);
        } elseif ($user->hasRole('accountant')) {
            $this->prepareAccountantDashboardData($school, $viewData);
        }

        // Load staff profile data for ANY staff role (teacher, accountant, etc.)
        if ($user->hasAnyRole('teacher', 'accountant', 'librarian', 'receptionist')) {
            $staff = $user->staff;
            if ($staff) {
                $viewData['staff'] = $staff;
                $viewData['latestPayslip'] = PayrollItem::where('staff_id', $staff->id)
                    ->where('status', 'paid')
                    ->latest('id')->first();
            }
        }

        // Shared base data (notices, footer, calendar, chart) for all roles
        $viewData = array_merge($viewData, $this->buildBaseViewData($user, $school));

        // Build the quick actions menu based on the user's permissions
        $this->buildQuickActions($user, $viewData);

        return $viewData;
    }

    /**
     * Build the shared base widgets used across every dashboard theme:
     * latest notices, footer settings, upcoming calendar events and the
     * 7-day income vs expense chart series.
     *
     * @param \App\Models\User $user
     * @param \App\Models\School $school
     * @return array
     */
    protected function buildBaseViewData($user, $school): array
    {
        $data = [];

        $scope = \App\Support\DashboardScope::resolve();
        // Roles that skip prepareAdminDashboardData still need the scope banner data.
        $data['sessionScope'] = [
            'active' => $scope->isScoped(),
            'label'  => $scope->label(),
            'day'    => $scope->dayLabel(),
            'period' => $scope->periodLabel(),
        ];

        // Shared data for all roles. Notices carry a date but no session FK
        // (Recipe B) — while pinned, show that year's notices.
        $data['notices'] = Notice::where('published_at', '<=', $scope->anchor())
            ->when(
                $scope->isScoped(),
                fn ($q) => $q->whereBetween('published_at', [$scope->start, $scope->end])
            )
            ->latest()->take(5)->get();

        // Fetch Dynamic Footer Settings
        $data['footerSettings'] = \App\Models\Setting::whereIn('key', ['front_footer_copyright', 'front_footer_company_name'])
            ->pluck('value', 'key')->toArray();

        // Calendar Events for MacOS/Analytics dashboards
        $data['calendarEvents'] = Event::whereDate('start_date', '>=', $scope->anchor())
            ->when(
                $scope->isScoped(),
                fn ($q) => $q->whereBetween('start_date', [$scope->start, $scope->end])
            )
            ->orderBy('start_date')
            ->take(6)
            ->get();

        // Chart Data (Income vs Expense - Last 7 Days) — Optimized: 2 queries instead of 14
        $chartDates = $scope->chartDays(7);
        $chartStartDate = reset($chartDates);
        $chartEndDate = end($chartDates);
        $incomeByDate = Income::whereBetween('date', [$chartStartDate, $chartEndDate])
            ->groupBy(DB::raw('DATE(date)'))
            ->selectRaw('DATE(date) as d, SUM(amount) as total')
            ->pluck('total', 'd');
        $expenseByDate = \App\Models\Expense::whereBetween('date', [$chartStartDate, $chartEndDate])
            ->groupBy(DB::raw('DATE(date)'))
            ->selectRaw('DATE(date) as d, SUM(amount) as total')
            ->pluck('total', 'd');

        $chartLabels = [];
        $chartIncome = [];
        $chartExpense = [];
        foreach ($chartDates as $day) {
            $chartLabels[] = Carbon::parse($day)->format('D');
            $chartIncome[] = (float) ($incomeByDate->get($day, 0));
            $chartExpense[] = (float) ($expenseByDate->get($day, 0));
        }
        $data['chartData'] = [
            'labels' => $chartLabels,
            'income' => $chartIncome,
            'expense' => $chartExpense
        ];

        return $data;
    }

    /**
     * Prepare data specifically for the school_admin dashboard.
     *
     * @param \App\Models\School $school
     * @param array &$viewData
     */
    protected function prepareAdminDashboardData($school, &$viewData)
    {
        $school->load('plan');
        $plan = $school->plan;

        // What "today" and "this month" mean on this dashboard: unchanged while
        // the panel shows the running session, the pinned year's window once a
        // past/upcoming session is selected in the topbar switcher.
        $scope = \App\Support\DashboardScope::resolve();
        $viewData['sessionScope'] = [
            'active' => $scope->isScoped(),
            'label'  => $scope->label(),
            'day'    => $scope->dayLabel(),
            'period' => $scope->periodLabel(),
        ];

        // --- Student & Storage Stats ---
        // All-time active students: the billing/plan-limit number (kept raw on purpose).
        $totalStudents = $school->students()->where('status', 'active')->count();
        // Students actually enrolled in the effective session (Recipe C) — what
        // the "Students" KPI card shows.
        $sessionId = AcademicContext::effectiveId();
        $enrolledStudents = $sessionId
            ? StudentSession::where('academic_session_id', $sessionId)
                // In a closed year the KPI is that year's register; filtering on the
                // enrollment status would report a promoted class as zero strength.
                ->when(
                    ! AcademicContext::isHistorical(),
                    fn ($q) => $q->where('status', StudentSession::STATUS_ACTIVE)
                )
                ->count()
            : $totalStudents;
        $studentLimit = $plan?->max_students ?? 0;

        // Storage: cached for 24 hours (86400s) to strictly avoid massive synchronous disk I/O freezes on page load
        $cacheKey = "school_{$school->id}_storage_used_mb";
        $storageUsedMB = Cache::remember($cacheKey, 86400, function () {
            $storageUsedBytes = 0;
            $directories = ['student_photos', 'student_documents', 'staff_photos', 'staff_documents', 'logos', 'homework_attachments'];
            foreach ($directories as $dir) {
                $path = storage_path("app/public/{$dir}");
                if (File::exists($path)) {
                    foreach (File::allFiles($path) as $file) {
                        $storageUsedBytes += $file->getSize();
                    }
                }
            }
            return round($storageUsedBytes / 1024 / 1024, 2);
        });
        $storageLimitMB = $plan?->storage_limit_mb ?? 1024;

        // --- Attendance Stats ---
        // Live: how many are present today. Pinned to another year: today is
        // outside that year, so the card reports the session's own attendance
        // (average present per marked day, and the rate across all marks).
        $anchor = $scope->anchor();
        if ($scope->isScoped()) {
            $agg = StudentAttendance::whereBetween('attendance_date', [$scope->start, $scope->end])
                ->selectRaw('COUNT(*) as marks')
                ->selectRaw("SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present")
                ->selectRaw('COUNT(DISTINCT attendance_date) as days')
                ->first();

            $markedDays = max(1, (int) ($agg->days ?? 0));
            $totalPresent = (int) round(((int) ($agg->present ?? 0)) / $markedDays);
            $attendancePercentage = ((int) ($agg->marks ?? 0)) > 0
                ? (int) round(((int) $agg->present) / ((int) $agg->marks) * 100)
                : 0;
        } else {
            $totalPresent = StudentAttendance::where('attendance_date', $anchor)->where('status', 'Present')->count();
            $attendancePercentage = $enrolledStudents > 0 ? (int) round(($totalPresent / $enrolledStudents) * 100) : 0;
        }

        $staffOnLeaveToday = StaffAttendance::where('attendance_date', $anchor)->where('status', '!=', 'Present')->count();

        // --- Financial Stats ---
        // "This month" while live; the whole session window once pinned.
        $totalCollectedThisMonth = $scope->period(FeeDeposit::query(), 'payment_date')->sum('amount');
        $totalAssignedThisMonth = $scope->period(StudentFeeItem::query(), 'due_date')->sum('amount');
        // Dues carry no session key or date (see docs: Recipe C²) — the number
        // is cumulative by design and is labelled as such.
        $totalFeesDue = StudentFee::sum('due_amount'); // computed once, reused below

        // --- Consolidate all stats for the view ---
        $viewData['stats'] = [
            'studentLimitPercentage' => $studentLimit > 0 ? round(($totalStudents / $studentLimit) * 100) : 0,
            'studentCountText' => "{$totalStudents} / {$studentLimit} Used",
            'student_count' => $enrolledStudents,
            'student_count_alltime' => $totalStudents,
            'storageUsagePercentage' => $storageLimitMB > 0 ? round(($storageUsedMB / $storageLimitMB) * 100) : 0,
            'storageUsageText' => "{$storageUsedMB} MB / {$storageLimitMB} MB",
            'studentAttendancePercentage' => $attendancePercentage,
            'monthlyFeeProgress' => $totalAssignedThisMonth > 0 ? round(($totalCollectedThisMonth / $totalAssignedThisMonth) * 100) : 0,
            'monthlyFeeText' => config('school.currency_symbol') . number_format($totalCollectedThisMonth) . " Collected",
            'totalFeesDue' => config('school.currency_symbol') . number_format($totalFeesDue),
            'totalIncomeThisMonth' => config('school.currency_symbol') . number_format(
                $scope->period(Income::query(), 'date')->sum('amount')
            ),
            // Captions the themes can use so a card never says "Today" while
            // showing a pinned year's figure.
            'presentLabel'   => $scope->isScoped() ? 'Avg. Present / Day' : 'Present Today',
            'collectedLabel' => $scope->isScoped() ? "Collected {$scope->periodLabel()}" : 'Collected This Month',
            'incomeLabel'    => $scope->isScoped() ? "Income {$scope->periodLabel()}" : 'Income This Month',
            'duesLabel'      => 'Outstanding Fees (All Years)',
            'totalStaff' => $school->staff()->count(),
            'staffOnLeaveToday' => $staffOnLeaveToday,
            // Raw numeric values (used by count-up animations, e.g. the
            // command_warm theme KPI cards). Already computed above — no extra queries.
            'collected_this_month' => (int) $totalCollectedThisMonth,
            'total_fees_due_raw'   => (int) $totalFeesDue,
            'present_today'        => (int) $totalPresent,
            'enrolled_count'       => (int) $enrolledStudents,
        ];

        // Events on the anchor day; a pinned year shows that year's events
        // instead of an empty "today" list.
        $viewData['todayEvents'] = $scope->isScoped()
            ? Event::whereBetween('start_date', [$scope->start, $scope->end])->orderBy('start_date')->take(5)->get()
            : Event::whereDate('start_date', today())->get();

        // --- Setup Status Checklist ---
        $setupStatus = [
            'Academic Session' => $school->academicSessions()->where('is_current', true)->exists(),
            'Classes & Sections' => $school->schoolClasses()->whereHas('sections')->exists(),
            'Subjects' => $school->subjects()->exists(),
            'Fees Assigned' => $school->studentFees()->exists(),
        ];
        $viewData['setupStatus'] = $setupStatus;
        $viewData['isSetupComplete'] = !in_array(false, $setupStatus, true);

        // --- Chart & Widget Data (Fee Collection - Last 16 Days) ---
        // The series ends on the anchor day, so a pinned year charts its own
        // closing fortnight instead of a flat line of zeros.
        $feeChartDates = $scope->chartDays(16);
        $feeCollectionData = FeeDeposit::select(DB::raw('DATE(payment_date) as date'), DB::raw('SUM(amount) as total'))
            ->whereBetween('payment_date', [reset($feeChartDates), end($feeChartDates)])
            ->groupBy('date')->orderBy('date', 'asc')->get()->pluck('total', 'date');
        $dates = [];
        $amounts = [];
        foreach ($feeChartDates as $date) {
            $dates[] = Carbon::parse($date)->format('M d');
            $amounts[] = (float) $feeCollectionData->get($date, 0);
        }
        $viewData['feeChartLabels'] = $dates;
        $viewData['feeChartData'] = $amounts;

        // --- Attendance Chart Data (Last 7 Days) ---
        $attChartDates = $scope->chartDays(7);
        $attendanceData = StudentAttendance::select(DB::raw('DATE(attendance_date) as date'), DB::raw('count(*) as present_count'))
            ->whereBetween('attendance_date', [reset($attChartDates), end($attChartDates)])
            ->where('status', 'Present')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('present_count', 'date');

        $attLabels = [];
        $attData = [];
        $baseTotalStudents = max($enrolledStudents, 1);
        foreach ($attChartDates as $date) {
            $attLabels[] = Carbon::parse($date)->format('M d');
            $presentCount = (int) $attendanceData->get($date, 0);
            $percentage = round(($presentCount / $baseTotalStudents) * 100);
            $attData[] = min($percentage, 100);
        }
        $viewData['attendanceChartLabels'] = $attLabels;
        $viewData['attendanceChartData'] = $attData;

        // --- Fee Donut Data ---
        // Collections belong to a date, so they follow the pinned window;
        // the pending slice cannot (no session key on dues) and stays cumulative.
        $totalCollectedOverall = $scope->window(FeeDeposit::query(), 'payment_date')->sum('amount');
        $viewData['feeDonutData'] = [
            'paid' => $totalCollectedOverall,
            'pending' => $totalFeesDue,
            'overdue' => 0 // Simplification for now
        ];

        // --- Widgets ---
        $viewData['staffOnLeaveTodayList'] = StaffAttendance::with('staff.user')->where('attendance_date', $anchor)->where('status', '!=', 'Present')->get();

        // Birthday query: uses MONTH/DAY comparison for cross-DB compatibility (DAYOFYEAR fails at year boundaries)
        $todayMD = (int) today()->format('nd');  // e.g. 213 for Feb 13
        $weekLaterMD = (int) today()->addDays(7)->format('nd');
        $birthdayQuery = Student::with('currentSession.schoolClass', 'currentSession.section')
            ->where('status', 'active')
            // While pinned, greet the pinned year's roster — last year's leavers
            // belong on last year's dashboard, this year's joiners do not.
            ->when(
                $scope->isScoped() && $scope->sessionId(),
                fn ($q) => $q->whereHas('sessions', fn ($s) => $s->where('academic_session_id', $scope->sessionId()))
            );

        if ($todayMD <= $weekLaterMD) {
            // Normal case: no year boundary crossing
            $birthdayQuery->whereRaw('(MONTH(date_of_birth) * 100 + DAY(date_of_birth)) BETWEEN ? AND ?', [$todayMD, $weekLaterMD]);
        } else {
            // Year boundary: Dec 28 → Jan 3 scenario
            $birthdayQuery->where(function ($q) use ($todayMD, $weekLaterMD) {
                $q->whereRaw('(MONTH(date_of_birth) * 100 + DAY(date_of_birth)) >= ?', [$todayMD])
                    ->orWhereRaw('(MONTH(date_of_birth) * 100 + DAY(date_of_birth)) <= ?', [$weekLaterMD]);
            });
        }
        $viewData['upcomingBirthdays'] = $birthdayQuery->orderByRaw('MONTH(date_of_birth), DAY(date_of_birth)')->take(5)->get();
    }

    /**
     * Prepare data specifically for the teacher dashboard.
     *
     * @param \App\Models\User $user
     * @param array &$viewData
     */
    protected function prepareTeacherDashboardData($user, &$viewData)
    {
        $staff = $user->staff;
        $scope = \App\Support\DashboardScope::resolve();
        // `$staff->sections` is the section_subject_staff pivot only, so a class
        // coordinator or section in-charge with no subject row read "0 students
        // assigned" on their own dashboard.
        $sectionIds = $staff->getRelatedSectionIds();

        $viewData['stats'] = [
            // Section ids outlive the year they were created in, so an
            // unfiltered whereHas counted every cohort that ever sat in these
            // sections. Always scope to the effective session.
            'total_students' => ['value' => Student::whereOnRoster($scope->sessionId())
                ->whereHas('sessions', function ($q) use ($sectionIds, $scope) {
                    $q->whereIn('section_id', $sectionIds)
                        ->when($scope->sessionId(), fn ($s) => $s->where('academic_session_id', $scope->sessionId()));
                })->count(), 'desc' => 'Students Assigned'],
            'pending_homework' => ['value' => Homework::where('staff_id', $staff->id)
                ->where('due_date', '>=', $scope->anchor())
                ->when($scope->isScoped(), fn ($q) => $q->whereBetween('due_date', [$scope->start, $scope->end]))
                ->count(), 'desc' => 'Pending Homework'],
            'assigned_subjects' => ['value' => $staff->subjects()->distinct()->count(), 'desc' => 'Subjects Assigned'],
            'pending_leaves' => ['value' => LeaveRequest::where('staff_id', $staff->id)->where('status', 'pending')->count(), 'desc' => 'Pending Leave Requests'],
        ];

        // Build Teacher's Timetable for Today. Timetables carry a nullable
        // academic_session_id — without the filter a teacher sees every year's
        // periods stacked on one day, even in Live mode.
        $todayStr = strtolower($scope->anchor()->format('l'));
        $viewData['todayTimetable'] = \App\Models\Timetable::with(['subject', 'timeSlot', 'section.schoolClass'])
            ->where('staff_id', $staff->id)
            ->where('day_of_week', $todayStr)
            ->when(
                $scope->sessionId(),
                fn ($q) => $q->where(fn ($w) => $w->where('academic_session_id', $scope->sessionId())
                    ->orWhereNull('academic_session_id'))
            )
            ->get()
            ->sortBy(function ($t) { return $t->timeSlot?->start_time; });

        // Extra 4 Stats
        $myAttendance = \App\Models\StaffAttendance::where('staff_id', $staff->id)->where('attendance_date', $scope->anchor())->first();
        $attendanceStatus = $myAttendance ? $myAttendance->status : 'Not Marked';
        
        $materialsAssigned = \App\Models\StudyMaterial::whereIn('subject_id', $staff->subjects->pluck('id'))->count();
        $libraryBooks = \App\Models\LibraryIssue::where('member_type', \App\Models\Staff::class)->where('member_id', $staff->id)->whereNull('return_date')->count();

        $viewData['stats']['classes_today'] = ['value' => count($viewData['todayTimetable']), 'desc' => 'Classes Today'];
        $viewData['stats']['my_attendance'] = ['value' => $attendanceStatus, 'desc' => 'My Attendance'];
        $viewData['stats']['study_materials'] = ['value' => $materialsAssigned, 'desc' => 'Study Materials'];
        $viewData['stats']['library_books'] = ['value' => $libraryBooks, 'desc' => 'Books Issued'];

        // Add Official Notices for the new Teacher Widget
        $viewData['officialNotices'] = \App\Models\Notice::whereNotNull('published_at')
            ->when($scope->isScoped(), fn ($q) => $q->whereBetween('published_at', [$scope->start, $scope->end]))
            ->latest('published_at')->take(5)->get();
    }

    /**
     * Prepare data specifically for the accountant dashboard.
     *
     * @param \App\Models\School $school
     * @param array &$viewData
     */
    protected function prepareAccountantDashboardData($school, &$viewData)
    {
        $scope = \App\Support\DashboardScope::resolve();
        $curr = config('school.currency_symbol');

        // Collections on the anchor day; the period cards widen to the pinned
        // session window so an accountant browsing 2025-26 sees that year.
        $collected = $scope->isScoped()
            ? FeeDeposit::whereBetween('payment_date', [$scope->start, $scope->end])->sum('amount')
            : FeeDeposit::whereDate('payment_date', today())->sum('amount');

        $viewData['stats'] = [
            'fees_collected_today' => [
                'value' => $curr . number_format($collected),
                'desc'  => $scope->isScoped() ? "Collected {$scope->periodLabel()}" : 'Collected Today',
            ],
            'fees_due' => ['value' => $curr . number_format(StudentFee::sum('due_amount')), 'desc' => 'Outstanding Fees (All Years)'],
            'income_this_month' => [
                'value' => $curr . number_format($scope->period(Income::query(), 'date')->sum('amount')),
                'desc'  => $scope->isScoped() ? "Income {$scope->periodLabel()}" : 'Income This Month',
            ],
            'expense_this_month' => [
                'value' => $curr . number_format($scope->period($school->expenses(), 'date')->sum('amount')),
                'desc'  => $scope->isScoped() ? "Expense {$scope->periodLabel()}" : 'Expense This Month',
            ],
        ];
    }

    /**
     * Build the quick action tabs based on the user's permissions.
     *
     * @param \App\Models\User $user
     * @param array &$viewData
     */
    /**
     * Build the quick action tabs based on the user's permissions.
     * With optional "Smart Sort" for V3 dashboard.
     *
     * @param \App\Models\User $user
     * @param array &$viewData
     */
    protected function buildQuickActions($user, &$viewData)
    {
        $actionTabs = [];
        // COSMETIC ONLY: this hand-curated list no longer decides WHAT appears
        // on the dashboards — the catalog is derived from the DB role menu
        // below (sidebar parity). It survives purely as a route => icon/colour
        // overlay so the long-standing card styling is preserved.
        $allActions = [
            'Fees' => [
                ['route' => 'school.collect-fees.index', 'icon' => 'fas fa-hand-holding-usd', 'text' => 'Collect Fees', 'can' => 'fees.collection.manage', 'color' => 'bg-success'],
                ['route' => 'school.due-fees.index', 'icon' => 'fas fa-file-invoice-dollar', 'text' => 'Search Due Fees', 'can' => 'fees.due.view', 'color' => 'bg-warning'],
                ['route' => 'school.online-payments.index', 'icon' => 'fas fa-globe', 'text' => 'Online Transactions', 'can' => 'fees.collection.manage', 'color' => 'bg-primary'],
                ['route' => 'school.assign-fees.index', 'icon' => 'fas fa-user-tag', 'text' => 'Assign Fees', 'can' => 'fees.assign.manage', 'color' => 'bg-info'],
                ['route' => 'school.fee-groups.index', 'icon' => 'fas fa-layer-group', 'text' => 'Fee Groups', 'can' => 'fees.setup.manage', 'color' => 'bg-purple'],
                ['route' => 'school.fee-discounts.index', 'icon' => 'fas fa-percent', 'text' => 'Fees Discount', 'can' => 'fees.setup.manage', 'color' => 'bg-orange'],
                ['route' => 'school.fee-types.index', 'icon' => 'fas fa-tags', 'text' => 'Fee Types', 'can' => 'fees.setup.manage', 'color' => 'bg-secondary'],
            ],
            'Student' => [
                ['route' => 'school.students.create', 'icon' => 'fas fa-user-plus', 'text' => 'Student Admission', 'can' => 'student.admission.create', 'color' => 'bg-success'],
                ['route' => 'school.students.index', 'icon' => 'fas fa-users', 'text' => 'Student List', 'can' => 'student.list.view', 'color' => 'bg-primary'],
                ['route' => 'school.student-attendance.index', 'icon' => 'fas fa-calendar-check', 'text' => 'Student Attendance', 'can' => 'student.attendance.manage', 'color' => 'bg-orange'],
                ['route' => 'school.student-behavior.index', 'icon' => 'fas fa-address-book', 'text' => 'Behavior Records', 'can' => 'student.behavior.manage', 'color' => 'bg-maroon'],
                ['route' => 'school.student-categories.index', 'icon' => 'fas fa-tags', 'text' => 'Student Categories', 'can' => 'student.category.manage', 'color' => 'bg-secondary'],
                ['route' => 'school.disabled-students.index', 'icon' => 'fas fa-user-slash', 'text' => 'Disabled Students', 'can' => 'student.disable.manage', 'color' => 'bg-warning'],
            ],
            'Academics' => [
                ['route' => 'school.classes.index', 'icon' => 'fas fa-chalkboard', 'text' => 'Classes & Sections', 'can' => 'academics.class.manage', 'color' => 'bg-info'],
                ['route' => 'school.subjects.index', 'icon' => 'fas fa-book', 'text' => 'Subjects', 'can' => 'academics.subject.manage', 'color' => 'bg-purple'],
                ['route' => 'school.assign-subjects.index', 'icon' => 'fas fa-link', 'text' => 'Assign Subjects', 'can' => 'academics.assign_subject.manage', 'color' => 'bg-secondary'],
                ['route' => 'school.assign-class-teacher.index', 'icon' => 'fas fa-chalkboard-teacher', 'text' => 'Assign Class Teacher', 'can' => 'academics.assign_teacher.manage', 'color' => 'bg-navy'],
                ['route' => 'school.timetable.index', 'icon' => 'fas fa-table', 'text' => 'Class Timetable', 'can' => 'academics.timetable.manage', 'color' => 'bg-olive'],
                ['route' => 'school.promote-students.index', 'icon' => 'fas fa-angle-double-up', 'text' => 'Promote Students', 'can' => 'academics.promote.manage', 'color' => 'bg-teal'],
                ['route' => 'school.academic-sessions.index', 'icon' => 'fas fa-calendar-alt', 'text' => 'Academic Sessions', 'can' => 'academics.session.manage', 'color' => 'bg-primary'],
            ],
            'Exams' => [
                ['route' => 'school.exams.index', 'icon' => 'fas fa-list-alt', 'text' => 'Manage Exams', 'can' => 'exam.setup.manage', 'color' => 'bg-warning'],
                ['route' => 'school.exam-schedule.index', 'icon' => 'fas fa-calendar-alt', 'text' => 'Schedule & Marks', 'can' => 'exam.schedule.manage', 'color' => 'bg-teal'],
                ['route' => 'school.exam-marks.entry', 'icon' => 'fas fa-edit', 'text' => 'Enter Marks', 'can' => 'exam.marks.entry', 'color' => 'bg-primary'],
                ['route' => 'school.marksheet.index', 'icon' => 'fas fa-print', 'text' => 'Generate Marksheet', 'can' => 'exam.marksheet.generate', 'color' => 'bg-success'],
                ['route' => 'school.cocurricular-grades.index', 'icon' => 'fas fa-star', 'text' => 'Cocurricular Grades', 'can' => 'exam.marks.entry', 'color' => 'bg-indigo'],
                ['route' => 'school.marksheet-remarks.index', 'icon' => 'fas fa-comment-dots', 'text' => 'Teacher Remarks', 'can' => 'exam.marks.entry', 'color' => 'bg-pink'],
                ['route' => 'school.report-card-setups.index', 'icon' => 'fas fa-cogs', 'text' => 'Report Card Setups', 'can' => 'exam.marksheet.generate', 'color' => 'bg-danger'],
                ['route' => 'school.marksheet.upload', 'icon' => 'fas fa-file-upload', 'text' => 'Upload Marksheet', 'can' => 'exam.marksheet.upload', 'color' => 'bg-lightblue'],
            ],
            'Online Exams' => [
                ['route' => 'school.online-exam.manage-exams.index', 'icon' => 'fas fa-laptop', 'text' => 'Online Exams', 'can' => 'exam.online_exam.manage', 'color' => 'bg-maroon'],
                ['route' => 'school.online-exam.question-bank.index', 'icon' => 'fas fa-question-circle', 'text' => 'Question Bank', 'can' => 'exam.online_exam.settings', 'color' => 'bg-purple'],
            ],
            'Accounts' => [
                ['route' => 'school.accounts.incomes.index', 'icon' => 'fas fa-arrow-down', 'text' => 'Income', 'can' => 'accounts.income.manage', 'color' => 'bg-olive'],
                ['route' => 'school.accounts.expenses.index', 'icon' => 'fas fa-arrow-up', 'text' => 'Expense', 'can' => 'accounts.expense.manage', 'color' => 'bg-danger'],
                ['route' => 'school.accounts.income-heads.index', 'icon' => 'fas fa-tags', 'text' => 'Income Heads', 'can' => 'accounts.income.manage', 'color' => 'bg-olive'],
                ['route' => 'school.accounts.expense-heads.index', 'icon' => 'fas fa-tags', 'text' => 'Expense Heads', 'can' => 'accounts.expense.manage', 'color' => 'bg-danger'],
            ],
            'HR' => [
                ['route' => 'school.staff.index', 'icon' => 'fas fa-id-card', 'text' => 'Staff Directory', 'can' => 'hr.staff.view', 'color' => 'bg-navy'],
                ['route' => 'school.staff-attendance.index', 'icon' => 'fas fa-calendar-check', 'text' => 'Staff Attendance', 'can' => 'hr.staff_attendance.manage', 'color' => 'bg-lightblue'],
                ['route' => 'school.payroll.index', 'icon' => 'fas fa-receipt', 'text' => 'Payroll', 'can' => 'hr.payroll.manage', 'color' => 'bg-success'],
                ['route' => 'school.staff-salary.index', 'icon' => 'fas fa-money-check-alt', 'text' => 'Set Salary', 'can' => 'hr.payroll.manage', 'color' => 'bg-olive'],
                ['route' => 'school.approve-leave.index', 'icon' => 'fas fa-check-circle', 'text' => 'Approve Leave', 'can' => 'hr.leave.approve', 'color' => 'bg-warning'],
                ['route' => 'school.apply-leave.index', 'icon' => 'fas fa-paper-plane', 'text' => 'Apply Leave', 'can' => 'hr.leave.apply', 'color' => 'bg-info'],
                ['route' => 'school.leave-types.index', 'icon' => 'fas fa-clipboard-list', 'text' => 'Leave Types', 'can' => 'hr.leave.approve', 'color' => 'bg-secondary'],
                ['route' => 'school.departments.index', 'icon' => 'fas fa-building', 'text' => 'Departments', 'can' => 'hr.staff.manage', 'color' => 'bg-dark'],
                ['route' => 'school.designations.index', 'icon' => 'fas fa-user-tag', 'text' => 'Designations', 'can' => 'hr.staff.manage', 'color' => 'bg-purple'],
                ['route' => 'school.hr-settings.index', 'icon' => 'fas fa-cog', 'text' => 'HR Settings', 'can' => 'hr.payroll.manage', 'color' => 'bg-dark'],
            ],
            'Study Center' => [
                ['route' => 'school.study-center.syllabus.index', 'icon' => 'fas fa-sitemap', 'text' => 'Syllabus', 'can' => 'study.syllabus.manage', 'color' => 'bg-primary'],
                ['route' => 'school.study-center.materials.index', 'icon' => 'fas fa-folder', 'text' => 'Resources', 'can' => 'study.material.manage', 'color' => 'bg-info'],
                ['route' => 'school.study-center.homework.index', 'icon' => 'fas fa-edit', 'text' => 'Homework', 'can' => 'study.homework.manage', 'color' => 'bg-orange'],
                ['route' => 'school.study-center.live-classes.index', 'icon' => 'fas fa-video', 'text' => 'Live Classes', 'can' => 'study.live_class.manage', 'color' => 'bg-danger'],
            ],
            'Other Modules' => [
                ['route' => 'school.library.issue-return.index', 'icon' => 'fas fa-book-open', 'text' => 'Library', 'can' => 'library.manage', 'color' => 'bg-purple'],
                ['route' => 'school.inventory.issues.index', 'icon' => 'fas fa-warehouse', 'text' => 'Inventory', 'can' => 'inventory.manage', 'color' => 'bg-orange'],
                ['route' => 'school.transport.routes.index', 'icon' => 'fas fa-bus', 'text' => 'Transport', 'can' => 'transport.manage', 'color' => 'bg-maroon'],
                ['route' => 'school.hostel.allocations.index', 'icon' => 'fas fa-hotel', 'text' => 'Hostel', 'can' => 'hostel.manage', 'color' => 'bg-teal'],
            ],
            'System' => [
                ['route' => 'school.notices.index', 'icon' => 'fas fa-bullhorn', 'text' => 'Notice Board', 'can' => 'communicate.notice.manage', 'color' => 'bg-danger'],
                ['route' => 'school.events.index', 'icon' => 'fas fa-calendar', 'text' => 'Events', 'can' => 'communicate.event.manage', 'color' => 'bg-success'],
                ['route' => 'school.reports.index', 'icon' => 'fas fa-chart-pie', 'text' => 'Reports', 'can' => 'reports.view.dashboard', 'color' => 'bg-primary'],
                ['route' => 'school.certificate-templates.index', 'icon' => 'fas fa-certificate', 'text' => 'Certificates', 'can' => 'certificates.template.manage', 'color' => 'bg-indigo'],
                ['route' => 'school.settings.index', 'icon' => 'fas fa-cogs', 'text' => 'School Settings', 'can' => 'settings.school.manage', 'color' => 'bg-dark'],
                ['route' => 'school.roles.index', 'icon' => 'fas fa-user-shield', 'text' => 'Roles', 'can' => 'settings.roles.manage', 'color' => 'bg-secondary'],
                ['route' => 'school.subscription.index', 'icon' => 'fas fa-rocket', 'text' => 'Subscription', 'can' => 'subscription.manage', 'color' => 'bg-warning'],
            ],
            'Reports' => [
                ['route' => 'school.reports.student-info.student-list-report', 'icon' => 'fas fa-users', 'text' => 'Student List', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.attendance.student', 'icon' => 'fas fa-user-check', 'text' => 'Student Attendance', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.staff-attendance.index', 'icon' => 'fas fa-user-clock', 'text' => 'Staff Attendance', 'can' => 'reports.view.hr', 'color' => 'bg-lightblue'],
                ['route' => 'school.reports.student-info.attendance-percentage-report', 'icon' => 'fas fa-percentage', 'text' => 'Attendance Percentage', 'can' => 'reports.view.student', 'color' => 'bg-orange'],
                ['route' => 'school.reports.finance.daily-collection', 'icon' => 'fas fa-calendar-day', 'text' => 'Daily Collection', 'can' => 'reports.view.finance', 'color' => 'bg-olive'],
                ['route' => 'school.reports.finance.fee-type-collection', 'icon' => 'fas fa-tags', 'text' => 'Fee Type Collection', 'can' => 'reports.view.finance', 'color' => 'bg-purple'],
                ['route' => 'school.reports.finance.class-wise-collection', 'icon' => 'fas fa-chalkboard', 'text' => 'Class Wise Collection', 'can' => 'reports.view.finance', 'color' => 'bg-teal'],
                ['route' => 'school.reports.finance.fee-dues', 'icon' => 'fas fa-file-invoice-dollar', 'text' => 'Fee Dues Report', 'can' => 'reports.view.finance', 'color' => 'bg-warning'],
                ['route' => 'school.reports.finance.defaulters-list', 'icon' => 'fas fa-user-times', 'text' => 'Defaulters List', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.student-fee-ledger', 'icon' => 'fas fa-book', 'text' => 'Student Ledger', 'can' => 'reports.view.finance', 'color' => 'bg-info'],
                ['route' => 'school.reports.finance.income-report', 'icon' => 'fas fa-arrow-down', 'text' => 'Income Report', 'can' => 'reports.view.finance', 'color' => 'bg-success'],
                ['route' => 'school.reports.finance.expense-report', 'icon' => 'fas fa-arrow-up', 'text' => 'Expense Report', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.income-vs-expense', 'icon' => 'fas fa-balance-scale', 'text' => 'Income vs. Expense', 'can' => 'reports.view.finance', 'color' => 'bg-primary'],
                ['route' => 'school.reports.finance.payroll-report', 'icon' => 'fas fa-receipt', 'text' => 'Payroll Report', 'can' => 'reports.view.finance', 'color' => 'bg-indigo'],
            ],
            'Front Office' => [
                ['route' => 'school.front-office.admission-enquiries.index', 'icon' => 'fas fa-fw fa-user-tie', 'text' => 'Admission Enquiries', 'can' => 'frontoffice.enquiry.manage', 'color' => 'bg-info'],
                ['route' => 'school.front-office.visitor-logs.index', 'icon' => 'fas fa-fw fa-book', 'text' => 'Visitor Book', 'can' => 'frontoffice.visitor.manage', 'color' => 'bg-info'],
                ['route' => 'school.front-office.complaints.index', 'icon' => 'fas fa-fw fa-exclamation-circle', 'text' => 'Complaints', 'can' => 'frontoffice.complaint.manage', 'color' => 'bg-lightblue'],
                ['route' => 'school.front-office.postal-records.index', 'icon' => 'fas fa-fw fa-mail-bulk', 'text' => 'Postal Records', 'can' => 'frontoffice.postal.manage', 'color' => 'bg-orange'],
            ],
        ];

        // 1. Fold the curated list into a route => icon/colour styling overlay.
        $overlay = [];
        foreach ($allActions as $actions) {
            foreach ($actions as $a) {
                $overlay[$a['route']] = ['icon' => $a['icon'], 'color' => $a['color']];
            }
        }

        // 2. Build the REAL catalog from the same DB role menu that renders the
        // sidebar (RoleMenuPayload): every menu/submenu the user's role has —
        // module, plan and restriction gating already applied — so the drawer
        // dashboards can never drift out of sync with the sidebar again.
        $palette = ['bg-primary', 'bg-success', 'bg-warning', 'bg-info', 'bg-purple', 'bg-orange', 'bg-teal', 'bg-maroon', 'bg-indigo', 'bg-olive', 'bg-danger', 'bg-navy'];

        $seenRoutes = [];
        $addCard = function (string $section, array $item) use (&$actionTabs, &$seenRoutes, $overlay, $palette) {
            $route = $item['route'] ?? null;
            if (!$route || isset($seenRoutes[$route]) || !\Illuminate\Support\Facades\Route::has($route)) {
                return;
            }
            $seenRoutes[$route] = true;
            $style = $overlay[$route] ?? [];
            $position = count($actionTabs[$section] ?? []);
            $actionTabs[$section][] = [
                'route' => $route,
                'text'  => $item['text'],
                'icon'  => $style['icon'] ?? (!empty($item['icon']) ? $item['icon'] : 'fas fa-th-large'),
                'color' => $style['color'] ?? $palette[$position % count($palette)],
            ];
        };

        // Depth-first flatten: nested submenu leaves all land in $section.
        $flatten = function (array $items, string $section) use (&$flatten, $addCard) {
            foreach ($items as $child) {
                if (!empty($child['submenu'])) {
                    $flatten($child['submenu'], $section);
                } else {
                    $addCard($section, $child);
                }
            }
        };

        $currentHeader = 'General';
        foreach (app(\App\Services\RoleMenuPayload::class)->forUser($user) as $entry) {
            if (is_string($entry)) {
                // Sidebar header (e.g. "MANAGEMENT") — groups standalone links.
                $currentHeader = Str::title(mb_strtolower($entry));
                continue;
            }
            if (!empty($entry['submenu'])) {
                // Module item ("Finance & Fees", "Academics", …) => own section.
                $flatten($entry['submenu'], $entry['text']);
            } else {
                $addCard($currentHeader, $entry);
            }
        }

        // 3. Flat list (tagged with category) for usage-based smart sorting.
        $permissionFilteredFlat = [];
        foreach ($actionTabs as $tabName => $actions) {
            foreach ($actions as $a) {
                $a['category'] = $tabName;
                $permissionFilteredFlat[] = $a;
            }
        }

        // 4. If modern_v3 OR macos OR analytics OR analytics_light, apply smart sorting
        if (in_array(\App\Support\DashboardThemes::activeStyle($user->school), ['modern_v3', 'macos', 'analytics', 'analytics_light', 'executive_pro', 'executive_pro_x'])) {
            $usage = $user->dashboard_usage ?? [];

            // Sort the flat list based on usage count (desc) and last_used (desc)
            usort($permissionFilteredFlat, function ($a, $b) use ($usage) {
                // Get usage stats or default to 0
                $usageA = $usage[$a['route']] ?? ['count' => 0, 'last_used' => 0];
                $usageB = $usage[$b['route']] ?? ['count' => 0, 'last_used' => 0];

                // Sort by count desc
                if ($usageA['count'] !== $usageB['count']) {
                    return $usageB['count'] <=> $usageA['count'];
                }

                // If counts are equal, sort by last_used desc
                return $usageB['last_used'] <=> $usageA['last_used'];
            });

            // The Top 24 become "Smart Actions"
            // The rest are available via the Library
            $viewData['smartActions'] = array_slice($permissionFilteredFlat, 0, 24);
        }

        $viewData['actionTabs'] = $actionTabs;
    }

    /**
     * AJAX Endpoint to log a dashboard action.
     */
    public function logAction(Request $request)
    {
        try {
            $request->validate([
                'route_name' => 'required|string|max:255',
            ]);

            $user = Auth::user();
            $usage = $user->dashboard_usage ?? [];
            $route = $request->route_name;

            // Prevent unbounded growth of usage data
            if (count($usage) > 200) {
                // Keep only the 100 most recently used actions
                uasort($usage, fn($a, $b) => ($b['last_used'] ?? 0) <=> ($a['last_used'] ?? 0));
                $usage = array_slice($usage, 0, 100, true);
            }

            if (!isset($usage[$route])) {
                $usage[$route] = ['count' => 0, 'last_used' => 0];
            }

            $usage[$route]['count']++;
            $usage[$route]['last_used'] = time();

            $user->dashboard_usage = $usage;
            $user->save();

            return response()->json(['success' => true]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'error' => 'Invalid input.'], 422);
        } catch (\Exception $e) {
            Log::warning('Dashboard logAction failed.', ['error' => $e->getMessage()]);
            return response()->json(['success' => false], 500);
        }
    }

    /**
     * Fetch calendar events for FullCalendar.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCalendarEvents(Request $request)
    {
        try {
            $request->validate([
                'start' => 'required|date',
                'end' => 'required|date|after_or_equal:start',
            ]);

            $start = Carbon::parse($request->input('start'));
            $end = Carbon::parse($request->input('end'));
            $school = Auth::user()->school;

            $calendarEvents = collect();

            // 1. School Events & Holidays
            $events = Event::where('school_id', $school->id)
                ->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
                ->get();

            foreach ($events as $event) {
                $calendarEvents->push([
                    'title' => $event->title,
                    'start' => $event->start_date->format('Y-m-d'),
                    'end' => $event->end_date?->addDay()?->format('Y-m-d') ?? $event->start_date->addDay()->format('Y-m-d'),
                    'backgroundColor' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
                    'borderColor' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
                    'allDay' => true,
                    'extendedProps' => [
                        'type' => $event->type === 'holiday' ? 'Holiday' : 'Event',
                        'description' => $event->description ?? 'No description'
                    ]
                ]);
            }

            // 2. Student Birthdays
            $startMD = $start->format('md');
            $endMD = $end->format('md');

            $birthdayQuery = Student::where('school_id', $school->id)->where('status', 'active');
            if ($startMD <= $endMD) {
                $birthdayQuery->whereRaw("DATE_FORMAT(date_of_birth, '%m%d') BETWEEN ? AND ?", [$startMD, $endMD]);
            } else {
                $birthdayQuery->where(function ($q) use ($startMD, $endMD) {
                    $q->whereRaw("DATE_FORMAT(date_of_birth, '%m%d') >= ?", [$startMD])
                      ->orWhereRaw("DATE_FORMAT(date_of_birth, '%m%d') <= ?", [$endMD]);
                });
            }

            $birthdays = $birthdayQuery->get();
            foreach ($birthdays as $student) {
                // Determine the correct year for the display (current year or next year if Dec-Jan)
                $dob = Carbon::parse($student->date_of_birth);
                $eventDate = Carbon::create($start->year, $dob->month, $dob->day);
                
                // Adjustment for year boundary if start is Dec and DOB is Jan
                if ($start->month == 12 && $dob->month == 1) {
                    $eventDate->addYear();
                } elseif ($start->month == 1 && $dob->month == 12) {
                    $eventDate->subYear();
                }

                $calendarEvents->push([
                    'title' => "🎂 " . $student->full_name,
                    'start' => $eventDate->format('Y-m-d'),
                    'backgroundColor' => '#28a745', // Green
                    'borderColor' => '#28a745',
                    'allDay' => true,
                    'extendedProps' => [
                        'type' => 'Birthday',
                        'description' => "Student Birthday: {$student->first_name} {$student->last_name}. Adm No: {$student->admission_no}"
                    ]
                ]);
            }

            // 2b. Staff Birthdays
            $staffBirthdayQuery = Staff::where('school_id', $school->id)->where('status', 'active')->whereNotNull('date_of_birth');
            if ($startMD <= $endMD) {
                $staffBirthdayQuery->whereRaw("DATE_FORMAT(date_of_birth, '%m%d') BETWEEN ? AND ?", [$startMD, $endMD]);
            } else {
                $staffBirthdayQuery->where(function ($q) use ($startMD, $endMD) {
                    $q->whereRaw("DATE_FORMAT(date_of_birth, '%m%d') >= ?", [$startMD])
                      ->orWhereRaw("DATE_FORMAT(date_of_birth, '%m%d') <= ?", [$endMD]);
                });
            }

            $staffBirthdays = $staffBirthdayQuery->with('user')->get();
            foreach ($staffBirthdays as $staffMember) {
                $dob = Carbon::parse($staffMember->date_of_birth);
                $eventDate = Carbon::create($start->year, $dob->month, $dob->day);

                if ($start->month == 12 && $dob->month == 1) {
                    $eventDate->addYear();
                } elseif ($start->month == 1 && $dob->month == 12) {
                    $eventDate->subYear();
                }

                $staffName = $staffMember->user->name ?? 'Staff';

                $calendarEvents->push([
                    'title' => "🎂 " . $staffName . " (Staff)",
                    'start' => $eventDate->format('Y-m-d'),
                    'backgroundColor' => '#e91e63', // Pink for staff
                    'borderColor' => '#e91e63',
                    'allDay' => true,
                    'extendedProps' => [
                        'type' => 'Birthday',
                        'description' => "Staff Birthday: {$staffName}. Dept: {$staffMember->department}"
                    ]
                ]);
            }

            // 3. Staff Leaves (Approved)
            $leaves = LeaveRequest::where('school_id', $school->id)
                ->where('status', 'approved')
                ->where(function ($q) use ($start, $end) {
                    $q->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
                      ->orWhereBetween('end_date', [$start->toDateString(), $end->toDateString()]);
                })
                ->with('staff.user')
                ->get();

            foreach ($leaves as $leave) {
                $calendarEvents->push([
                    'title' => "🏖️ " . ($leave->staff->user->name ?? 'Staff') . " on Leave",
                    'start' => $leave->start_date->format('Y-m-d'),
                    'end' => $leave->end_date->addDay()->format('Y-m-d'),
                    'backgroundColor' => '#fd7e14', // Orange
                    'borderColor' => '#fd7e14',
                    'allDay' => true,
                    'extendedProps' => [
                        'type' => 'Staff Leave',
                        'description' => "Reason: " . ($leave->reason ?? 'Not specified')
                    ]
                ]);
            }

            // 4. Exam Schedules
            $exams = ExamSchedule::where('school_id', $school->id)
                ->whereBetween('exam_date', [$start->toDateString(), $end->toDateString()])
                ->with(['subject', 'exam'])
                ->get();

            foreach ($exams as $exam) {
                $calendarEvents->push([
                    'title' => "✍️ Exam: " . ($exam->subject->name ?? 'Subject'),
                    'start' => $exam->exam_date->format('Y-m-d') . 'T' . $exam->start_time,
                    'end' => $exam->exam_date->format('Y-m-d') . 'T' . $exam->end_time,
                    'backgroundColor' => '#6f42c1', // Purple
                    'borderColor' => '#6f42c1',
                    'allDay' => false,
                    'extendedProps' => [
                        'type' => 'Exam',
                        'description' => "Exam: " . ($exam->exam->name ?? 'Examination') . "\nRoom: " . ($exam->room_number ?? 'N/A') . "\nTime: {$exam->start_time} - {$exam->end_time}"
                    ]
                ]);
            }

            return response()->json($calendarEvents);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Invalid date parameters.'], 422);
        } catch (\Exception $e) {
            Log::error('Calendar events fetch failed.', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Could not load calendar events.'], 500);
        }
    }

    /**
     * Fetch Real-Time Stats for Analytics Dashboard.
     * STRICTLY SCOPED to Auth::user()->school_id automatically via models/relationships.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRealTimeStats()
    {
        try {
            $school = Auth::user()->school;

            if (!$school) {
                return response()->json(['error' => 'No school context.'], 403);
            }

            // 1. Live Fees (Today) — BelongsToSchool global scope handles scoping
            $collectedToday = FeeDeposit::where('payment_date', today())->sum('amount');

            // 2. Active Users "On Campus" (Proxy: marked present today)
            $staffPresent = StaffAttendance::where('attendance_date', today())
                ->where('status', 'Present')->count();

            $studentsPresent = StudentAttendance::where('attendance_date', today())
                ->where('status', 'Present')->count();

            $activeUsers = $staffPresent + $studentsPresent;

            // 3. Attendance Real-time % (denominator = this session's enrollment)
            $sessionId = AcademicContext::effectiveId();
            $totalStudents = $sessionId
                ? StudentSession::where('academic_session_id', $sessionId)
                    ->when(
                        ! AcademicContext::isHistorical(),
                        fn ($q) => $q->where('status', StudentSession::STATUS_ACTIVE)
                    )
                    ->count()
                : $school->students()->where('status', 'active')->count();
            $attendancePercent = $totalStudents > 0 ? round(($studentsPresent / $totalStudents) * 100, 1) : 0;

            // 4. Recent Activity Stream
            $recentFees = FeeDeposit::with('studentFee.student')
                ->where('created_at', '>=', now()->subHours(24))
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($fee) {
                    $studentName = $fee->studentFee?->student?->first_name ?? 'Student';
                    return [
                        'time' => $fee->created_at->format('H:i:s'),
                        'msg' => "Fee Collected: {$studentName} - " . config('school.currency_symbol') . $fee->amount,
                        'type' => 'success'
                    ];
                });

            $recentAttendance = StudentAttendance::with('student')
                ->where('created_at', '>=', now()->subHours(12))
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($att) {
                    return [
                        'time' => $att->created_at->format('H:i:s'),
                        'msg' => "Attendance Marked: " . ($att->student?->first_name ?? 'Student') . " is " . $att->status,
                        'type' => 'info'
                    ];
                });

            $logs = $recentFees->concat($recentAttendance)->sortByDesc('time')->values();

            return response()->json([
                'fees_today' => config('school.currency_symbol') . number_format($collectedToday),
                'active_users' => $activeUsers,
                'attendance_percent' => $attendancePercent,
                'server_time' => now()->format('H:i:s'),
                'logs' => $logs
            ]);
        } catch (\Exception $e) {
            Log::error('RealTimeStats failed.', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Could not load real-time stats.'], 500);
        }
    }
}

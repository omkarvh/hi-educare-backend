<?php

namespace App\Http\Controllers\School\Dashboard;

use App\Http\Controllers\School\DashboardController;
use App\Models\AdmissionEnquiry;
use App\Models\ExamSchedule;
use App\Models\FeeDeposit;
use App\Models\LibraryIssue;
use App\Models\Section;
use App\Models\StaffAttendance;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use App\Models\StudentSession;
use App\Models\Timetable;
use App\Models\Vehicle;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Dedicated controller for the "Command Center (Warm ERP)" dashboard theme.
 *
 * Reuses the base DashboardController's role prep (assembleDashboardData) for
 * the KPI strip, Ecosystem Hub catalog, notices, birthdays, events and charts
 * (wired in Phase 2), then layers on the richer operational widgets that need
 * their own queries: Live Activity, class-wise attendance, top fee dues,
 * today's timetable, transport, upcoming exams, admissions and library.
 *
 * Every extra widget is gated by module-enabled + permission so the single
 * adaptive layout works for every role (a card whose data is null simply does
 * not render). Each query is wrapped defensively — the base index() logs the
 * user out on an uncaught dashboard error, so a widget must never throw.
 */
class CommandWarmDashboardController extends DashboardController
{
    public function index()
    {
        $user = Auth::user();
        $school = $user->school;

        if (!$school) {
            return redirect()->route('login')->with('error', 'No school associated with your account.');
        }

        $viewData = $this->assembleDashboardData($user, $school);

        $this->buildCommandWarmExtras($user, $school, $viewData);

        return view('school.dashboard.command_warm', $viewData);
    }

    /**
     * Assemble the theme-specific operational widgets. Each is permission- and
     * module-gated; the value stays null when the user may not see it, and the
     * blade renders that card only when its data is present.
     */
    protected function buildCommandWarmExtras($user, $school, array &$viewData): void
    {
        $can = fn (string $perm) => $user->can($perm);
        $mod = fn (string $key) => $school->isModuleEnabled($key);
        // "Today" on this theme means the same thing it means on the shared
        // payload: today while live, the pinned session's window once pinned.
        $scope = \App\Support\DashboardScope::resolve();

        // ── Class-wise attendance breakdown (student_info) ──
        $viewData['pwcwClassAttendance'] = null;
        if ($mod('student_info') && $can('student.attendance.manage')) {
            $viewData['pwcwClassAttendance'] = $this->safe(fn () => $this->classAttendance($scope), []);
        }

        // ── Top pending fee dues (fees) ──
        $viewData['pwcwDues'] = null;
        if ($mod('fees') && ($can('fees.dashboard.view') || $can('fees.due.view'))) {
            $viewData['pwcwDues'] = $this->safe(fn () => StudentFee::with([
                    'student:id,first_name,last_name',
                    'student.currentSession.schoolClass:id,name',
                    'student.currentSession.section:id,name',
                ])
                ->where('due_amount', '>', 0)
                ->orderByDesc('due_amount')
                ->take(20)->get(), collect());
        }

        // ── Today's timetable (academics) ──
        $viewData['pwcwTimetable'] = null;
        $viewData['pwcwTimetableLabel'] = null;
        if ($mod('academics')) {
            // Teachers already get their own $todayTimetable from the base prep.
            if (!empty($viewData['todayTimetable']) && $user->hasRole('teacher')) {
                $viewData['pwcwTimetable'] = $viewData['todayTimetable'];
                $viewData['pwcwTimetableLabel'] = 'My schedule';
            } elseif ($can('academics.timetable.manage')) {
                [$rows, $label] = $this->safe(fn () => $this->featuredTimetable($scope), [collect(), null]);
                $viewData['pwcwTimetable'] = $rows;
                $viewData['pwcwTimetableLabel'] = $label;
            }
        }

        // ── Transport status (transport) ──
        $viewData['pwcwBuses'] = null;
        if ($mod('transport') && $can('transport.manage')) {
            $viewData['pwcwBuses'] = $this->safe(fn () => Vehicle::with(['transportRoutes' => fn ($q) => $q->withCount('students')])
                ->take(12)->get(), collect());
        }

        // ── Upcoming exams (exams) ──
        $viewData['pwcwExams'] = null;
        if ($mod('exams') && ($can('exam.dashboard.view') || $can('exam.schedule.manage'))) {
            $viewData['pwcwExams'] = $this->safe(fn () => ExamSchedule::with([
                    'subject:id,name', 'schoolClass:id,name', 'exam:id,name',
                ])
                ->whereDate('exam_date', '>=', $scope->anchor())
                ->when(
                    $scope->sessionId(),
                    fn ($q) => $q->whereHas('exam', fn ($e) => $e->where('academic_session_id', $scope->sessionId()))
                )
                ->orderBy('exam_date')->orderBy('start_time')
                ->take(12)->get(), collect());
        }

        // ── Admissions summary (front_office) ──
        $viewData['pwcwAdmissions'] = null;
        if ($mod('front_office') && ($can('frontoffice.dashboard.view') || $can('frontoffice.enquiry.manage'))) {
            $viewData['pwcwAdmissions'] = $this->safe(fn () => $this->admissionSummary($viewData, $scope), null);
        }

        // ── Library today (library) ──
        $viewData['pwcwLibrary'] = null;
        if ($mod('library') && $can('library.manage')) {
            $viewData['pwcwLibrary'] = $this->safe(fn () => [
                'issued'   => LibraryIssue::whereDate('issue_date', $scope->anchor())->count(),
                'returned' => LibraryIssue::whereDate('return_date', $scope->anchor())->count(),
                'overdue'  => LibraryIssue::whereNull('return_date')->whereDate('due_date', '<', $scope->anchor())->count(),
            ], null);
        }

        // ── Staff snapshot (hr) — today's staff attendance at a glance ──
        $viewData['pwcwStaff'] = null;
        if ($mod('hr') && $can('hr.dashboard.view')) {
            $viewData['pwcwStaff'] = $this->safe(function () use ($school, $scope) {
                // Today's attendance (status + punch-in), keyed by staff_id.
                $att = StaffAttendance::whereDate('attendance_date', $scope->anchor())
                    ->get(['staff_id', 'status', 'punch_in_time'])
                    ->keyBy('staff_id');

                $staff = $school->staff()->with('user:id,name')
                    ->orderBy('id')->get(['id', 'user_id', 'designation']);
                $total = $staff->count();
                $present = 0;

                $list = $staff->map(function ($s) use ($att, &$present) {
                    $row = $att->get($s->id);
                    // status casing is inconsistent in the data ('present' / 'Present').
                    if ($row && strtolower((string) $row->status) === 'present') {
                        $state = 'present';
                        $present++;
                    } elseif ($row) {
                        $state = 'absent';
                    } else {
                        $state = 'none';
                    }
                    return [
                        'name'        => $s->user?->name ?? 'Staff',
                        'designation' => $s->designation ?: 'Staff',
                        'state'       => $state,
                        'time'        => $row?->punch_in_time
                            ? Carbon::parse($row->punch_in_time)->format('g:i A') : null,
                    ];
                })
                // Present first, then absent, then unmarked.
                ->sortBy(fn ($r) => ['present' => 0, 'absent' => 1, 'none' => 2][$r['state']])
                ->values();

                return [
                    'total'   => $total,
                    'present' => $present,
                    'away'    => max(0, $total - $present),
                    'pct'     => $total > 0 ? (int) round($present / $total * 100) : 0,
                    'list'    => $list,
                ];
            }, null);
        }

        // ── Setup status checklist — reuses the admin path's $setupStatus (no
        //    extra queries); present only for the school_admin dashboard. ──
        $viewData['pwcwSetup'] = $viewData['setupStatus'] ?? null;

        // ── Live activity feed (composite of recent events) ──
        $viewData['pwcwActivity'] = $this->safe(fn () => $this->activityFeed($user, $school, $scope), collect());

        // ── KPI trend badges (period-over-period, admin only / cheap) ──
        $viewData['pwcwTrends'] = $this->safe(fn () => $this->kpiTrends($scope), []);
    }

    /**
     * Class-wise breakdown from the enrolled roster with today's present count
     * layered on top — so it always renders (even before attendance is marked),
     * showing each class's enrolled strength and present %.
     */
    private function classAttendance(\App\Support\DashboardScope $scope): array
    {
        $sessionId = AcademicContext::effectiveId();

        // Enrolled students per class (effective-session register).
        $enrolled = StudentSession::query()
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when(
                $sessionId && ! AcademicContext::isHistorical(),
                fn ($q) => $q->where('status', StudentSession::STATUS_ACTIVE)
            )
            ->select('school_class_id', DB::raw('COUNT(*) as total'))
            ->groupBy('school_class_id')
            ->with('schoolClass:id,name')
            ->get();

        if ($enrolled->isEmpty()) {
            return [];
        }

        // Present today, per class.
        $presentByClass = StudentAttendance::where('attendance_date', $scope->anchor())
            ->where('status', 'Present')
            ->select('school_class_id', DB::raw('COUNT(*) as present'))
            ->groupBy('school_class_id')
            ->pluck('present', 'school_class_id');

        return $enrolled->sortByDesc('total')->take(20)->map(function ($r) use ($presentByClass) {
            $total = (int) $r->total;
            $present = (int) ($presentByClass[$r->school_class_id] ?? 0);
            return [
                'label'   => $r->schoolClass?->name ?? 'Class',
                'present' => $total > 0 ? round(($present / $total) * 100) : 0,
                'absent'  => max(0, $total - $present),
            ];
        })->values()->all();
    }

    /** Today's timetable for a featured section (first available). */
    private function featuredTimetable(\App\Support\DashboardScope $scope): array
    {
        $today = strtolower($scope->anchor()->format('l'));
        $section = Section::with('schoolClass:id,name')->orderBy('id')->first();
        if (!$section) {
            return [collect(), null];
        }

        $rows = Timetable::with(['subject:id,name', 'teacher.user:id,name', 'timeSlot'])
            ->where('section_id', $section->id)
            ->where('day_of_week', $today)
            // Timetable rows carry a nullable session FK; without it a section
            // shows every year's periods stacked on the same day.
            ->when(
                $scope->sessionId(),
                fn ($q) => $q->where(fn ($w) => $w->where('academic_session_id', $scope->sessionId())
                    ->orWhereNull('academic_session_id'))
            )
            ->get()
            ->sortBy(fn ($t) => $t->timeSlot?->start_time)
            ->values();

        $now = now()->format('H:i:s');
        $rows->each(function ($t) use ($now) {
            $t->pwcw_is_now = $t->timeSlot
                && $t->timeSlot->start_time <= $now
                && $t->timeSlot->end_time >= $now;
        });

        $label = trim(($section->schoolClass?->name ?? '') . ' ' . ($section->name ?? '')) ?: null;

        return [$rows, $label];
    }

    /** Admission enquiry counts mapped onto the summary tiles. */
    private function admissionSummary(array $viewData, \App\Support\DashboardScope $scope): array
    {
        // Enquiries are dated but session-less (Recipe B).
        $counts = $scope->window(AdmissionEnquiry::query(), 'enquiry_date')
            ->select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')->pluck('c', 'status');

        $sum = fn (array $keys) => collect($keys)->sum(fn ($k) => (int) $counts->get($k, 0));

        return [
            'admitted'   => $sum(['Admitted']),
            'pending'    => $sum(['Open', 'Pending']),
            'interested' => $sum(['Interested']),
            'rejected'   => $sum(['Rejected', 'Lost', 'Closed']),
            // Seat capacity reuses the admin plan-limit percentage when present.
            'capacity'   => (int) ($viewData['stats']['studentLimitPercentage'] ?? 0),
        ];
    }

    /** Recent cross-module events, newest first. */
    private function activityFeed($user, $school, \App\Support\DashboardScope $scope): \Illuminate\Support\Collection
    {
        $items = collect();

        if ($user->can('fees.dashboard.view') || $user->can('fees.collection.manage')) {
            $scope->window(FeeDeposit::with('studentFee.student:id,first_name,last_name'), 'payment_date')
                ->latest('payment_date')->take(4)->get()
                ->each(function ($d) use (&$items) {
                    $s = $d->studentFee?->student;
                    $name = $s ? trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')) : 'A student';
                    $curr = config('school.currency_symbol', '₹');
                    $when = $d->payment_date ? Carbon::parse($d->payment_date) : $d->created_at;
                    $items->push([
                        'icon' => 'fas fa-check', 'grad' => 'grad-emerald',
                        'text' => "<strong>{$name}</strong> paid " . $curr . number_format($d->amount) . ' fee',
                        'tag' => 'Paid', 'tag_color' => 'var(--success)', 'tag_bg' => 'var(--success-bg)',
                        'at' => $when,
                        'detail' => [
                            'kind'  => 'Fee Payment',
                            'title' => $name,
                            'rows'  => array_filter([
                                'Student'    => $name,
                                'Amount'     => $curr . number_format($d->amount),
                                'Paid on'    => $when?->format('d M Y, g:i A'),
                                'Mode'       => $d->payment_mode ? ucfirst($d->payment_mode) : null,
                                'Receipt No' => $d->school_receipt_no ?: ($d->receipt_no ?: ('#' . $d->id)),
                                'Txn ID'     => $d->transaction_id ?: null,
                            ]),
                            'note'  => $d->special_note ?: null,
                        ],
                    ]);
                });
        }

        $scope->window(AdmissionEnquiry::whereIn('status', ['Admitted', 'Open', 'Pending']), 'enquiry_date')
            ->latest()->take(3)->get()
            ->each(function ($e) use (&$items) {
                $items->push([
                    'icon' => 'fas fa-user-plus', 'grad' => 'grad-teal',
                    'text' => "<strong>{$e->student_name}</strong> — admission {$e->status}",
                    'tag' => 'Admission', 'tag_color' => '#0d9488', 'tag_bg' => 'rgba(13,148,136,0.07)',
                    'at' => $e->created_at,
                    'detail' => [
                        'kind'  => 'Admission Enquiry',
                        'title' => $e->student_name,
                        'rows'  => array_filter([
                            'Applicant' => $e->student_name,
                            'Class'     => $e->class_name ?: null,
                            'Parent'    => $e->parent_name ?: null,
                            'Phone'     => $e->phone ?: null,
                            'Email'     => $e->email ?: null,
                            'Source'    => $e->source ?: null,
                            'Status'    => $e->status,
                            'Enquiry'   => ($e->enquiry_date ? Carbon::parse($e->enquiry_date) : $e->created_at)?->format('d M Y'),
                        ]),
                        'note'  => $e->notes ?: null,
                    ],
                ]);
            });

        $scope->window(\App\Models\Notice::query(), 'published_at')
            ->latest('published_at')->take(3)->get()
            ->each(function ($n) use (&$items) {
                $items->push([
                    'icon' => 'fas fa-bullhorn', 'grad' => 'grad-pink',
                    'text' => "<strong>Notice</strong> — " . \Illuminate\Support\Str::limit(strip_tags($n->title), 50),
                    'tag' => 'Notice', 'tag_color' => '#be185d', 'tag_bg' => 'rgba(190,24,93,0.07)',
                    'at' => $n->published_at ?? $n->created_at,
                    'detail' => [
                        'kind'  => 'Notice',
                        'title' => $n->title,
                        'rows'  => array_filter([
                            'Published' => ($n->published_at ?? $n->created_at)?->format('d M Y'),
                            'Priority'  => $n->priority ? ucfirst($n->priority) : null,
                            'Audience'  => $n->recipient_type ? ucfirst(str_replace('_', ' ', $n->recipient_type)) : null,
                        ]),
                        // Full notice body (HTML). Rendered in the blade with {!! !!}.
                        'html'  => $n->content,
                    ],
                ]);
            });

        return $items->filter(fn ($i) => $i['at'])
            ->sortByDesc('at')
            ->take(14)
            ->map(function ($i) {
                $at = Carbon::parse($i['at']);
                $i['ago'] = $at->diffForHumans(['short' => true]);
                // Absolute timestamp for the right side of the row (split into two
                // lines) + a full one for the hover tooltip.
                $i['stamp_date'] = $at->isToday() ? 'Today' : ($at->isYesterday() ? 'Yesterday' : $at->format('d M'));
                $i['stamp_time'] = $at->format('g:i A');
                $i['stamp_full'] = $at->format('l, d M Y • g:i A');
                return $i;
            })
            ->values();
    }

    /** Cheap month-over-month deltas for the KPI trend badges. */
    private function kpiTrends(\App\Support\DashboardScope $scope): array
    {
        // Month over month, anchored to the day the dashboard is describing.
        $anchor = $scope->anchor();
        $thisMonth = FeeDeposit::whereMonth('payment_date', $anchor->month)
            ->whereYear('payment_date', $anchor->year)->sum('amount');
        $prev = $anchor->copy()->subMonth();
        $lastMonth = FeeDeposit::whereMonth('payment_date', $prev->month)
            ->whereYear('payment_date', $prev->year)->sum('amount');

        $feesDelta = $lastMonth > 0 ? round((($thisMonth - $lastMonth) / $lastMonth) * 100) : null;

        return [
            'fees' => $feesDelta, // signed %, or null when no baseline
        ];
    }

    /** Run a query closure, returning a fallback (and logging) on any failure. */
    private function safe(callable $fn, $fallback)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Log::warning('CommandWarm widget failed: ' . $e->getMessage());
            return $fallback;
        }
    }
}

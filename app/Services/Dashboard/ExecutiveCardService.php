<?php

namespace App\Services\Dashboard;

use App\Models\AdmissionEnquiry;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMaintenanceSchedule;
use App\Models\CbcAssessment;
use App\Models\CbcCompetency;
use App\Models\CbcStrand;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\Expense;
use App\Models\FeeDeposit;
use App\Models\Homework;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Income;
use App\Models\InventoryItem;
use App\Models\InventorySupplier;
use App\Models\JournalEntry;
use App\Models\LeaveRequest;
use App\Models\LedgerAccount;
use App\Models\LessonPlan;
use App\Models\LiveClass;
use App\Models\OsmAnswerSheet;
use App\Models\OsmSession;
use App\Models\PayrollItem;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\ReportCardSetup;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use App\Models\StudentUploadedMarksheet;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Timetable;
use App\Support\AcademicContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Builds the rich per-module payloads consumed by the Executive Pro X
 * "Module Intelligence" cards. Each builder lifts a focused, read-only subset
 * of the queries the corresponding module dashboard controller already uses,
 * so the numbers match the dedicated dashboards. Every builder is defensive:
 * a failure degrades to safe defaults instead of breaking the card.
 */
class ExecutiveCardService
{
    /** Dispatch to the right builder for a module key. */
    public function build(string $key): array
    {
        return match ($key) {
            'student_info'       => $this->student(),
            'attendance'         => $this->attendance(),
            'fees'               => $this->fees(),
            'hr'                 => $this->hr(),
            'academics'          => $this->academics(),
            'exams'              => $this->examinations(),
            'front_office'       => $this->admissions(),
            'asset_management'   => $this->assets(),
            'accounts'           => $this->accounts(),
            'inventory'          => $this->inventory(),
            'ptm'                => $this->ptm(),
            'digital_evaluation' => $this->osm(),
            'lesson_plan'        => $this->lessonPlan(),
            'study_center'       => $this->studyCenter(),
            'hostel'             => $this->hostel(),
            'cbc'                => $this->cbc(),
            default              => ['kpis' => [], 'progress' => null, 'list' => null, 'alert' => null],
        };
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function sessionId(): ?int
    {
        return AcademicContext::getSessionId()
            ?? optional(\App\Models\AcademicSession::where('is_current', true)->first())->id;
    }

    private function sym(): string
    {
        return config('school.currency_symbol', '₹');
    }

    /** Compact Indian-style money (e.g. 1.2L, 3.3Cr) for dense KPI tiles. */
    private function money(float $v, bool $short = false): string
    {
        $sym = $this->sym();
        if (!$short) {
            return $sym . number_format($v);
        }
        $abs = abs($v);
        if ($abs >= 10000000) {
            return $sym . rtrim(rtrim(number_format($v / 10000000, 2), '0'), '.') . 'Cr';
        }
        if ($abs >= 100000) {
            return $sym . rtrim(rtrim(number_format($v / 100000, 2), '0'), '.') . 'L';
        }
        if ($abs >= 1000) {
            return $sym . rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'K';
        }
        return $sym . number_format($v);
    }

    private function pct(float $part, float $whole): int
    {
        return $whole > 0 ? (int) round(($part / $whole) * 100) : 0;
    }

    // =====================================================================
    // BESPOKE CARDS
    // =====================================================================

    private function student(): array
    {
        try {
            $sid = $this->sessionId();
            $totalActive = Student::where('status', 'active')->count();

            $newThisMonth = Student::where('status', 'active')
                ->whereNotNull('admission_date')
                ->whereYear('admission_date', now()->year)
                ->whereMonth('admission_date', now()->month)
                ->count();

            $left     = Student::where('status', 'left')->count();
            $inactive = Student::where('status', 'inactive')->count();

            // Gender split (active students)
            $gender = Student::where('status', 'active')
                ->selectRaw("COALESCE(NULLIF(LOWER(TRIM(gender)), ''), 'other') as g, COUNT(*) as total")
                ->groupBy('g')->pluck('total', 'g');
            $male   = (int) ($gender['male'] ?? 0);
            $female = (int) ($gender['female'] ?? 0);
            $other  = $totalActive - $male - $female;

            // Class-group boys/girls/total
            $classRows = collect();
            $unmapped = 0;
            if ($sid) {
                $classRows = StudentSession::where('academic_session_id', $sid)
                    ->join('students', 'student_session.student_id', '=', 'students.id')
                    ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                    ->selectRaw('school_classes.name as label')
                    ->selectRaw("SUM(CASE WHEN LOWER(students.gender)='male' THEN 1 ELSE 0 END) as boys")
                    ->selectRaw("SUM(CASE WHEN LOWER(students.gender)='female' THEN 1 ELSE 0 END) as girls")
                    ->selectRaw('COUNT(*) as total')
                    ->groupBy('school_classes.name')
                    ->orderByDesc('total')
                    ->get();

                $unmapped = Student::where('status', 'active')
                    ->whereDoesntHave('sessions', fn($q) => $q->where('academic_session_id', $sid))
                    ->count();
            }

            return [
                'kpis' => [
                    ['label' => 'Total', 'value' => $totalActive],
                    ['label' => 'New this month', 'value' => $newThisMonth, 'tone' => 'success'],
                    ['label' => 'Drop-outs', 'value' => $left, 'tone' => $left > 0 ? 'danger' : 'default'],
                    ['label' => 'Inactive', 'value' => $inactive, 'tone' => 'warning'],
                ],
                'gender' => [
                    'male' => ['count' => $male, 'pct' => $this->pct($male, $totalActive)],
                    'female' => ['count' => $female, 'pct' => $this->pct($female, $totalActive)],
                    'other' => ['count' => max(0, $other), 'pct' => $this->pct(max(0, $other), $totalActive)],
                ],
                'classRows' => $classRows->map(fn($r) => [
                    'label' => $r->label, 'boys' => (int) $r->boys, 'girls' => (int) $r->girls, 'total' => (int) $r->total,
                ])->all(),
                'unmapped' => $unmapped,
            ];
        } catch (\Throwable $e) {
            return $this->fail('student', $e);
        }
    }

    /**
     * Today's student attendance, broken down per class-section.
     *
     * "Strength" comes from the current session's active enrollments, so a
     * section whose attendance has not been taken yet still shows up (with a
     * Pending badge) instead of silently disappearing.
     */
    private function attendance(): array
    {
        try {
            $today = Carbon::today();
            $sid = $this->sessionId();
            $schoolId = auth()->user()->school_id;

            // Enrolled strength per class-section (current session).
            $strength = collect();
            if ($sid) {
                // A closed year's strength is its REGISTER. Both status filters below are
                // facts about *now* — applied to a past session they report a promoted
                // class-section as empty.
                $live = ! \App\Support\AcademicContext::isHistorical();

                $strength = StudentSession::where('student_session.academic_session_id', $sid)
                    ->when($live, fn ($q) => $q->where('student_session.status', 'active'))
                    ->join('students', 'student_session.student_id', '=', 'students.id')
                    ->where('students.school_id', $schoolId)
                    ->when($live, fn ($q) => $q->where('students.status', 'active'))
                    ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                    ->join('sections', 'student_session.section_id', '=', 'sections.id')
                    ->selectRaw("CONCAT(school_classes.name, ' · ', sections.name) as label")
                    ->selectRaw('COUNT(*) as strength')
                    ->groupBy('school_classes.name', 'sections.name')
                    ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
                    ->orderBy('school_classes.name')->orderBy('sections.name')
                    ->get()->keyBy('label');
            }

            // What was actually marked today, per class-section.
            $marked = StudentAttendance::whereDate('student_attendances.attendance_date', $today)
                ->join('school_classes', 'student_attendances.school_class_id', '=', 'school_classes.id')
                ->join('sections', 'student_attendances.section_id', '=', 'sections.id')
                ->selectRaw("CONCAT(school_classes.name, ' · ', sections.name) as label")
                ->selectRaw("SUM(CASE WHEN student_attendances.status = 'Present' THEN 1 ELSE 0 END) as present")
                ->selectRaw("SUM(CASE WHEN student_attendances.status = 'Absent' THEN 1 ELSE 0 END) as absent")
                ->selectRaw("SUM(CASE WHEN student_attendances.status IN ('Late', 'Half Day') THEN 1 ELSE 0 END) as late")
                ->selectRaw('COUNT(*) as marked')
                ->groupBy('school_classes.name', 'sections.name')
                ->get()->keyBy('label');

            $labels = $strength->keys()->merge($marked->keys())->unique();

            $rows = [];
            $tPresent = $tAbsent = $tLate = $tStrength = $tMarked = 0;
            $pendingSections = 0;

            foreach ($labels as $label) {
                $m = $marked->get($label);
                $present = (int) ($m->present ?? 0);
                $absent  = (int) ($m->absent ?? 0);
                $late    = (int) ($m->late ?? 0);
                $done    = (int) ($m->marked ?? 0);
                $size    = (int) ($strength->get($label)->strength ?? 0) ?: $done;

                $tPresent += $present;
                $tAbsent += $absent;
                $tLate += $late;
                $tMarked += $done;
                $tStrength += $size;

                if ($done === 0) {
                    $pendingSections++;
                }

                $rows[] = [
                    'label'    => $label,
                    'strength' => $size,
                    'present'  => $present + $late,
                    'absent'   => $absent,
                    'pct'      => $this->pct($present + $late, $size),
                    'pending'  => $done === 0,
                ];
            }

            // Worst-attendance sections first, but never bury the unmarked ones.
            usort($rows, fn($a, $b) => [$b['pending'], $a['pct']] <=> [$a['pending'], $b['pct']]);

            return [
                'kpis' => [
                    ['label' => 'Present', 'value' => $tPresent + $tLate, 'tone' => 'success'],
                    ['label' => 'Absent', 'value' => $tAbsent, 'tone' => $tAbsent > 0 ? 'danger' : 'default'],
                    ['label' => 'Late', 'value' => $tLate, 'tone' => $tLate > 0 ? 'warning' : 'default'],
                    ['label' => 'Not marked', 'value' => max(0, $tStrength - $tMarked), 'tone' => $tMarked < $tStrength ? 'warning' : 'default'],
                ],
                'progress' => [
                    'label' => "Today's attendance",
                    'pct'   => $this->pct($tPresent + $tLate, $tStrength),
                    'tone'  => 'success',
                ],
                'strength'        => $tStrength,
                'marked'          => $tMarked,
                'sections'        => count($rows),
                'pendingSections' => $pendingSections,
                'rows'            => $rows,
                'date'            => $today->format('d M Y'),
            ];
        } catch (\Throwable $e) {
            return $this->fail('attendance', $e);
        }
    }

    private function fees(): array
    {
        try {
            $today = Carbon::today();
            $monthStart = $today->copy()->startOfMonth();
            $sid = $this->sessionId();

            $demand    = (float) StudentFee::sum('total_amount');
            $collected = (float) StudentFee::sum('paid_amount');
            $due       = (float) StudentFee::sum('due_amount');
            $todayColl = (float) FeeDeposit::whereDate('payment_date', $today)->sum('amount');

            $income  = (float) Income::whereBetween('date', [$monthStart, $today->copy()->endOfMonth()])->sum('amount');
            $expense = (float) Expense::whereBetween('date', [$monthStart, $today->copy()->endOfMonth()])->sum('amount');

            // Recent payments with class + derived status
            $recent = FeeDeposit::with(['studentFee.student.currentSession.schoolClass'])
                ->latest()->take(6)->get()
                ->map(function (FeeDeposit $d) {
                    $sf = $d->studentFee;
                    $status = $sf ? ($sf->due_amount <= 0 ? 'Paid' : ($sf->paid_amount > 0 ? 'Partial' : 'Due')) : 'Paid';
                    return [
                        'name' => $sf?->student?->full_name ?? 'Student',
                        'meta' => $sf?->student?->currentSession?->schoolClass?->name ?? '—',
                        'amount' => $this->money((float) $d->amount),
                        'badge' => $status,
                        'tone' => $status === 'Paid' ? 'success' : ($status === 'Partial' ? 'warning' : 'danger'),
                    ];
                })->all();

            // Top defaulters (Dues tab)
            $dues = StudentFee::join('students', 'student_fees.student_id', '=', 'students.id')
                ->leftJoin('student_session', function ($j) use ($sid) {
                    $j->on('students.id', '=', 'student_session.student_id')
                        ->where('student_session.academic_session_id', '=', $sid);
                })
                ->leftJoin('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                ->selectRaw('students.first_name, students.last_name, school_classes.name as class_name, SUM(student_fees.due_amount) as total_due')
                ->groupBy('students.id', 'students.first_name', 'students.last_name', 'school_classes.name')
                ->having('total_due', '>', 0)
                ->orderByDesc('total_due')
                ->limit(6)->get()
                ->map(fn($r) => [
                    'name' => trim("{$r->first_name} {$r->last_name}"),
                    'meta' => $r->class_name ?? '—',
                    'amount' => $this->money((float) $r->total_due),
                    'badge' => 'Due', 'tone' => 'danger',
                ])->all();

            return [
                'kpis' => [
                    ['label' => 'Annual demand', 'value' => $this->money($demand, true)],
                    ['label' => 'Collected', 'value' => $this->money($collected, true), 'tone' => 'success'],
                    ['label' => 'Pending', 'value' => $this->money($due, true), 'tone' => $due > 0 ? 'danger' : 'default'],
                ],
                'progress' => ['label' => 'Collection progress', 'pct' => $this->pct($collected, $demand), 'tone' => 'success'],
                'income' => $this->money($income, true),
                'expense' => $this->money($expense, true),
                'todayCollection' => $todayColl,
                'todayCollectionText' => $this->money($todayColl),
                'recent' => $recent,
                'dues' => $dues,
            ];
        } catch (\Throwable $e) {
            return $this->fail('fees', $e);
        }
    }

    private function hr(): array
    {
        try {
            $today = Carbon::today();
            $totalStaff = Staff::count();
            $teaching = Staff::where('designation', 'like', '%teach%')->count();
            $nonTeaching = max(0, $totalStaff - $teaching);

            $newJoins = Staff::whereNotNull('date_of_joining')
                ->whereYear('date_of_joining', now()->year)
                ->whereMonth('date_of_joining', now()->month)
                ->count();
            $resigned = Staff::whereIn('status', ['resigned', 'terminated', 'suspended'])->count();

            $att = StaffAttendance::whereDate('attendance_date', $today)
                ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $present = (int) ($att['Present'] ?? 0) + (int) ($att['Late'] ?? 0);
            $marked  = (int) $att->sum();

            $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
            $unpaidPayslips = PayrollItem::where('status', 'unpaid')->whereHas('payroll')->count();

            // Department table: staff + present today + on-leave today
            $deptStaff = Staff::selectRaw("COALESCE(NULLIF(TRIM(department), ''), 'Unassigned') as label, COUNT(*) as total")
                ->groupBy('label')->orderByDesc('total')->get()->keyBy('label');

            $deptPresent = StaffAttendance::join('staff', 'staff_attendances.staff_id', '=', 'staff.id')
                ->whereDate('staff_attendances.attendance_date', $today)
                ->whereIn('staff_attendances.status', ['Present', 'Late'])
                ->selectRaw("COALESCE(NULLIF(TRIM(staff.department), ''), 'Unassigned') as label, COUNT(*) as c")
                ->groupBy('label')->pluck('c', 'label');

            $deptLeave = LeaveRequest::join('staff', 'leave_requests.staff_id', '=', 'staff.id')
                ->where('leave_requests.status', 'approved')
                ->whereDate('leave_requests.start_date', '<=', $today)
                ->whereDate('leave_requests.end_date', '>=', $today)
                ->selectRaw("COALESCE(NULLIF(TRIM(staff.department), ''), 'Unassigned') as label, COUNT(DISTINCT staff.id) as c")
                ->groupBy('label')->pluck('c', 'label');

            $deptRows = $deptStaff->map(fn($r) => [
                'label' => $r->label,
                'staff' => (int) $r->total,
                'present' => (int) ($deptPresent[$r->label] ?? 0),
                'leave' => (int) ($deptLeave[$r->label] ?? 0),
            ])->values()->all();

            return [
                'kpis' => [
                    ['label' => 'Teaching', 'value' => $teaching],
                    ['label' => 'Non-teach', 'value' => $nonTeaching],
                    ['label' => 'New join', 'value' => $newJoins, 'tone' => 'success'],
                    ['label' => 'Left', 'value' => $resigned, 'tone' => $resigned > 0 ? 'danger' : 'default'],
                ],
                'attendance' => ['label' => "Today's attendance (staff)", 'pct' => $this->pct($present, $marked ?: $totalStaff), 'present' => $present, 'marked' => $marked],
                'deptRows' => $deptRows,
                'pendingLeaves' => $pendingLeaves,
                'unpaidPayslips' => $unpaidPayslips,
            ];
        } catch (\Throwable $e) {
            return $this->fail('hr', $e);
        }
    }

    private function academics(): array
    {
        try {
            $schoolId = auth()->user()->school_id;
            $sid = $this->sessionId();

            $classes  = SchoolClass::where('school_id', $schoolId)->count();
            $sections = Section::where('school_id', $schoolId)->count();
            $subjects = Subject::where('school_id', $schoolId)->count();
            $teachers = Staff::where('designation', 'like', '%teach%')->count();

            // Timetable completion
            $ttPct = 0;
            if ($sections > 0) {
                $sectionIds = Section::where('school_id', $schoolId)->pluck('id');
                $withTt = Timetable::whereIn('section_id', $sectionIds)->distinct('section_id')->count('section_id');
                $ttPct = $this->pct($withTt, $sections);
            }

            // Upcoming exams (name + date)
            $examRows = Exam::whereDate('end_date', '>=', Carbon::today())
                ->orderBy('start_date')->take(5)->get()
                ->map(fn($e) => [
                    'name' => $e->name,
                    'meta' => optional($e->start_date)->format('d M') . (optional($e->end_date) ? ' – ' . optional($e->end_date)->format('d M') : ''),
                ])->all();

            // Today's timetable
            $dow = strtolower(now()->format('l'));
            $today = collect();
            if ($sections > 0) {
                $sectionIds = Section::where('school_id', $schoolId)->pluck('id');
                $today = Timetable::whereIn('section_id', $sectionIds)
                    ->where('day_of_week', $dow)
                    ->with(['subject', 'timeSlot', 'section.schoolClass'])
                    ->get()->sortBy(fn($t) => $t->timeSlot?->start_time)->take(6)
                    ->map(fn($t) => [
                        'name' => $t->subject?->name ?? 'Subject',
                        'meta' => trim(($t->section?->schoolClass?->name ?? '') . ' ' . ($t->section?->name ?? '')) ?: '—',
                        'time' => $t->timeSlot ? Carbon::parse($t->timeSlot->start_time)->format('h:i A') : '—',
                    ])->values()->all();
            }

            return [
                'kpis' => [
                    ['label' => 'Teachers', 'value' => $teachers],
                    ['label' => 'Classes', 'value' => $classes],
                    ['label' => 'Sections', 'value' => $sections],
                    ['label' => 'Subjects', 'value' => $subjects],
                ],
                'progress' => ['label' => 'Timetable coverage', 'pct' => $ttPct, 'tone' => 'info'],
                'examRows' => $examRows,
                'todayTimetable' => is_array($today) ? $today : $today->all(),
            ];
        } catch (\Throwable $e) {
            return $this->fail('academics', $e);
        }
    }

    private function examinations(): array
    {
        try {
            $today = Carbon::today();
            $sid = $this->sessionId();

            $ongoing = Exam::whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count();
            $upcoming = Exam::whereDate('start_date', '>', $today)->count();
            $resultsOut = ReportCardSetup::where('is_published', true)->count()
                + StudentUploadedMarksheet::where('is_published', true)->count();

            $totalDist = ExamMarkDistribution::count();
            $scored = ExamMarkDistribution::whereIn('id', function ($q) {
                $q->select('exam_mark_distribution_id')->from('exam_marks');
            })->count();
            $marksPct = $this->pct($scored, $totalDist);

            // Class pass% table
            $passRows = ExamMark::join('exam_mark_distributions', 'exam_marks.exam_mark_distribution_id', '=', 'exam_mark_distributions.id')
                ->join('school_classes', 'exam_mark_distributions.school_class_id', '=', 'school_classes.id')
                ->when($sid, function ($q) use ($sid) {
                    $q->join('exams', 'exam_mark_distributions.exam_id', '=', 'exams.id')
                        ->where('exams.academic_session_id', $sid);
                })
                ->whereRaw("LOWER(COALESCE(exam_marks.attendance_status, 'present')) NOT IN ('absent', 'a')")
                ->selectRaw('school_classes.name as label')
                ->selectRaw('SUM(CASE WHEN exam_marks.marks_obtained >= exam_mark_distributions.passing_marks THEN 1 ELSE 0 END) as passed')
                ->selectRaw('SUM(CASE WHEN exam_marks.marks_obtained < exam_mark_distributions.passing_marks THEN 1 ELSE 0 END) as failed')
                ->groupBy('school_classes.name')
                ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
                ->orderBy('school_classes.name')->limit(8)->get()
                ->map(function ($r) {
                    $tot = (int) $r->passed + (int) $r->failed;
                    return [
                        'label' => $r->label,
                        'pass' => $this->pct((int) $r->passed, $tot),
                        'fail' => (int) $r->failed,
                    ];
                })->all();

            return [
                'kpis' => [
                    ['label' => 'Ongoing', 'value' => $ongoing, 'tone' => $ongoing > 0 ? 'warning' : 'default'],
                    ['label' => 'Upcoming', 'value' => $upcoming],
                    ['label' => 'Results out', 'value' => $resultsOut, 'tone' => 'success'],
                ],
                'progress' => ['label' => 'Marks entry', 'pct' => $marksPct, 'tone' => 'info'],
                'passRows' => $passRows,
            ];
        } catch (\Throwable $e) {
            return $this->fail('examinations', $e);
        }
    }

    private function admissions(): array
    {
        try {
            $today = Carbon::today();
            $total = AdmissionEnquiry::count();
            $admitted = AdmissionEnquiry::where('status', 'Admitted')->count();
            $pending = AdmissionEnquiry::whereNotNull('follow_up_date')
                ->whereDate('follow_up_date', '<=', $today)
                ->whereNotIn('status', ['Admitted', 'Lost', 'Closed'])
                ->count();

            $statusTones = [
                'Pending' => 'warning', 'Followed-up' => 'info', 'Interested' => 'success',
                'Admitted' => 'success', 'Lost' => 'danger', 'Closed' => 'default',
            ];
            $funnel = AdmissionEnquiry::selectRaw('status, COUNT(*) as c')->groupBy('status')->orderByDesc('c')->get()
                ->map(fn($r) => [
                    'label' => $r->status ?: 'Unknown',
                    'count' => (int) $r->c,
                    'tone' => $statusTones[$r->status] ?? 'default',
                ])->all();

            $recent = AdmissionEnquiry::latest()->take(6)->get()
                ->map(fn($e) => [
                    'name' => $e->student_name ?: 'Enquiry',
                    'meta' => $e->class_name ?: '—',
                    'badge' => $e->status ?: 'New',
                    'tone' => $statusTones[$e->status] ?? 'default',
                ])->all();

            return [
                'kpis' => [
                    ['label' => 'Enquiries', 'value' => $total],
                    ['label' => 'Pending follow-up', 'value' => $pending, 'tone' => $pending > 0 ? 'warning' : 'default'],
                    ['label' => 'Admitted', 'value' => $admitted, 'tone' => 'success'],
                ],
                'funnel' => $funnel,
                'recent' => $recent,
            ];
        } catch (\Throwable $e) {
            return $this->fail('admissions', $e);
        }
    }

    private function assets(): array
    {
        try {
            $total = Asset::count();
            $cost = (float) Asset::sum('purchase_cost');
            $statusCounts = Asset::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $underMaint = (int) ($statusCounts['under_maintenance'] ?? 0);
            $retired = (int) ($statusCounts['retired'] ?? 0) + (int) ($statusCounts['disposed'] ?? 0);

            $catRows = AssetCategory::withCount('assets')->orderByDesc('assets_count')->take(6)->get()
                ->map(fn($c) => ['label' => $c->name, 'count' => (int) $c->assets_count])->all();

            $condCounts = Asset::selectRaw("COALESCE(NULLIF(TRIM(`condition`), ''), 'unknown') as cond, COUNT(*) as c")
                ->groupBy('cond')->pluck('c', 'cond');
            $condTone = ['new' => 'success', 'good' => 'success', 'fair' => 'info', 'poor' => 'warning', 'damaged' => 'danger'];
            $condRows = collect($condCounts)->map(fn($c, $k) => [
                'label' => ucfirst($k), 'count' => (int) $c, 'tone' => $condTone[$k] ?? 'default',
            ])->values()->all();

            $maintOverdue = 0;
            try {
                $maintOverdue = AssetMaintenanceSchedule::active()->whereDate('next_due_date', '<', Carbon::today())->count();
            } catch (\Throwable $e) { /* scope optional */ }

            return [
                'kpis' => [
                    ['label' => 'Total assets', 'value' => $total],
                    ['label' => 'Under repair', 'value' => $underMaint, 'tone' => $underMaint > 0 ? 'warning' : 'default'],
                    ['label' => 'Retired', 'value' => $retired],
                    ['label' => 'Total cost', 'value' => $this->money($cost, true)],
                ],
                'catRows' => $catRows,
                'condRows' => $condRows,
                'maintOverdue' => $maintOverdue,
            ];
        } catch (\Throwable $e) {
            return $this->fail('assets', $e);
        }
    }

    // =====================================================================
    // GENERIC CARDS — uniform shape { kpis, progress, list, alert }
    // =====================================================================

    private function accounts(): array
    {
        try {
            $today = Carbon::today();
            $ms = $today->copy()->startOfMonth();
            $me = $today->copy()->endOfMonth();
            $income = (float) Income::whereBetween('date', [$ms, $me])->sum('amount');
            $expense = (float) Expense::whereBetween('date', [$ms, $me])->sum('amount');
            $todayColl = (float) FeeDeposit::whereDate('payment_date', $today)->sum('amount');
            $cashBank = 0.0;
            try {
                $cashBank = (float) LedgerAccount::where(fn($q) => $q->where('is_bank_account', true)->orWhere('code', 'CASH'))->sum('current_balance');
            } catch (\Throwable $e) { /* gl optional */ }

            $vouchers = collect();
            try {
                $vouchers = JournalEntry::withCount('lines')->orderByDesc('voucher_date')->orderByDesc('id')->take(5)->get()
                    ->map(fn($v) => [
                        'name' => $v->voucher_no ?? ('Voucher #' . $v->id),
                        'meta' => optional($v->voucher_date)->format('d M') . ' · ' . ($v->lines_count ?? 0) . ' lines',
                    ])->all();
            } catch (\Throwable $e) { /* optional */ }

            return $this->generic(
                [
                    ['label' => 'Today', 'value' => $this->money($todayColl, true), 'tone' => 'success'],
                    ['label' => 'Income (MTD)', 'value' => $this->money($income, true)],
                    ['label' => 'Expense (MTD)', 'value' => $this->money($expense, true), 'tone' => 'warning'],
                    ['label' => 'Cash & Bank', 'value' => $this->money($cashBank, true), 'tone' => 'info'],
                ],
                null,
                $vouchers ? ['title' => 'Recent vouchers', 'rows' => $vouchers] : null
            );
        } catch (\Throwable $e) {
            return $this->fail('accounts', $e, true);
        }
    }

    private function inventory(): array
    {
        try {
            $items = InventoryItem::count();
            $low = InventoryItem::whereColumn('stock_quantity', '<=', 'minimum_stock_level')->where('minimum_stock_level', '>', 0)->count();
            $expired = InventoryItem::whereNotNull('expiry_date')->whereDate('expiry_date', '<', Carbon::today())->count();
            $suppliers = InventorySupplier::count();
            $value = (float) InventoryItem::selectRaw('SUM(stock_quantity * COALESCE(unit_price,0)) as v')->value('v');

            $lowRows = InventoryItem::whereColumn('stock_quantity', '<=', 'minimum_stock_level')
                ->where('minimum_stock_level', '>', 0)
                ->orderBy('stock_quantity')->take(6)->get(['name', 'stock_quantity', 'minimum_stock_level'])
                ->map(fn($i) => [
                    'name' => $i->name,
                    'meta' => "Qty {$i->stock_quantity} / min {$i->minimum_stock_level}",
                    'badge' => 'Low', 'tone' => 'danger',
                ])->all();

            return $this->generic(
                [
                    ['label' => 'Items', 'value' => $items],
                    ['label' => 'Low stock', 'value' => $low, 'tone' => $low > 0 ? 'danger' : 'default'],
                    ['label' => 'Expired', 'value' => $expired, 'tone' => $expired > 0 ? 'warning' : 'default'],
                    ['label' => 'Stock value', 'value' => $this->money($value, true)],
                ],
                null,
                $lowRows ? ['title' => 'Low-stock alerts', 'rows' => $lowRows] : null,
                $low > 0 ? ['tone' => 'warning', 'text' => "{$low} item(s) at or below minimum stock"] : null
            );
        } catch (\Throwable $e) {
            return $this->fail('inventory', $e, true);
        }
    }

    private function ptm(): array
    {
        try {
            $today = Carbon::today();
            $sid = $this->sessionId();
            $total = PtmMeeting::count();
            $upcoming = PtmMeeting::whereDate('meeting_date', '>=', $today)->whereNotIn('status', ['cancelled', 'completed'])->count();
            $completed = PtmMeeting::where('status', 'completed')->count();

            $invites = PtmInvitation::when($sid, fn($q) => $q->whereHas('meeting', fn($m) => $m->where('academic_session_id', $sid)))->count();
            $present = PtmInvitation::where('attendance_status', 'present')
                ->when($sid, fn($q) => $q->whereHas('meeting', fn($m) => $m->where('academic_session_id', $sid)))->count();

            $rows = PtmMeeting::whereDate('meeting_date', '>=', $today)->whereNotIn('status', ['cancelled'])
                ->withCount('invitations')->orderBy('meeting_date')->take(5)->get()
                ->map(fn($m) => [
                    'name' => $m->title ?? 'Meeting',
                    'meta' => optional($m->meeting_date)->format('d M') . ' · ' . ($m->invitations_count ?? 0) . ' invited',
                ])->all();

            return $this->generic(
                [
                    ['label' => 'Meetings', 'value' => $total],
                    ['label' => 'Upcoming', 'value' => $upcoming, 'tone' => 'info'],
                    ['label' => 'Completed', 'value' => $completed, 'tone' => 'success'],
                ],
                $invites > 0 ? ['label' => 'Attendance', 'pct' => $this->pct($present, $invites), 'tone' => 'success'] : null,
                $rows ? ['title' => 'Upcoming meetings', 'rows' => $rows] : null
            );
        } catch (\Throwable $e) {
            return $this->fail('ptm', $e, true);
        }
    }

    private function osm(): array
    {
        try {
            $activeSessions = OsmSession::whereIn('status', ['uploading', 'ready', 'evaluating', 'moderation'])->count();
            $totalSheets = OsmAnswerSheet::count();
            $pending = OsmAnswerSheet::whereIn('status', ['pending', 'assigned', 'evaluating'])->count();
            $evaluated = OsmAnswerSheet::whereIn('status', ['evaluated', 'moderation', 'finalized'])->count();

            return $this->generic(
                [
                    ['label' => 'Active sessions', 'value' => $activeSessions, 'tone' => 'info'],
                    ['label' => 'Answer sheets', 'value' => $totalSheets],
                    ['label' => 'Pending', 'value' => $pending, 'tone' => $pending > 0 ? 'warning' : 'default'],
                ],
                ['label' => 'Evaluation progress', 'pct' => $this->pct($evaluated, $totalSheets), 'tone' => 'success'],
                null
            );
        } catch (\Throwable $e) {
            return $this->fail('osm', $e, true);
        }
    }

    private function lessonPlan(): array
    {
        try {
            $today = Carbon::today();
            $total = LessonPlan::count();
            $pending = LessonPlan::whereIn('status', ['pending_hod', 'pending_principal'])->count();
            $approved = LessonPlan::where('status', 'approved')->count();
            $thisWeek = LessonPlan::whereDate('week_start_date', '<=', $today)->whereDate('week_end_date', '>=', $today)->count();

            $rows = LessonPlan::with(['schoolClass', 'subject'])->orderByDesc('updated_at')->take(5)->get()
                ->map(fn($p) => [
                    'name' => $p->subject?->name ?? 'Plan',
                    'meta' => ($p->schoolClass?->name ?? '—') . ' · ' . str_replace('_', ' ', (string) $p->status),
                ])->all();

            return $this->generic(
                [
                    ['label' => 'Total plans', 'value' => $total],
                    ['label' => 'Pending', 'value' => $pending, 'tone' => $pending > 0 ? 'warning' : 'default'],
                    ['label' => 'Approved', 'value' => $approved, 'tone' => 'success'],
                    ['label' => 'This week', 'value' => $thisWeek, 'tone' => 'info'],
                ],
                ['label' => 'Approved share', 'pct' => $this->pct($approved, $total), 'tone' => 'success'],
                $rows ? ['title' => 'Recent plans', 'rows' => $rows] : null
            );
        } catch (\Throwable $e) {
            return $this->fail('lesson_plan', $e, true);
        }
    }

    private function studyCenter(): array
    {
        try {
            $today = Carbon::today();
            $materials = StudyMaterial::count();
            $homework = Homework::where(fn($q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $today))->count();
            $live = LiveClass::where('status', 'scheduled')->count();

            $rows = LiveClass::with(['schoolClass', 'subject'])->whereIn('status', ['scheduled', 'live'])
                ->orderBy('start_time')->take(5)->get()
                ->map(fn($c) => [
                    'name' => $c->title ?? ($c->subject?->name ?? 'Live class'),
                    'meta' => optional($c->start_time)->format('d M, h:i A') ?? '—',
                ])->all();

            return $this->generic(
                [
                    ['label' => 'Materials', 'value' => $materials],
                    ['label' => 'Active homework', 'value' => $homework, 'tone' => 'info'],
                    ['label' => 'Live classes', 'value' => $live, 'tone' => 'success'],
                ],
                null,
                $rows ? ['title' => 'Upcoming live classes', 'rows' => $rows] : null
            );
        } catch (\Throwable $e) {
            return $this->fail('study_center', $e, true);
        }
    }

    private function hostel(): array
    {
        try {
            $hostels = Hostel::count();
            $rooms = HostelRoom::count();
            $capacity = (int) HostelRoom::sum('capacity');
            $occupied = HostelAllocation::count();
            $available = max(0, $capacity - $occupied);

            return $this->generic(
                [
                    ['label' => 'Hostels', 'value' => $hostels],
                    ['label' => 'Rooms', 'value' => $rooms],
                    ['label' => 'Occupied', 'value' => $occupied, 'tone' => 'info'],
                    ['label' => 'Available', 'value' => $available, 'tone' => 'success'],
                ],
                $capacity > 0 ? ['label' => 'Occupancy', 'pct' => $this->pct($occupied, $capacity), 'tone' => 'info'] : null,
                null
            );
        } catch (\Throwable $e) {
            return $this->fail('hostel', $e, true);
        }
    }

    private function cbc(): array
    {
        try {
            return $this->generic([
                ['label' => 'Strands', 'value' => CbcStrand::count()],
                ['label' => 'Competencies', 'value' => CbcCompetency::count()],
                ['label' => 'Assessments', 'value' => CbcAssessment::count(), 'tone' => 'info'],
            ], null, null);
        } catch (\Throwable $e) {
            return $this->fail('cbc', $e, true);
        }
    }

    // =====================================================================
    // Shapers
    // =====================================================================

    private function generic(array $kpis, ?array $progress = null, ?array $list = null, ?array $alert = null): array
    {
        return ['kpis' => $kpis, 'progress' => $progress, 'list' => $list, 'alert' => $alert];
    }

    private function fail(string $key, \Throwable $e, bool $generic = false): array
    {
        Log::warning("Executive Pro X card [{$key}] failed.", ['error' => $e->getMessage()]);
        if ($generic) {
            return $this->generic([['label' => 'Status', 'value' => '—']]);
        }
        return ['kpis' => [['label' => 'Status', 'value' => '—']], 'error' => true];
    }
}

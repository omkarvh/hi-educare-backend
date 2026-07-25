<?php

declare(strict_types=1);

namespace App\Apps\Tools\Student360\Services;

use App\Apps\Tools\Student360\Models\AppsStudent360Note;
use App\Models\AcademicSession;
use App\Models\ExamMark;
use App\Models\GeneratedDocument;
use App\Models\LibraryIssue;
use App\Models\PtmInvitation;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentCocurricularGrade;
use App\Models\StudentCompetencyScore;
use Illuminate\Support\Collection;

/**
 * Student360Service — read-model assembly for the unified profile.
 *
 * P1 covers the LIFETIME / continuous panels. These are deliberately NOT
 * session-scoped: fees are a running ledger (dues carry forward), and wallet,
 * documents and behaviour records are person-level. Per-session academic
 * panels (marks, attendance) arrive in P2 via dedicated resolvers.
 *
 * Everything here READS core tables only (BaseTool contract).
 */
class Student360Service
{
    /**
     * The lifetime fee ledger — the full running picture across every year.
     *
     * Returns:
     *   summary  => assigned / discount / paid / due totals (all-time)
     *   groups   => the StudentFee rows (per fee group) with items + deposits
     *   payments => every deposit, flattened across groups, newest first
     *
     * Note: `deposits` is soft-deleted-aware, so reverted receipts are
     * naturally excluded from the payment history.
     */
    public function feeLedger(Student $student): array
    {
        $student->loadMissing([
            'studentFees.feeGroup',
            'studentFees.items' => fn ($q) => $q->orderBy('due_date'),
            'studentFees.items.feeType',
            'studentFees.deposits.collectedBy',
        ]);

        $fees = $student->studentFees;

        $summary = [
            'assigned' => (float) $fees->sum('total_amount'),
            'discount' => (float) $fees->sum('discount_amount'),
            'paid'     => (float) $fees->sum('paid_amount'),
            'due'      => (float) $fees->sum('due_amount'),
        ];

        $payments = $fees
            ->flatMap(fn ($group) => $group->deposits)
            ->sortByDesc(fn ($deposit) => optional($deposit->payment_date)->timestamp ?? 0)
            ->values();

        return [
            'summary'  => $summary,
            'groups'   => $fees,
            'payments' => $payments,
        ];
    }

    /**
     * Wallet balance + recent transactions (latest first; relation is
     * already ->latest()-ordered).
     */
    public function wallet(Student $student): array
    {
        return [
            'balance'      => (float) ($student->wallet_balance ?? 0),
            'transactions' => $student->walletTransactions()->limit(50)->get(),
        ];
    }

    /**
     * All uploaded documents for the student, newest first.
     */
    public function documents(Student $student): Collection
    {
        return $student->documents()->latest()->get();
    }

    /**
     * Behaviour records / notes across all sessions, newest first.
     */
    public function notes(Student $student): Collection
    {
        return $student->behaviorRecords()
            ->with(['staff.user', 'academicSession'])
            ->orderByDesc('record_date')
            ->get();
    }

    /**
     * App-owned staff observations for this student (newest first). This is
     * the tool's own data (apps_student360_notes), distinct from the core
     * behaviour records returned by {@see notes()}.
     */
    public function appNotes(Student $student): Collection
    {
        return AppsStudent360Note::where('student_id', $student->id)
            ->with('author')
            ->latest()
            ->get();
    }

    // ---------------------------------------------------------------------
    // P2 — per-session academic resolvers (governed by the year switcher)
    // ---------------------------------------------------------------------

    /**
     * Marks for a specific academic session, grouped by exam.
     *
     * Session is reached through the join path
     * `exam_marks → exam_mark_distributions → exams.academic_session_id`
     * (exam marks carry no session column of their own).
     *
     * @return Collection<int, array{exam: \App\Models\Exam|null, rows: Collection}>
     */
    public function marks(Student $student, int $sessionId): Collection
    {
        $marks = ExamMark::where('student_id', $student->id)
            ->whereHas('distribution.exam', fn ($q) => $q->where('academic_session_id', $sessionId))
            ->with(['distribution.exam', 'distribution.subject', 'distribution.examType'])
            ->get();

        return $marks
            ->groupBy(fn ($m) => optional(optional($m->distribution)->exam)->id)
            ->map(function ($examMarks) {
                $exam = optional($examMarks->first()->distribution)->exam;

                $rows = $examMarks->map(fn ($m) => [
                    'subject'  => optional(optional($m->distribution)->subject)->name ?? '—',
                    'type'     => optional(optional($m->distribution)->examType)->name,
                    'obtained' => $m->marks_obtained,
                    'max'      => optional($m->distribution)->max_marks,
                    'passing'  => optional($m->distribution)->passing_marks,
                    'absent'   => strtolower((string) $m->attendance_status) === 'absent',
                ])->sortBy('subject')->values();

                return ['exam' => $exam, 'rows' => $rows];
            })
            ->values();
    }

    /**
     * Attendance summary for a specific session, resolved by the date range
     * (attendance rows carry no session column — they are keyed by date).
     *
     * Returns ['available' => false] when the session has no date range to
     * resolve against.
     */
    public function attendance(Student $student, AcademicSession $session): array
    {
        if (! $session->start_date || ! $session->end_date) {
            return ['available' => false];
        }

        $records = StudentAttendance::where('student_id', $student->id)
            ->whereBetween('attendance_date', [
                $session->start_date->copy()->startOfDay(),
                $session->end_date->copy()->endOfDay(),
            ])
            ->get();

        $total   = $records->count();
        $present = $records->where('status', 'Present')->count();

        $byMonth = $records
            ->sortBy(fn ($r) => optional($r->attendance_date)->timestamp ?? 0)
            ->groupBy(fn ($r) => optional($r->attendance_date)->format('M Y') ?? '—')
            ->map(function ($rows) {
                $t = $rows->count();
                $p = $rows->where('status', 'Present')->count();
                return [
                    'total'   => $t,
                    'present' => $p,
                    'pct'     => $t > 0 ? (int) round($p / $t * 100) : 0,
                ];
            });

        return [
            'available' => true,
            'total'     => $total,
            'present'   => $present,
            'absent'    => $records->where('status', 'Absent')->count(),
            'late'      => $records->where('status', 'Late')->count(),
            'half'      => $records->where('status', 'Half Day')->count(),
            'pct'       => $total > 0 ? (int) round($present / $total * 100) : 0,
            'by_month'  => $byMonth,
        ];
    }

    // ---------------------------------------------------------------------
    // P4 — full lifecycle coverage (person-level, mostly session-agnostic)
    // ---------------------------------------------------------------------

    /**
     * Everything else a student accumulates: logistics, health, personal/family,
     * extended academics, and cross-module engagement records.
     *
     * All scoped by the (already tenant-scoped) student_id, so no row can leak
     * across schools. Lists are capped to keep the profile light.
     */
    public function lifecycle(Student $student): array
    {
        $student->loadMissing([
            'transportAssignment.route', 'transportAssignment.stop',
            'hostelAllocation.hostelRoom.hostel',
            'healthProfile',
            'healthCheckups',
            'vaccinations',
            'category', 'studentHouse',
            'customFieldValues.customField',
            'electiveSubjects',
            'cbcTrack.track',
            'siblings',
        ]);

        return [
            // ── Logistics ──
            'transport' => $student->transportAssignment,
            'hostel'    => $student->hostelAllocation,

            // ── Health ──
            'health' => [
                'profile'      => $student->healthProfile,
                'checkups'     => $student->healthCheckups,      // already date-desc ordered on the relation
                'vaccinations' => $student->vaccinations,        // already date-desc ordered on the relation
            ],

            // ── Personal & family ──
            'personal' => [
                'category' => $student->category,
                'house'    => $student->studentHouse,
                'siblings' => $student->siblings,
                'custom'   => $student->customFieldValues,
            ],

            // ── Extended academics ──
            'academics' => [
                'electives'    => $student->electiveSubjects,
                'cbc'          => $student->cbcTrack,
                'cocurricular' => StudentCocurricularGrade::where('student_id', $student->id)
                    ->with(['cocurricularArea', 'exam'])->latest()->limit(30)->get(),
                'competency'   => StudentCompetencyScore::where('student_id', $student->id)
                    ->with('competency')->latest()->limit(30)->get(),
                'marksheets'   => $student->uploadedMarksheets()->with('exam')->latest()->get(),
                // System-generated report cards archived as GeneratedDocument
                // (document_type prefixed "Report Card —"). Printable via the
                // shared s360.certificate.print route.
                'generated_marksheets' => GeneratedDocument::where('student_id', $student->id)
                    ->where('document_type', 'like', 'Report Card%')
                    ->latest()->limit(30)->get(),
                'homework'     => $student->homeworkSubmissions()->count(),
            ],

            // ── Cross-module engagement ──
            'modules' => [
                'ptm' => PtmInvitation::where('student_id', $student->id)
                    ->with('meeting')->latest()->limit(30)->get(),
                'certificates' => GeneratedDocument::where('student_id', $student->id)
                    ->where('document_type', 'not like', 'Report Card%')
                    ->with('certificate')->latest()->limit(30)->get(),
                'library' => LibraryIssue::where('member_type', Student::class)
                    ->where('member_id', $student->id)->with('book')->latest('issue_date')->limit(30)->get(),
            ],
        ];
    }
}

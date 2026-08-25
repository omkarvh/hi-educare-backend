<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\LessonPlanTopic;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Subject;
use App\Support\AcademicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Syllabus-completion reporting: aggregates post-week topic coverage into
 * completion % by class / subject / teacher (and per plan), with chronic
 * non-coverage flags. Teachers are scoped to their own plans. PDF export.
 */
class LessonPlanReportController extends Controller
{
    /** Completion below this (with enough data) flags chronic non-coverage. */
    private const CHRONIC_THRESHOLD = 60;
    private const CHRONIC_MIN_TOPICS = 4;

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    public function index(Request $request): View
    {
        $report = $this->buildReport($request);

        $staff = $this->restrictedStaff();
        // orderedByLevel(): the school's own saved class order (Academics -> Classes
        // -> Reorder), falling back to the name heuristic. Ordering by id only LOOKED
        // correct because ids happened to match academic order on seeded data; it
        // breaks the moment a class is added late or dragged. See
        // docs/class-ordering-consistency-plan.md.
        $classes  = SchoolClass::orderedByLevel()->get(['id', 'name']);

        // Subjects are scoped to the chosen class so the picker is unambiguous;
        // with no class selected we list all subjects.
        $classId = $request->integer('class_id') ?: null;
        $subjects = Subject::when($classId, fn ($q) => $q->whereHas(
                'schoolClasses', fn ($x) => $x->where('school_class_id', $classId)
            ))
            ->orderBy('name')->get(['id', 'name']);

        $teachers = $staff ? collect() : Staff::with('user')->get();

        return view('school.lesson-plans.reports.index', $report + compact('classes', 'subjects', 'teachers'));
    }

    public function pdf(Request $request)
    {
        $report = $this->buildReport($request);
        $school = Auth::user()->school ?? \App\Models\School::find(Auth::user()->school_id);

        $pdf = Pdf::loadView('school.lesson-plans.reports.pdf', $report + compact('school'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('Syllabus_Completion_' . now()->format('Ymd_His') . '.pdf');
    }

    // ------------------------------------------------------------------

    /** @return array<string,mixed> */
    private function buildReport(Request $request): array
    {
        $sessionId = AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;

        $staff = $this->restrictedStaff();

        $filters = [
            'class_id'   => $request->integer('class_id') ?: null,
            'subject_id' => $request->integer('subject_id') ?: null,
            'staff_id'   => $staff ? $staff->id : ($request->integer('staff_id') ?: null),
            'from'       => $request->date('from'),
            'to'         => $request->date('to'),
        ];

        $topics = LessonPlanTopic::query()
            ->with(['lessonPlan.schoolClass', 'lessonPlan.subject', 'lessonPlan.staff.user'])
            ->whereHas('lessonPlan', function ($q) use ($filters, $sessionId) {
                $q->whereNotIn('status', ['draft', 'rejected'])
                    ->whereDate('week_start_date', '<=', now())
                    ->when($sessionId, fn ($x) => $x->where('academic_session_id', $sessionId))
                    ->when($filters['class_id'], fn ($x) => $x->where('school_class_id', $filters['class_id']))
                    ->when($filters['subject_id'], fn ($x) => $x->where('subject_id', $filters['subject_id']))
                    ->when($filters['staff_id'], fn ($x) => $x->where('staff_id', $filters['staff_id']))
                    ->when($filters['from'], fn ($x) => $x->whereDate('week_start_date', '>=', $filters['from']))
                    ->when($filters['to'], fn ($x) => $x->whereDate('week_end_date', '<=', $filters['to']));
            })
            ->get();

        $overall = $this->stats($topics);

        $byClass = $this->groupStats($topics, fn ($t) => optional($t->lessonPlan->schoolClass)->name ?? '—');
        $bySubject = $this->groupStats($topics, fn ($t) => optional($t->lessonPlan->subject)->name ?? '—');
        $byTeacher = $this->groupStats($topics, fn ($t) => optional(optional($t->lessonPlan->staff)->user)->name ?? '—');

        // Per-plan rows for the detail table.
        $planRows = $topics->groupBy('lesson_plan_id')->map(function (Collection $group) {
            $plan = $group->first()->lessonPlan;
            return [
                'title'   => $plan->title,
                'class'   => optional($plan->schoolClass)->name . (optional($plan->section)->name ? '/' . $plan->section->name : ''),
                'subject' => optional($plan->subject)->name,
                'teacher' => optional(optional($plan->staff)->user)->name,
                'week'    => $plan->week_start_date?->format('d M') . ' – ' . $plan->week_end_date?->format('d M'),
                'stats'   => $this->stats($group),
            ];
        })->sortBy('stats.pct')->values();

        // Chronic non-coverage: teacher groups below threshold with enough data.
        $chronic = $byTeacher->filter(
            fn ($s) => $s['total'] >= self::CHRONIC_MIN_TOPICS && $s['pct'] < self::CHRONIC_THRESHOLD
        );

        return [
            'filters'   => $filters,
            'overall'   => $overall,
            'byClass'   => $byClass,
            'bySubject' => $bySubject,
            'byTeacher' => $byTeacher,
            'planRows'  => $planRows,
            'chronic'   => $chronic,
            'isTeacher' => (bool) $staff,
            'threshold' => self::CHRONIC_THRESHOLD,
        ];
    }

    /**
     * Completion stats for a topic collection. Covered = 1, Partial = 0.5;
     * pending counts against completion (the week has ended).
     *
     * @return array{total:int,covered:int,partial:int,not:int,pending:int,pct:int}
     */
    private function stats(Collection $topics): array
    {
        $total = $topics->count();
        $covered = $topics->where('coverage_status', 'covered')->count();
        $partial = $topics->where('coverage_status', 'partial')->count();
        $not = $topics->where('coverage_status', 'not_covered')->count();
        $pending = $topics->where('coverage_status', 'pending')->count();

        return [
            'total'   => $total,
            'covered' => $covered,
            'partial' => $partial,
            'not'     => $not,
            'pending' => $pending,
            'pct'     => $total > 0 ? (int) round(($covered + 0.5 * $partial) / $total * 100) : 0,
        ];
    }

    /** Group topics by a key callback, returning per-group stats sorted by completion. */
    private function groupStats(Collection $topics, callable $keyBy): Collection
    {
        return $topics->groupBy($keyBy)
            ->map(fn (Collection $g) => $this->stats($g))
            ->sortByDesc('pct');
    }
}

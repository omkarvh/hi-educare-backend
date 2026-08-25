<?php

declare(strict_types=1);

namespace App\Services\Parent;

use App\Models\ExamResultPublication;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\PtmInvitation;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFeeItem;
use App\Models\Survey\SurveyInvitation;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Composes the parent app's "Today" screen: three bands, ordered by urgency.
 *
 * WHY THE BANDS LIVE HERE AND NOT IN THE APP
 * ------------------------------------------
 * "Which of these twelve things actually needs the parent?" is a product rule, and
 * a product rule implemented twice drifts. (The app already learned this the hard
 * way: its grid and its search were two hand-kept lists that disagreed about six
 * features.) The app renders what it is given, in the order it is given.
 *
 * THE THREE BANDS
 *   needs_you      — has a deadline or wants a response. Carries an action verb.
 *   today          — state, not events: attendance, the current period. Chips.
 *   new_this_week  — chronological. The only band that behaves like a feed.
 *
 * CONTRACT SLOTS
 * `moment` and `from_school` are always present and always empty for now. They are
 * frozen here on purpose so the Engagement module (Tier 1: birthday cards, festival
 * greetings, school banners) can fill them later with NO app release — see
 * docs/gaps/parent-app-home-navigation-plan.md §5.
 *
 * ENTITLEMENT
 * Every band respects the capability map. A school that has not bought Homework
 * must not receive homework cards, or tapping one would 403 with its own
 * subscription wording — the bug this app has just been cleaned of.
 */
class TodayService
{
    /** Maximum cards per band. Beyond this the app links into the owning module. */
    private const CAP_NEEDS_YOU = 5;
    private const CAP_NEW_THIS_WEEK = 8;

    /** A homework due this many days out is already "needs you". */
    private const HOMEWORK_HORIZON_DAYS = 2;

    /** A fee becomes "needs you" this far before its due date. */
    private const FEE_HORIZON_DAYS = 7;

    /** How far back "recent" reaches for high-priority notices. */
    private const NOTICE_URGENT_DAYS = 7;

    /**
     * Fallback window for "New this week" when the last 7 days are empty, so the
     * home screen is never blank while any recent-ish content exists.
     */
    private const FEED_FALLBACK_DAYS = 120;

    public function build(Student $student, User $user): array
    {
        $school = $student->school;

        // The parent's "today" is the school's today, not the server's. Getting this
        // wrong is what made the daily account summary report all zeros at 02:00.
        $tz = $school->timezone ?: config('app.timezone');
        $now = Carbon::now($tz);

        $needsYou = $this->sortByUrgency($this->needsYou($student, $user, $now))
            ->take(self::CAP_NEEDS_YOU)
            ->values();

        return [
            // Always present, always null for now — Tier 1 fills it. See class docblock.
            'moment' => null,

            'needs_you' => $needsYou->all(),
            'today' => $this->todayState($student, $now),

            // Always present, always empty for now — Tier 1 fills it.
            'from_school' => [],

            'new_this_week' => $this->newThisWeek($student, $now)
                ->take(self::CAP_NEW_THIS_WEEK)
                ->values()
                ->all(),

            'generated_at' => $now->toIso8601String(),
            'timezone' => $tz,
        ];
    }

    // ─────────────────────────────────────────────────────────── band 1

    private function needsYou(Student $student, User $user, Carbon $now): Collection
    {
        return collect()
            ->concat($this->feeCards($student, $now))
            ->concat($this->homeworkCards($student, $now))
            ->concat($this->surveyCards($student, $user))
            ->concat($this->ptmCards($student, $now))
            ->concat($this->urgentNoticeCards($student, $now));
    }

    private function feeCards(Student $student, Carbon $now): Collection
    {
        // student_fees has no due date — it lives on student_fee_items. Anything
        // still owed is grouped into ONE card; five separate fee cards would bury
        // every other kind of task.
        $outstanding = StudentFeeItem::query()
            ->whereHas('studentFee', fn ($q) => $q->where('student_id', $student->id))
            ->where('due_amount', '>', 0)
            ->orderBy('due_date')
            ->get(['id', 'due_date', 'due_amount']);

        if ($outstanding->isEmpty()) {
            return collect();
        }

        $total = (float) $outstanding->sum('due_amount');
        $earliest = $outstanding->first()->due_date
            ? Carbon::parse($outstanding->first()->due_date, $now->timezone)
            : null;

        $overdue = $earliest && $earliest->isBefore($now->copy()->startOfDay());

        // Not yet due and not due soon: it belongs on the Fees screen, not here.
        if ($earliest && !$overdue && $earliest->diffInDays($now) > self::FEE_HORIZON_DAYS) {
            return collect();
        }

        $symbol = $student->school->currency_symbol ?? '';

        return collect([[
            'type' => 'fee_due',
            'severity' => $overdue ? 'critical' : 'warning',
            'title' => $overdue
                ? 'Fees overdue — ' . $symbol . number_format($total, 0)
                : 'Fees due — ' . $symbol . number_format($total, 0),
            'subtitle' => $earliest
                ? ($overdue ? 'Was due ' : 'Due ') . $earliest->isoFormat('D MMM')
                : 'No due date set',
            'action' => 'pay',
            'action_label' => 'Pay',
            'route' => '/dashboard/fees',
            'due_at' => optional($earliest)->toIso8601String(),
        ]]);
    }

    private function homeworkCards(Student $student, Carbon $now): Collection
    {
        if (!$this->visible($student, 'homework')) {
            return collect();
        }

        $sectionId = $student->currentSession?->section_id;
        if (!$sectionId) {
            return collect();
        }

        return Homework::query()
            ->where('section_id', $sectionId)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [
                $now->copy()->startOfDay(),
                $now->copy()->addDays(self::HOMEWORK_HORIZON_DAYS)->endOfDay(),
            ])
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id))
            ->with('subject:id,name')
            ->orderBy('due_date')
            ->limit(self::CAP_NEEDS_YOU)
            ->get()
            ->map(function (Homework $hw) use ($now) {
                $due = Carbon::parse($hw->due_date, $now->timezone);
                $isToday = $due->isSameDay($now);
                $meta = trim(
                    (optional($hw->subject)->name ? $hw->subject->name . ' · ' : '')
                    . ($isToday ? 'Due today' : 'Due ' . $due->isoFormat('ddd D MMM'))
                );

                return [
                    'type' => 'homework_due',
                    'severity' => $isToday ? 'critical' : 'warning',
                    'title' => $hw->title,
                    'subtitle' => $meta,
                    'action' => 'open',
                    'action_label' => 'Open',
                    'route' => '/dashboard/homework',
                    'due_at' => $due->toIso8601String(),
                    // P3: lets the app preview it in a bottom sheet without leaving Today.
                    'preview' => $this->homeworkPreview($hw, $meta),
                ];
            });
    }

    private function surveyCards(Student $student, User $user): Collection
    {
        if (!$this->visible($student, 'survey')) {
            return collect();
        }

        // Survey invitations belong to the parent USER, not to a child — a guardian
        // with two children still answers once. See RespondsToSurveys.
        return SurveyInvitation::query()
            ->where('user_id', $user->id)
            ->whereNull('responded_at')
            ->whereHas('survey', fn ($q) => $q->live())
            ->with('survey:id,title')
            ->limit(self::CAP_NEEDS_YOU)
            ->get()
            ->map(fn (SurveyInvitation $inv) => [
                'type' => 'survey_pending',
                'severity' => 'warning',
                'title' => optional($inv->survey)->title ?? 'A form needs your response',
                'subtitle' => 'Waiting for your reply',
                'action' => 'reply',
                'action_label' => 'Reply',
                'route' => '/dashboard/surveys',
                'due_at' => null,
            ]);
    }

    private function ptmCards(Student $student, Carbon $now): Collection
    {
        if (!$this->visible($student, 'ptm')) {
            return collect();
        }

        return PtmInvitation::query()
            ->where('student_id', $student->id)
            ->where('attendance_status', 'pending')
            ->whereNotNull('slot_time')
            ->where('slot_time', '>=', $now)
            ->with('ptmMeeting:id,title')
            ->orderBy('slot_time')
            ->limit(2)
            ->get()
            ->map(function (PtmInvitation $inv) use ($now) {
                $slot = Carbon::parse($inv->slot_time, $now->timezone);

                return [
                    'type' => 'ptm_unconfirmed',
                    'severity' => 'warning',
                    'title' => optional($inv->ptmMeeting)->title ?? 'Parent-teacher meeting',
                    'subtitle' => 'Your slot: ' . $slot->isoFormat('ddd D MMM, h:mm a'),
                    'action' => 'acknowledge',
                    'action_label' => 'Confirm',
                    'route' => '/dashboard/ptm',
                    'due_at' => $slot->toIso8601String(),
                ];
            });
    }

    private function urgentNoticeCards(Student $student, Carbon $now): Collection
    {
        // NOTE: there is no per-user read state for notices anywhere in the schema,
        // so "unread" is not expressible. Recency is the honest proxy — say "New"
        // in the UI, never "Unread".
        return $this->noticeQuery($student, $now)
            ->whereIn('priority', ['high', 'urgent'])
            ->where('published_at', '>=', $now->copy()->subDays(self::NOTICE_URGENT_DAYS))
            ->orderByDesc('published_at')
            ->limit(2)
            ->get()
            ->map(fn (Notice $notice) => [
                'type' => 'notice_urgent',
                'severity' => $notice->priority === 'urgent' ? 'critical' : 'warning',
                'title' => $notice->title,
                'subtitle' => ucfirst((string) $notice->priority) . ' notice · '
                    . optional($notice->published_at)->isoFormat('D MMM'),
                'action' => 'open',
                'action_label' => 'Read',
                'route' => '/dashboard/notices',
                'due_at' => null,
                // P3: read the whole notice in a bottom sheet without leaving Today.
                'preview' => $this->noticePreview($notice),
            ]);
    }

    // ─────────────────────────────────────────────────────────── band 2

    /**
     * State the parent glances at, not tasks. Rendered as chips.
     */
    private function todayState(Student $student, Carbon $now): array
    {
        return [
            'attendance' => $this->attendanceChip($student, $now),
            'current_period' => $this->currentPeriod($student, $now),
        ];
    }

    private function attendanceChip(Student $student, Carbon $now): ?array
    {
        $record = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $now->toDateString())
            ->first();

        if (!$record) {
            return ['status' => 'not_marked', 'label' => 'Not marked yet', 'tone' => 'neutral'];
        }

        $status = (string) $record->status;
        $tone = match (strtolower($status)) {
            'present' => 'good',
            'absent' => 'bad',
            default => 'neutral',
        };

        $label = $status;
        if ($record->punch_in_time) {
            $label .= ' · ' . Carbon::parse($record->punch_in_time, $now->timezone)->isoFormat('h:mm a');
        }

        return ['status' => strtolower($status), 'label' => $label, 'tone' => $tone];
    }

    private function currentPeriod(Student $student, Carbon $now): ?array
    {
        $sectionId = $student->currentSession?->section_id;
        if (!$sectionId) {
            return null;
        }

        // TimeSlot::teaching() excludes recess and lunch — "Now: Lunch Break" is not
        // information anybody opened the app for.
        $slot = TimeSlot::query()
            ->teaching()
            ->whereTime('start_time', '<=', $now->format('H:i:s'))
            ->whereTime('end_time', '>=', $now->format('H:i:s'))
            ->first();

        if (!$slot) {
            return null;
        }

        $entry = Timetable::query()
            ->where('section_id', $sectionId)
            ->where('time_slot_id', $slot->id)
            // day_of_week stores full weekday names ("Monday"), which is exactly what
            // format('l') produces.
            ->where('day_of_week', $now->format('l'))
            // The relation is teacher(), and Staff carries no name column — the name
            // lives on its User. Same chain the parent timetable screen uses.
            ->with(['subject:id,name', 'teacher.user:id,name'])
            ->first();

        if (!$entry) {
            return null;
        }

        return [
            'subject' => optional($entry->subject)->name,
            'teacher' => optional(optional($entry->teacher)->user)->name,
            'slot' => $slot->name,
            'ends_at' => $slot->end_time,
        ];
    }

    // ─────────────────────────────────────────────────────────── band 3

    private function newThisWeek(Student $student, Carbon $now): Collection
    {
        // Deliberately NOT upcoming events. Everything in this band is something that
        // already happened, sorted newest first; an event six days out would sort
        // above yesterday's notice and make the ordering meaningless. Upcoming events
        // are a different idea and need their own treatment.
        // Gallery is deliberately excluded from Today — it belongs on the Gallery
        // screen, not in the "what needs my attention this week" feed.
        $feed = fn (Carbon $since) => collect()
            ->concat($this->recentNotices($student, $since, $now))
            ->concat($this->recentHomework($student, $since))
            ->concat($this->recentResults($student, $since))
            ->sortByDesc('at')
            ->values();

        $thisWeek = $feed($now->copy()->subDays(7));
        if ($thisWeek->isNotEmpty()) {
            return $thisWeek;
        }

        // Nothing this week. A blank band makes the home screen look dead, so fall
        // back to the most recent activity within a wider window — a school that
        // posts monthly still gets a populated home. "New this week" is a soft
        // label, not a promise; showing last month's notice beats showing nothing.
        return $feed($now->copy()->subDays(self::FEED_FALLBACK_DAYS));
    }

    private function recentNotices(Student $student, Carbon $since, Carbon $now): Collection
    {
        return $this->noticeQuery($student, $now)
            ->where('published_at', '>=', $since)
            ->orderByDesc('published_at')
            ->limit(5)
            ->get()
            ->map(fn (Notice $n) => [
                'type' => 'notice',
                'title' => $n->title,
                'subtitle' => 'Notice',
                'route' => '/dashboard/notices',
                'at' => optional($n->published_at)->toIso8601String(),
                'preview' => $this->noticePreview($n),
            ]);
    }

    private function recentHomework(Student $student, Carbon $since): Collection
    {
        if (!$this->visible($student, 'homework')) {
            return collect();
        }

        $sectionId = $student->currentSession?->section_id;
        if (!$sectionId) {
            return collect();
        }

        return Homework::query()
            ->where('section_id', $sectionId)
            ->where('created_at', '>=', $since)
            ->with('subject:id,name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Homework $hw) => [
                'type' => 'homework',
                'title' => $hw->title,
                'subtitle' => trim('Homework' . (optional($hw->subject)->name ? ' · ' . $hw->subject->name : '')),
                'route' => '/dashboard/homework',
                'at' => optional($hw->created_at)->toIso8601String(),
                'preview' => $this->homeworkPreview(
                    $hw,
                    trim('Homework' . (optional($hw->subject)->name ? ' · ' . $hw->subject->name : ''))
                ),
            ]);
    }

    private function recentResults(Student $student, Carbon $since): Collection
    {
        $session = $student->currentSession;
        if (!$session) {
            return collect();
        }

        return ExamResultPublication::query()
            ->where('is_published', true)
            ->where('published_at', '>=', $since)
            ->where('school_class_id', $session->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $session->section_id))
            ->with('exam:id,name')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (ExamResultPublication $pub) => [
                'type' => 'result',
                'title' => (optional($pub->exam)->name ?? 'Exam') . ' result published',
                'subtitle' => 'Results',
                'route' => '/dashboard/exams',
                'at' => optional($pub->published_at)->toIso8601String(),
            ]);
    }


    // ─────────────────────────────────────────────────────────── helpers

    /**
     * Notices addressed to this child: school-wide, all parents, or their class.
     * Mirrors the scoping the parent dashboard already uses.
     */
    private function noticeQuery(Student $student, Carbon $now)
    {
        $classId = $student->currentSession?->school_class_id;

        return Notice::query()
            ->whereNotNull('published_at')
            // published_at can be set in the future to schedule a notice, so an
            // upper bound is required — without it a notice the school has not
            // released yet would appear on the parent's home screen. Same rule
            // NoticeController::popup() applies.
            ->where('published_at', '<=', $now)
            ->where(function ($q) use ($classId) {
                $q->whereIn('recipient_type', ['all', 'parents'])
                    ->orWhere(fn ($sub) => $sub->where('recipient_type', 'class')
                        ->where('noticable_id', $classId));
            });
    }

    /**
     * Compact preview payload for a notice, so the app can render the whole
     * notice in a bottom sheet (P3) without a second call or a screen change.
     * `body_html` is the same HTML the notice detail screen renders.
     */
    private function noticePreview(Notice $notice): array
    {
        return [
            'kind' => 'notice',
            'title' => $notice->title,
            'meta' => ucfirst((string) $notice->priority) . ' notice · '
                . optional($notice->published_at)->isoFormat('D MMM YYYY'),
            'body_html' => (string) $notice->content,
        ];
    }

    /**
     * Compact preview payload for a homework. `description` is plain text, so it
     * is sent as `body` (not `body_html`); the attachment stays on the Homework
     * screen — the sheet only flags that there is one.
     */
    private function homeworkPreview(Homework $hw, string $meta): array
    {
        return [
            'kind' => 'homework',
            'title' => $hw->title,
            'meta' => $meta,
            'body' => (string) ($hw->description ?? ''),
            'has_attachment' => ! empty($hw->file_path),
        ];
    }

    /**
     * Entitlement + the school's per-audience choice, resolved by the model so this
     * service never re-implements the rule.
     */
    private function visible(Student $student, string $moduleKey): bool
    {
        return $student->school->isParentFeatureVisible($moduleKey);
    }

    /**
     * The ordering rule: overdue first, then soonest deadline, then everything
     * undated. Public so it can be asserted directly — the rule is the product,
     * and it must not depend on whatever happens to be in the database.
     */
    public function sortByUrgency(Collection $cards): Collection
    {
        return $cards->sortBy([
            fn ($a, $b) => $this->severityRank($a) <=> $this->severityRank($b),
            fn ($a, $b) => ($a['due_at'] ?? '9999') <=> ($b['due_at'] ?? '9999'),
        ]);
    }

    private function severityRank(array $card): int
    {
        return match ($card['severity'] ?? 'info') {
            'critical' => 0,
            'warning' => 1,
            default => 2,
        };
    }
}

<?php

namespace App\Console\Commands;

use App\Models\AcademicSession;
use App\Models\LessonPlan;
use App\Models\LessonPlanSetting;
use App\Models\NotificationType;
use App\Models\School;
use App\Models\Staff;
use App\Models\Timetable;
use App\Notifications\LessonPlanReminderNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Weekly reminder nudging teachers to submit lesson plans for the coming week.
 *
 * Scheduled hourly; each school fires only when "now" matches its configured
 * reminder_day + reminder_time (Settings → Lesson Planner), so the per-school
 * schedule is data-driven. A teacher is reminded only if they have a teaching
 * load next week (timetable allotment) and haven't submitted a plan for every
 * section+subject they teach. `--force` bypasses the day/time gate for testing.
 */
class SendLessonPlanReminders extends Command
{
    protected $signature = 'lesson-plans:send-reminders {--force : Ignore the per-school day/time gate}
                            {--school= : Limit to a single school id (for testing)}';

    protected $description = 'Remind teachers to submit lesson plans for the coming week';

    public function handle(): int
    {
        // Global kill-switch: superadmin can deactivate the type for everyone.
        $type = NotificationType::where('name', 'lesson_plan_reminder')->where('is_active', true)->first();
        if (!$type) {
            $this->warn('lesson_plan_reminder type is inactive — nothing sent.');
            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $now = Carbon::now();
        $nextWeekStart = $now->copy()->startOfWeek(Carbon::MONDAY)->addWeek();
        $nextWeekEnd = $nextWeekStart->copy()->addDays(6);
        $weekRange = $nextWeekStart->format('d M') . ' – ' . $nextWeekEnd->format('d M');

        $schools = School::where('status', 'active')
            ->when($this->option('school'), fn ($q) => $q->where('id', $this->option('school')))
            ->get();

        $totalSent = 0;

        foreach ($schools as $school) {
            $settings = LessonPlanSetting::where('school_id', $school->id)->first();
            if (!$settings || !$settings->reminder_enabled) {
                continue;
            }

            if (!$force && !$this->matchesSchedule($settings, $now)) {
                continue;
            }

            // At least one channel must be enabled for this school.
            $nset = $school->notificationSettings()->where('notification_type_id', $type->id)->first();
            if (!$nset || (!$nset->send_email && !$nset->send_sms && !$nset->send_whatsapp && !$nset->send_push)) {
                continue;
            }

            $sessionId = optional(
                AcademicSession::where('school_id', $school->id)->where('is_current', true)->first()
            )->id;

            $ctx = [
                'week_range'     => $weekRange,
                'deadline_day'   => $settings->submission_deadline_day,
                'deadline_time'  => $settings->submission_deadline_time,
                'portal_link'    => $this->portalLink($school),
            ];

            $totalSent += $this->remindSchoolTeachers($school, $sessionId, $nextWeekStart, $ctx);
        }

        $this->info("Lesson plan reminders complete. Sent {$totalSent} reminder(s).");
        return self::SUCCESS;
    }

    /** True when the school's configured reminder day + hour match now. */
    private function matchesSchedule(LessonPlanSetting $settings, Carbon $now): bool
    {
        if (strtolower($now->format('l')) !== strtolower($settings->reminder_day)) {
            return false;
        }
        try {
            $reminderHour = Carbon::parse($settings->reminder_time)->hour;
        } catch (\Throwable $e) {
            $reminderHour = 15;
        }

        return $now->hour === $reminderHour;
    }

    /**
     * Send a reminder to every active teacher who teaches next week but still has
     * unsubmitted plans for it. Returns the number of reminders sent.
     */
    private function remindSchoolTeachers(School $school, ?int $sessionId, Carbon $nextWeekStart, array $ctx): int
    {
        $sent = 0;

        $teachers = Staff::where('school_id', $school->id)
            ->where('status', 'active')
            ->with('user')
            ->get();

        foreach ($teachers as $teacher) {
            if (!$teacher->user) {
                continue; // can't notify without a login account
            }

            // Distinct section+subject this teacher is timetabled for (their load).
            $combos = Timetable::where('staff_id', $teacher->id)
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->get(['section_id', 'subject_id'])
                ->map(fn ($t) => $t->section_id . '-' . $t->subject_id)
                ->unique();

            if ($combos->isEmpty()) {
                continue; // not actively teaching → nothing to plan
            }

            // Match on the actual section+subject combos already submitted, not a
            // raw count — otherwise two plans for one combo could mask a genuinely
            // missing plan for another.
            $submittedCombos = LessonPlan::where('staff_id', $teacher->id)
                ->whereDate('week_start_date', $nextWeekStart->toDateString())
                ->whereIn('status', ['pending_hod', 'pending_principal', 'approved'])
                ->get(['section_id', 'subject_id'])
                ->map(fn ($p) => $p->section_id . '-' . $p->subject_id)
                ->unique();

            $pending = $combos->diff($submittedCombos)->count();
            if ($pending <= 0) {
                continue; // every combo this teacher teaches has a plan for next week
            }

            $teacher->user->notify(new LessonPlanReminderNotification(
                $school,
                $teacher,
                $ctx + ['pending_count' => $pending]
            ));
            $sent++;
        }

        return $sent;
    }

    private function portalLink(School $school): string
    {
        try {
            return route('school.lesson-plans.plans.index');
        } catch (\Throwable $e) {
            return rtrim(config('app.url'), '/') . '/school/lesson-plans/plans';
        }
    }
}

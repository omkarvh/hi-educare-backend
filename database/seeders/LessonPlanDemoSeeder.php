<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Classwork;
use App\Models\DepartmentHead;
use App\Models\LessonPlan;
use App\Models\LessonPlanSetting;
use App\Models\LessonPlanTopic;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Services\LessonPlan\LessonPlanCoverageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo data for the Lesson Planner module, for visual testing.
 *
 * Seeds ONE school (the first school with a current academic session that has
 * staff + sections + subjects) with lesson plans across every status:
 *   - two approved past-week plans with coverage marked (auto-logged to Classwork)
 *   - one pending-principal plan (awaiting approval)
 *   - one pending-HOD plan (routed to a mapped department head)
 *   - one rejected plan with per-section reviewer comments
 *   - one draft plan
 * plus the matching lesson_plan_settings (HOD step on) + a department-head mapping,
 * so the Dashboard, Plans, Review, Approvals, Coverage and Reports tabs all show data.
 *
 * Idempotent: every demo plan title is prefixed "Demo: "; re-running removes the
 * previous demo plans (topics/reviews/comments cascade) and the Classwork rows they
 * auto-logged, then reseeds.
 *
 * Run (first school):     php artisan db:seed --class=LessonPlanDemoSeeder
 * Target a specific one:  LESSON_PLAN_DEMO_SCHOOL=42 php artisan db:seed --class=LessonPlanDemoSeeder
 */
class LessonPlanDemoSeeder extends Seeder
{
    private const PREFIX = 'Demo: ';

    private const METHODS = ['lecture', 'activity', 'discussion', 'demonstration'];
    private const AIDS = ['textbook', 'projector', 'charts', 'worksheets'];

    public function run(): void
    {
        $only = env('LESSON_PLAN_DEMO_SCHOOL');

        $sess = AcademicSession::where('is_current', true)
            ->when($only, fn ($q) => $q->where('school_id', $only))
            ->whereIn('school_id', Staff::select('school_id')->distinct())
            ->orderBy('school_id')
            ->first(['id', 'school_id']);

        if (!$sess) {
            $this->command?->error('LessonPlanDemoSeeder: no current session with staff found'
                . ($only ? " for school #{$only}." : '.'));
            return;
        }

        $this->seedSchool((int) $sess->school_id, (int) $sess->id);

        $count = LessonPlan::where('school_id', $sess->school_id)->where('title', 'like', self::PREFIX . '%')->count();
        $this->command?->info("LessonPlanDemoSeeder: seeded {$count} lesson plans for school #{$sess->school_id}.");
    }

    // ------------------------------------------------------------------

    private function seedSchool(int $schoolId, int $sessionId): void
    {
        $this->cleanup($schoolId);

        $staff = Staff::where('school_id', $schoolId)->with('user')->take(4)->get();
        if ($staff->count() < 1) {
            $this->command?->warn('LessonPlanDemoSeeder: school has no staff; skipping.');
            return;
        }
        $teacherA = $staff->first();
        $teacherB = $staff->get(1) ?? $teacherA;
        $head = $staff->get(2) ?? $staff->last();

        // Settings: HOD step on so the pending-HOD plan routes; default reminder schedule.
        LessonPlanSetting::updateOrCreate(['school_id' => $schoolId], [
            'hod_step_enabled' => true,
            'reminder_enabled' => true,
            'reminder_day' => 'friday', 'reminder_time' => '15:00',
            'submission_deadline_day' => 'sunday', 'submission_deadline_time' => '22:00',
            'allow_edit_after_submit' => false,
        ]);

        // Give the routing teacher a department + map a head for it.
        $teacherA->update(['department' => $teacherA->department ?: 'Science']);
        DepartmentHead::updateOrCreate(
            ['school_id' => $schoolId, 'department' => $teacherA->department],
            ['head_staff_id' => $head->id]
        );

        // Pick (class, section, subject) combos that actually have syllabus topics.
        $combos = $this->resolveCombos($schoolId);
        if ($combos->isEmpty()) {
            $this->command?->warn('LessonPlanDemoSeeder: no section/subject available; skipping.');
            return;
        }

        $monday = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $service = app(LessonPlanCoverageService::class);

        // 1) APPROVED + covered (week ended 2 weeks ago) — high completion.
        $c0 = $combos->get(0);
        $p1 = $this->makePlan($schoolId, $sessionId, $teacherA, $c0, $monday->copy()->subWeeks(2), 'approved');
        $this->approveTrail($p1, $teacherA, $head);
        $service->apply($p1, $this->coverageRows($p1, 'high'));

        // 2) APPROVED + covered (week ended last week), different subject/teacher — low completion (chronic flag).
        $c1 = $combos->get(1) ?? $c0;
        $p2 = $this->makePlan($schoolId, $sessionId, $teacherB, $c1, $monday->copy()->subWeek(), 'approved');
        $this->approveTrail($p2, $teacherB, $head);
        $service->apply($p2, $this->coverageRows($p2, 'low'));

        // Future plans use distinct weeks so the unique (section,subject,week,staff)
        // key never collides even when only one syllabus combo exists.

        // 3) PENDING PRINCIPAL — sits in the Approvals queue.
        $c2 = $combos->get(2) ?? $c0;
        $p3 = $this->makePlan($schoolId, $sessionId, $teacherB, $c2, $monday->copy()->addWeek(), 'pending_principal');
        $p3->update(['submitted_at' => now()->subDay()]);
        $this->review($p3, $teacherB, 'teacher', 'submit', 'draft', 'pending_principal');

        // 4) PENDING HOD — routed to the mapped head, sits in the Review queue.
        $p4 = $this->makePlan($schoolId, $sessionId, $teacherA, $c0, $monday->copy()->addWeeks(2), 'pending_hod');
        $p4->update(['submitted_at' => now()->subDay(), 'hod_id' => $head->id]);
        $this->review($p4, $teacherA, 'teacher', 'submit', 'draft', 'pending_hod');

        // 5) REJECTED (returned with comments) — shows "needs revision".
        $p5 = $this->makePlan($schoolId, $sessionId, $teacherA, $c1, $monday->copy()->addWeeks(3), 'rejected');
        $p5->update(['submitted_at' => now()->subDays(2), 'revision_count' => 0]);
        $this->review($p5, $teacherA, 'teacher', 'submit', 'draft', 'pending_principal');
        $this->review($p5, null, 'principal', 'reject', 'pending_principal', 'rejected', 'Please add more activity-based methods and align topics to the syllabus.');
        $this->comment($p5, 'methods', null, 'Include at least one activity or demonstration for this chapter.');
        $this->comment($p5, 'objectives', null, 'Make the objectives measurable (use action verbs).');

        // 6) DRAFT — yours to edit.
        $this->makePlan($schoolId, $sessionId, $teacherB, $c2, $monday->copy()->addWeeks(4), 'draft');
    }

    // ------------------------------------------------------------------

    /** Remove previously seeded demo plans + the Classwork rows they auto-logged. */
    private function cleanup(int $schoolId): void
    {
        $planIds = LessonPlan::where('school_id', $schoolId)->where('title', 'like', self::PREFIX . '%')->pluck('id');
        if ($planIds->isEmpty()) {
            return;
        }

        $cwIds = LessonPlanTopic::whereIn('lesson_plan_id', $planIds)->whereNotNull('classwork_id')->pluck('classwork_id');
        Classwork::whereIn('id', $cwIds)->delete();

        // Topics / reviews / comments cascade on the plan delete (FK cascadeOnDelete).
        LessonPlan::whereIn('id', $planIds)->delete();
    }

    /** @return \Illuminate\Support\Collection<int, object{class_id:int, section_id:int, subject_id:int}> */
    private function resolveCombos(int $schoolId)
    {
        // Prefer combos that have real syllabus topics.
        $syl = Syllabus::where('school_id', $schoolId)
            ->select('school_class_id', 'subject_id')->distinct()->get();

        $combos = collect();
        foreach ($syl as $row) {
            $section = Section::where('school_id', $schoolId)
                ->where('school_class_id', $row->school_class_id)->first(['id', 'school_class_id']);
            if ($section) {
                $combos->push((object) [
                    'class_id'   => (int) $row->school_class_id,
                    'section_id' => (int) $section->id,
                    'subject_id' => (int) $row->subject_id,
                ]);
            }
            if ($combos->count() >= 3) {
                break;
            }
        }

        // Fallback: any section + any subject (topics will be generated).
        if ($combos->isEmpty()) {
            $section = Section::where('school_id', $schoolId)->first(['id', 'school_class_id']);
            $subject = Subject::where('school_id', $schoolId)->first(['id']);
            if ($section && $subject) {
                $combos->push((object) [
                    'class_id'   => (int) $section->school_class_id,
                    'section_id' => (int) $section->id,
                    'subject_id' => (int) $subject->id,
                ]);
            }
        }

        return $combos;
    }

    private function makePlan(int $schoolId, int $sessionId, Staff $teacher, object $combo, Carbon $weekStart, string $status): LessonPlan
    {
        $subjectName = Subject::where('id', $combo->subject_id)->value('name') ?? 'Subject';

        $plan = LessonPlan::create([
            'school_id'           => $schoolId,
            'academic_session_id' => $sessionId,
            'staff_id'            => $teacher->id,
            'school_class_id'     => $combo->class_id,
            'section_id'          => $combo->section_id,
            'subject_id'          => $combo->subject_id,
            'week_start_date'     => $weekStart->toDateString(),
            'week_end_date'       => $weekStart->copy()->addDays(6)->toDateString(),
            'title'               => self::PREFIX . $subjectName . ' — week of ' . $weekStart->format('d M'),
            'learning_objectives' => "By the end of the week, students will be able to identify and apply the key concepts of this chapter, and complete the related exercises with confidence.",
            'teaching_methods'    => self::METHODS,
            'teaching_aids'       => self::AIDS,
            'homework_planned'    => 'Complete the chapter exercises and revise the new vocabulary.',
            'planned_periods'     => 5,
            'status'              => $status,
            'approved_at'         => $status === 'approved' ? $weekStart->copy()->subDay() : null,
        ]);

        $this->addTopics($plan, $combo);

        return $plan;
    }

    private function addTopics(LessonPlan $plan, object $combo): void
    {
        $nodes = Syllabus::where('school_id', $plan->school_id)
            ->where('school_class_id', $combo->class_id)
            ->where('subject_id', $combo->subject_id)
            ->orderBy('order')
            ->take(5)
            ->get(['id', 'title']);

        $order = 0;
        if ($nodes->isNotEmpty()) {
            foreach ($nodes as $n) {
                $plan->topics()->create([
                    'school_id'   => $plan->school_id,
                    'syllabus_id' => $n->id,
                    'topic_text'  => $n->title,
                    'sort_order'  => $order++,
                ]);
            }
        } else {
            foreach (['Introduction', 'Core concept', 'Worked examples', 'Practice', 'Revision'] as $t) {
                $plan->topics()->create([
                    'school_id'   => $plan->school_id,
                    'syllabus_id' => null,
                    'topic_text'  => $t,
                    'sort_order'  => $order++,
                ]);
            }
        }
    }

    /** Build a coverage payload for the coverage service. 'high' ≈ mostly covered, 'low' ≈ mostly not. */
    private function coverageRows(LessonPlan $plan, string $quality): array
    {
        $rows = [];
        $i = 0;
        foreach ($plan->topics()->orderBy('sort_order')->get() as $topic) {
            if ($quality === 'high') {
                $status = $i === 1 ? 'partial' : 'covered';
            } else {
                $status = match ($i % 3) {
                    0 => 'not_covered',
                    1 => 'partial',
                    default => 'covered',
                };
            }
            $rows[$topic->id] = [
                'coverage_status' => $status,
                'coverage_reason' => in_array($status, ['partial', 'not_covered'], true)
                    ? ($status === 'partial' ? 'Ran short of time; carried over.' : 'Lost a period to a holiday.')
                    : null,
                'covered_on' => in_array($status, ['covered', 'partial'], true)
                    ? $plan->week_end_date?->toDateString()
                    : null,
            ];
            $i++;
        }

        return $rows;
    }

    private function approveTrail(LessonPlan $plan, Staff $teacher, Staff $head): void
    {
        $this->review($plan, $teacher, 'teacher', 'submit', 'draft', 'pending_principal');
        $this->review($plan, null, 'principal', 'approve', 'pending_principal', 'approved', 'Looks good — approved.');
    }

    private function review(LessonPlan $plan, ?Staff $actor, string $role, string $action, string $from, string $to, ?string $comment = null): void
    {
        $plan->reviews()->create([
            'school_id'       => $plan->school_id,
            'actor_staff_id'  => optional($actor)->id,
            'actor_role'      => $role,
            'action'          => $action,
            'from_status'     => $from,
            'to_status'       => $to,
            'revision_number' => (int) $plan->revision_count,
            'comment'         => $comment,
        ]);
    }

    private function comment(LessonPlan $plan, string $section, ?int $topicId, string $text): void
    {
        $plan->comments()->create([
            'school_id'            => $plan->school_id,
            'lesson_plan_topic_id' => $topicId,
            'section'              => $section,
            'reviewer_staff_id'    => null,
            'comment'              => $text,
            'is_resolved'          => false,
        ]);
    }
}

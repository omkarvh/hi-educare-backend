<?php

namespace Tests\Feature\Lesson;

use App\Http\Controllers\School\Lesson\LessonPlanController;
use App\Models\LessonPlan;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Subject;
use App\Services\LessonPlan\LessonPlanCoverageService;
use App\Services\LessonPlan\LessonPlanWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Lesson Planner module: authoring guards, the duplicate-week composite key,
 * the approval state machine, and post-week coverage → Classwork sync.
 *
 * Controllers are exercised directly (like ClassworkRoleScopeTest) so route
 * middleware/permissions are out of scope here — the focus is business logic.
 */
class LessonPlannerTest extends TimetableTestCase
{
    private function ctrl(): LessonPlanController
    {
        return new LessonPlanController();
    }

    private function reqAs($user, array $data, string $method = 'POST'): Request
    {
        $this->actingAs($user);
        $r = Request::create('/', $method, $data);
        $r->setUserResolver(fn () => $user);
        return $r;
    }

    private function payload(SchoolClass $class, Section $section, Subject $subject, array $overrides = []): array
    {
        return array_merge([
            'school_class_id'     => $class->id,
            'section_id'          => $section->id,
            'subject_id'          => $subject->id,
            'week_start_date'     => '2026-07-06',
            'week_end_date'       => '2026-07-12',
            'learning_objectives' => 'Students will understand X.',
            'adhoc_topics'        => "Intro topic\nSecond topic",
        ], $overrides);
    }

    // --- duplicate-week composite key -------------------------------------

    /**
     * Regression: two plans for the SAME week but different subjects must both
     * be allowed. The unique rule must key on section+subject+teacher, not only
     * school+session+week (which would reject every plan after the first).
     */
    public function test_two_plans_same_week_different_subject_both_allowed(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $english = $this->makeSubject($class, 'English');
        $teacher = $this->makeTeacher();

        $this->ctrl()->store($this->reqAs($this->admin, $this->payload($class, $section, $maths, [
            'staff_id' => $teacher->id,
        ])));
        $this->ctrl()->store($this->reqAs($this->admin, $this->payload($class, $section, $english, [
            'staff_id' => $teacher->id,
        ])));

        $this->assertSame(2, LessonPlan::where('staff_id', $teacher->id)
            ->whereDate('week_start_date', '2026-07-06')->count(),
            'Both same-week plans (different subjects) should persist');
    }

    /** A true duplicate (same section+subject+teacher+week) is still rejected. */
    public function test_duplicate_same_section_subject_week_is_rejected(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        $this->ctrl()->store($this->reqAs($this->admin, $this->payload($class, $section, $maths, [
            'staff_id' => $teacher->id,
        ])));

        $this->expectException(ValidationException::class);
        $this->ctrl()->store($this->reqAs($this->admin, $this->payload($class, $section, $maths, [
            'staff_id' => $teacher->id,
        ])));
    }

    // --- teacher scoping ---------------------------------------------------

    public function test_teacher_cannot_plan_for_unallotted_class(): void
    {
        $class = $this->makeClass(); // not coordinated by the teacher
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        $this->ctrl()->store($this->reqAs($teacher->user, $this->payload($class, $section, $maths)));

        $this->assertDatabaseMissing('lesson_plans', ['school_class_id' => $class->id, 'staff_id' => $teacher->id]);
        $this->assertStringContainsString('assigned to you', session('error'));
    }

    public function test_teacher_store_forces_own_staff_id(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $other = $this->makeTeacher();
        $class->update(['coordinator_id' => $teacher->id]); // allot class+section

        $this->ctrl()->store($this->reqAs($teacher->user, $this->payload($class, $section, $maths, [
            'staff_id' => $other->id, // should be ignored / overridden
        ])));

        $plan = LessonPlan::where('school_class_id', $class->id)->first();
        $this->assertNotNull($plan);
        $this->assertSame($teacher->id, (int) $plan->staff_id);
    }

    // --- approval workflow -------------------------------------------------

    public function test_submit_requires_objectives_and_a_topic(): void
    {
        Notification::fake();
        $plan = $this->makePlan();
        $plan->topics()->delete();
        $plan->update(['learning_objectives' => null]);

        $this->expectException(\RuntimeException::class);
        app(LessonPlanWorkflow::class)->submit($plan->fresh(), null);
    }

    public function test_submit_then_principal_approve_two_step(): void
    {
        Notification::fake();
        $plan = $this->makePlan();
        $workflow = app(LessonPlanWorkflow::class);

        $workflow->submit($plan, $plan->staff);
        $this->assertSame('pending_principal', $plan->fresh()->status, 'No HOD step by default → straight to principal');

        $workflow->approve($plan->fresh(), null, 'Looks good');
        $this->assertSame('approved', $plan->fresh()->status);
        $this->assertDatabaseHas('lesson_plan_reviews', ['lesson_plan_id' => $plan->id, 'action' => 'approve']);
    }

    public function test_reject_returns_to_teacher_and_resubmit_resolves_comments(): void
    {
        Notification::fake();
        $plan = $this->makePlan();
        $workflow = app(LessonPlanWorkflow::class);

        $workflow->submit($plan, $plan->staff);
        $workflow->reject($plan->fresh(), null, 'Fix objectives', ['objectives' => 'Be specific']);

        $plan->refresh();
        $this->assertSame('rejected', $plan->status);
        $this->assertSame(1, $plan->comments()->where('is_resolved', false)->count());

        $workflow->submit($plan, $plan->staff);
        $plan->refresh();
        $this->assertSame('pending_principal', $plan->status);
        $this->assertSame(1, (int) $plan->revision_count);
        $this->assertSame(0, $plan->comments()->where('is_resolved', false)->count(), 'Resubmit resolves open comments');
    }

    public function test_approve_rejects_invalid_transition(): void
    {
        Notification::fake();
        $plan = $this->makePlan(); // still draft

        $this->expectException(\RuntimeException::class);
        app(LessonPlanWorkflow::class)->approve($plan, null);
    }

    /** A plan period longer than ~a month is rejected. */
    public function test_absurd_week_range_is_rejected(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        $this->expectException(ValidationException::class);
        $this->ctrl()->store($this->reqAs($this->admin, $this->payload($class, $section, $maths, [
            'staff_id'        => $teacher->id,
            'week_start_date' => '2026-07-06',
            'week_end_date'   => '2027-07-06', // a year — absurd
        ])));
    }

    // --- coverage → classwork sync ----------------------------------------

    /** Coverage cannot be saved for a draft plan (post-week-only guard). */
    public function test_coverage_save_rejected_for_draft_plan(): void
    {
        $plan = $this->makePlan(); // status draft
        $topic = $plan->topics()->first();

        $this->ctrl(); // unused; use coverage controller below
        $controller = new \App\Http\Controllers\School\Lesson\LessonPlanCoverageController();
        $controller->save(
            $this->reqAs($this->admin, ['topics' => [$topic->id => ['coverage_status' => 'covered']]], 'PUT'),
            $plan,
            app(LessonPlanCoverageService::class)
        );

        $topic->refresh();
        $this->assertSame('pending', $topic->coverage_status, 'Draft plan coverage must not be applied');
        $this->assertStringContainsString('submitted or approved', session('error'));
    }


    public function test_coverage_covered_creates_classwork_and_uncovering_removes_it(): void
    {
        $plan = $this->makePlan();
        $topic = $plan->topics()->first();
        $service = app(LessonPlanCoverageService::class);

        $service->apply($plan, [$topic->id => ['coverage_status' => 'covered', 'covered_on' => '2026-07-10']]);
        $topic->refresh();
        $this->assertNotNull($topic->classwork_id, 'Covered topic should auto-create a logbook entry');
        $this->assertDatabaseHas('classworks', ['id' => $topic->classwork_id, 'type' => 'logbook']);

        $service->apply($plan, [$topic->id => ['coverage_status' => 'not_covered', 'coverage_reason' => 'No time']]);
        $classworkId = $topic->classwork_id;
        $topic->refresh();
        $this->assertNull($topic->classwork_id, 'Un-covering should unlink the logbook entry');
        $this->assertDatabaseMissing('classworks', ['id' => $classworkId]);
    }

    /** Editing a plan must NOT wipe coverage already recorded on surviving topics. */
    public function test_editing_plan_preserves_existing_coverage(): void
    {
        $plan = $this->makePlan();
        $kept = $plan->topics()->where('topic_text', 'Topic A')->first();

        // Record coverage on Topic A (creates a linked logbook entry).
        app(LessonPlanCoverageService::class)->apply($plan, [
            $kept->id => ['coverage_status' => 'covered', 'covered_on' => '2026-07-10'],
        ]);
        $kept->refresh();
        $classworkId = $kept->classwork_id;
        $this->assertNotNull($classworkId);

        // Edit the plan: keep Topic A, drop Topic B, add Topic C.
        $this->ctrl()->update(
            $this->reqAs($this->admin, [
                'school_class_id'     => $plan->school_class_id,
                'section_id'          => $plan->section_id,
                'subject_id'          => $plan->subject_id,
                'staff_id'            => $plan->staff_id,
                'week_start_date'     => '2026-07-06',
                'week_end_date'       => '2026-07-12',
                'learning_objectives' => 'Updated objectives.',
                'adhoc_topics'        => "Topic A\nTopic C",
            ], 'PUT'),
            $plan
        );

        $kept->refresh();
        $this->assertSame('covered', $kept->coverage_status, 'Surviving topic keeps its coverage');
        $this->assertSame($classworkId, (int) $kept->classwork_id, 'Surviving topic keeps its logbook link');
        $this->assertDatabaseMissing('lesson_plan_topics', ['lesson_plan_id' => $plan->id, 'topic_text' => 'Topic B']);
        $this->assertDatabaseHas('lesson_plan_topics', ['lesson_plan_id' => $plan->id, 'topic_text' => 'Topic C']);
    }

    // --- helpers -----------------------------------------------------------

    /** A persisted draft plan (admin-owned teacher) with objectives + 2 topics. */
    private function makePlan(): LessonPlan
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths ' . uniqid());
        $teacher = $this->makeTeacher();

        $plan = LessonPlan::create([
            'school_id'           => $this->school->id,
            'academic_session_id' => $this->sessionId,
            'staff_id'            => $teacher->id,
            'school_class_id'     => $class->id,
            'section_id'          => $section->id,
            'subject_id'          => $subject->id,
            'week_start_date'     => '2026-07-06',
            'week_end_date'       => '2026-07-12',
            'title'               => 'Test plan',
            'learning_objectives' => 'Students will understand X.',
            'status'              => 'draft',
        ]);
        foreach (['Topic A', 'Topic B'] as $i => $text) {
            $plan->topics()->create([
                'school_id'  => $this->school->id,
                'topic_text' => $text,
                'sort_order' => $i,
            ]);
        }
        return $plan;
    }
}

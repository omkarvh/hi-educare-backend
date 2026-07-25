<?php

namespace Tests\Feature\Hr;

use App\Models\Appraisal;
use App\Models\AppraisalCriteria;
use App\Models\AppraisalCycle;
use App\Models\AppraisalScore;
use App\Models\Staff;
use App\Models\StaffEmploymentEvent;
use App\Models\StaffSalary;

/**
 * Phase 2 (Employee Promotion / employment history) and
 * Phase 3 (Performance Appraisal workflow).
 */
class HrPromotionAppraisalTest extends HrTestCase
{
    // ---- Phase 2: Promotion -------------------------------------------------

    public function test_promotion_records_event_and_updates_live_record_and_salary(): void
    {
        $staff = $this->makeStaff(['designation' => 'Teacher', 'department' => 'Academic']);
        $this->makeSalary($staff, 20000);

        $response = $this->actingAs($this->admin)->post(
            route('school.staff.employment-events.store', $staff),
            [
                'event_type'     => 'promotion',
                'effective_date' => '2040-04-01',
                'to_designation' => 'Lead Teacher',
                'to_department'  => 'Mathematics',
                'to_salary'      => 30000,
                'reason'         => 'Excellent performance',
            ]
        );

        $response->assertRedirect(route('school.staff.show', $staff));

        // Event captures the from/to snapshot.
        $event = StaffEmploymentEvent::where('staff_id', $staff->id)->latest()->first();
        $this->assertNotNull($event);
        $this->assertSame('promotion', $event->event_type);
        $this->assertSame('Teacher', $event->from_designation);
        $this->assertSame('Lead Teacher', $event->to_designation);
        $this->assertEqualsWithDelta(20000.00, (float) $event->from_salary, 0.01);
        $this->assertEqualsWithDelta(30000.00, (float) $event->to_salary, 0.01);

        // Live staff record is updated.
        $staff->refresh();
        $this->assertSame('Lead Teacher', $staff->designation);
        $this->assertSame('Mathematics', $staff->department);

        // Salary record reflects the new basic.
        $this->assertEqualsWithDelta(
            30000.00,
            (float) StaffSalary::where('staff_id', $staff->id)->value('basic_salary'),
            0.01
        );
    }

    public function test_confirmation_event_sets_confirmation_date(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($this->admin)->post(
            route('school.staff.employment-events.store', $staff),
            // Mirror the real form: all optional fields are present (empty → null via middleware).
            ['event_type' => 'confirmation', 'effective_date' => '2040-01-15',
             'to_designation' => '', 'to_department' => '', 'to_salary' => ''],
        )->assertRedirect();

        $this->assertSame('2040-01-15', $staff->fresh()->confirmation_date->toDateString());
    }

    public function test_deleting_employment_event_does_not_revert_live_record(): void
    {
        $staff = $this->makeStaff(['designation' => 'Teacher']);
        $this->actingAs($this->admin)->post(
            route('school.staff.employment-events.store', $staff),
            ['event_type' => 'promotion', 'effective_date' => '2040-04-01',
             'to_designation' => 'Lead Teacher', 'to_department' => '', 'to_salary' => ''],
        );
        $event = StaffEmploymentEvent::where('staff_id', $staff->id)->firstOrFail();

        $this->actingAs($this->admin)->delete(
            route('school.staff.employment-events.destroy', [$staff, $event])
        )->assertRedirect();

        $this->assertDatabaseMissing('staff_employment_events', ['id' => $event->id]);
        // History correction must NOT roll back the current designation.
        $this->assertSame('Lead Teacher', $staff->fresh()->designation);
    }

    public function test_promotion_requires_permission(): void
    {
        $staff = $this->makeStaff();
        $plain = $this->makeUser('teacher', 'plain'); // no hr.promotion.manage

        $this->actingAs($plain)->post(
            route('school.staff.employment-events.store', $staff),
            ['event_type' => 'promotion', 'effective_date' => '2040-04-01', 'to_designation' => 'X']
        )->assertForbidden();
    }

    // ---- Phase 3: Appraisal -------------------------------------------------

    public function test_full_appraisal_workflow_scores_grades_and_acknowledges(): void
    {
        $staff = $this->makeStaff();
        $cycle = $this->makeCycle();
        $this->makeCriterion(weight: 100, maxScore: 5);

        // Generate appraisals for the staff member in the cycle.
        $this->actingAs($this->admin)->post(route('school.appraisals.generate'), [
            'appraisal_cycle_id' => $cycle->id,
            'staff_ids'          => [$staff->id],
            'reviewer_id'        => $this->admin->id,
        ])->assertRedirect();

        $appraisal = Appraisal::where('appraisal_cycle_id', $cycle->id)
            ->where('staff_id', $staff->id)->firstOrFail();
        $this->assertSame('pending', $appraisal->status);

        // The rubric was snapshotted onto the score rows.
        $score = AppraisalScore::where('appraisal_id', $appraisal->id)->firstOrFail();
        $this->assertEqualsWithDelta(100.0, (float) $score->weight, 0.01);
        $this->assertSame(5, (int) $score->max_score);
        $this->assertNotEmpty($score->criterion_name);

        // Reviewer saves a score of 4/5.
        $this->actingAs($this->admin)->put(route('school.appraisals.update', $appraisal), [
            'scores'            => [$score->id => ['score' => 4]],
            'reviewer_comments' => 'Strong year.',
        ])->assertRedirect();

        $this->assertSame('in_review', $appraisal->fresh()->status);

        // Reviewer submits → completed, weighted 80% → grade A.
        $this->actingAs($this->admin)->post(route('school.appraisals.submit', $appraisal))
            ->assertRedirect();

        $appraisal->refresh();
        $this->assertSame('completed', $appraisal->status);
        $this->assertEqualsWithDelta(80.00, (float) $appraisal->overall_score, 0.01);
        $this->assertSame('A', $appraisal->grade);
        $this->assertNotNull($appraisal->submitted_at);

        // Owner acknowledges.
        $this->actingAs($staff->user)->post(route('school.appraisals.acknowledge', $appraisal), [
            'employee_comments' => 'Thank you.',
        ])->assertRedirect();

        $appraisal->refresh();
        $this->assertSame('acknowledged', $appraisal->status);
        $this->assertNotNull($appraisal->acknowledged_at);
    }

    public function test_submit_is_blocked_until_every_criterion_is_scored(): void
    {
        $staff = $this->makeStaff();
        $cycle = $this->makeCycle();
        $this->makeCriterion(weight: 50, maxScore: 5);
        $this->makeCriterion(weight: 50, maxScore: 5);

        $this->actingAs($this->admin)->post(route('school.appraisals.generate'), [
            'appraisal_cycle_id' => $cycle->id,
            'staff_ids'          => [$staff->id],
        ]);
        $appraisal = Appraisal::where('staff_id', $staff->id)->firstOrFail();

        // Score only one of the two criteria.
        $firstScore = $appraisal->scores()->first();
        $this->actingAs($this->admin)->put(route('school.appraisals.update', $appraisal), [
            'scores' => [$firstScore->id => ['score' => 5]],
        ]);

        $this->actingAs($this->admin)->post(route('school.appraisals.submit', $appraisal))
            ->assertSessionHas('error');

        $this->assertNotSame('completed', $appraisal->fresh()->status);
    }

    public function test_non_owner_cannot_acknowledge(): void
    {
        $staff = $this->makeStaff();
        $cycle = $this->makeCycle();
        $this->makeCriterion(weight: 100, maxScore: 5);
        $this->actingAs($this->admin)->post(route('school.appraisals.generate'), [
            'appraisal_cycle_id' => $cycle->id,
            'staff_ids'          => [$staff->id],
        ]);
        $appraisal = Appraisal::where('staff_id', $staff->id)->firstOrFail();
        $appraisal->update(['status' => 'completed']);

        $other = $this->makeUser('teacher', 'intruder');
        $this->actingAs($other)->post(route('school.appraisals.acknowledge', $appraisal))
            ->assertForbidden();
    }

    public function test_cycle_with_acknowledged_appraisal_cannot_be_deleted(): void
    {
        $staff = $this->makeStaff();
        $cycle = $this->makeCycle();
        Appraisal::create([
            'school_id'          => $this->school->id,
            'appraisal_cycle_id' => $cycle->id,
            'staff_id'           => $staff->id,
            'status'             => 'acknowledged',
        ]);

        $this->actingAs($this->admin)->delete(route('school.appraisal-cycles.destroy', $cycle))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('appraisal_cycles', ['id' => $cycle->id]);
    }

    public function test_generate_requires_an_active_criterion(): void
    {
        $staff = $this->makeStaff();
        $cycle = $this->makeCycle();
        // Deactivate any criteria so none are active for this school.
        AppraisalCriteria::where('school_id', $this->school->id)->update(['is_active' => false]);

        $this->actingAs($this->admin)->post(route('school.appraisals.generate'), [
            'appraisal_cycle_id' => $cycle->id,
            'staff_ids'          => [$staff->id],
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('appraisals', ['staff_id' => $staff->id, 'appraisal_cycle_id' => $cycle->id]);
    }

    // ---- helpers ------------------------------------------------------------

    private function makeSalary(Staff $staff, float $basic): StaffSalary
    {
        $salary = new StaffSalary([
            'staff_id'     => $staff->id,
            'basic_salary' => $basic,
            'earnings'     => [],
            'deductions'   => [],
        ]);
        $salary->school_id = $this->school->id;
        $salary->save();

        return $salary;
    }

    private function makeCycle(): AppraisalCycle
    {
        return AppraisalCycle::create([
            'school_id' => $this->school->id,
            'name'      => 'Cycle ' . uniqid(),
            'status'    => 'open',
        ]);
    }

    private function makeCriterion(float $weight, int $maxScore): AppraisalCriteria
    {
        return AppraisalCriteria::create([
            'school_id'  => $this->school->id,
            'name'       => 'Criterion ' . uniqid(),
            'weight'     => $weight,
            'max_score'  => $maxScore,
            'is_active'  => true,
            'sort_order' => 0,
        ]);
    }
}

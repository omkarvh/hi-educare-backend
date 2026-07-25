<?php

namespace Tests\Feature\Hr;

use App\Models\AcademicSession;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;
use App\Models\StaffLoan;

/**
 * Leave types, leave application + approval workflow, and staff loans.
 */
class HrLeaveAndLoanTest extends HrTestCase
{
    protected Staff $staff;

    protected function setUp(): void
    {
        parent::setUp();

        // Leave + loan flows need a current academic session and a staff actor.
        AcademicSession::firstOrCreate(
            ['school_id' => $this->school->id, 'is_current' => true],
            ['name' => '2040-2041', 'start_date' => '2040-06-01', 'end_date' => '2041-05-31']
        );

        $this->staff = $this->makeStaff();
        $this->grantHrPermissions($this->staff->user); // can apply-leave / loans

        // Establish a school context so tenant auto-fill works when the helper
        // methods create LeaveType / LeaveRequest rows outside a request.
        $this->actingAs($this->admin);
    }

    public function test_admin_can_create_leave_type(): void
    {
        $name = 'Casual Leave ' . uniqid();

        $this->actingAs($this->admin)->post(route('school.leave-types.store'), [
            'name'                 => $name,
            'default_yearly_quota' => 12,
            'is_paid'              => 1,
            'accrual_frequency'    => 'accrued_fully',
        ])->assertRedirect(route('school.leave-types.index'));

        $this->assertDatabaseHas('leave_types', ['name' => $name, 'default_yearly_quota' => 12]);
    }

    public function test_leave_type_in_use_cannot_be_deleted(): void
    {
        $leaveType = $this->makeLeaveType(false);
        LeaveRequest::create([
            'school_id'      => $this->school->id,
            'staff_id'       => $this->staff->id,
            'leave_type_id'  => $leaveType->id,
            'start_date'     => '2040-09-10',
            'end_date'       => '2040-09-10',
            'requested_days' => 1,
            'reason'         => 'Test',
            'status'         => 'pending',
        ]);

        $this->actingAs($this->admin)->delete(route('school.leave-types.destroy', $leaveType))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('leave_types', ['id' => $leaveType->id]);
    }

    public function test_staff_can_apply_for_unpaid_leave(): void
    {
        $leaveType = $this->makeLeaveType(false); // unpaid → no balance gate

        $response = $this->actingAs($this->staff->user)->post(route('school.apply-leave.store'), [
            'leave_type_id' => $leaveType->id,
            'start_date'    => '2040-09-11',
            'end_date'      => '2040-09-12',
            'reason'        => 'Family function',
        ]);

        $response->assertRedirect(route('school.apply-leave.index'));
        $this->assertDatabaseHas('leave_requests', [
            'staff_id'      => $this->staff->id,
            'leave_type_id' => $leaveType->id,
            'status'        => 'pending',
        ]);
    }

    public function test_admin_can_approve_leave_request(): void
    {
        $leaveType = $this->makeLeaveType(false);
        $request = LeaveRequest::create([
            'school_id'      => $this->school->id,
            'staff_id'       => $this->staff->id,
            'leave_type_id'  => $leaveType->id,
            'start_date'     => '2040-09-11',
            'end_date'       => '2040-09-11',
            'requested_days' => 1,
            'reason'         => 'Test',
            'status'         => 'pending',
        ]);

        $this->actingAs($this->admin)->post(route('school.approve-leave.update', $request), [
            'status' => 'approved',
        ])->assertRedirect(route('school.approve-leave.index'));

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->assertSame($this->admin->id, $request->approved_by);
    }

    // ---- Loans --------------------------------------------------------------

    public function test_staff_can_apply_for_loan_and_emi_is_computed(): void
    {
        $response = $this->actingAs($this->staff->user)->post(route('school.loans.store'), [
            'loan_amount'           => 12000,
            'repayment_term_months' => 12,
            'reason'                => 'Medical advance',
        ]);

        $response->assertRedirect(route('school.loans.index'));
        $loan = StaffLoan::where('staff_id', $this->staff->id)->first();
        $this->assertNotNull($loan);
        $this->assertSame('pending', $loan->status);
        $this->assertEqualsWithDelta(1000.00, (float) $loan->monthly_emi, 0.01);
        $this->assertEqualsWithDelta(12000.00, (float) $loan->remaining_balance, 0.01);
    }

    public function test_staff_cannot_hold_two_active_loans(): void
    {
        $payload = ['loan_amount' => 5000, 'repayment_term_months' => 5, 'reason' => 'First'];
        $this->actingAs($this->staff->user)->post(route('school.loans.store'), $payload);

        $this->actingAs($this->staff->user)->post(route('school.loans.store'), [
            'loan_amount' => 8000, 'repayment_term_months' => 8, 'reason' => 'Second',
        ])->assertSessionHas('error');

        $this->assertSame(1, StaffLoan::where('staff_id', $this->staff->id)->count());
    }

    public function test_admin_can_approve_loan(): void
    {
        $this->actingAs($this->staff->user)->post(route('school.loans.store'), [
            'loan_amount' => 6000, 'repayment_term_months' => 6, 'reason' => 'Advance',
        ]);
        $loan = StaffLoan::where('staff_id', $this->staff->id)->firstOrFail();

        $this->actingAs($this->admin)->post(route('school.loans.approve', $loan))
            ->assertRedirect();

        $loan->refresh();
        $this->assertSame('active', $loan->status);
        $this->assertSame($this->admin->id, $loan->approved_by);
        $this->assertNotNull($loan->disbursed_at);
    }

    private function makeLeaveType(bool $paid): LeaveType
    {
        return LeaveType::create([
            'school_id'            => $this->school->id,
            'name'                 => 'LT ' . uniqid(),
            'is_paid'              => $paid,
            'default_yearly_quota' => 12,
            'accrual_frequency'    => 'accrued_fully',
        ]);
    }
}

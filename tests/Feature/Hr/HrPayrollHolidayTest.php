<?php

namespace Tests\Feature\Hr;

use App\Models\Event;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffSalary;
use Carbon\Carbon;

/**
 * Covers how holidays, half-days and leave feed into payroll:
 *   1. A Half Day is paid at 0.5, not as a full day.
 *   2. A Holiday leaves the working-day divisor, so it is paid.
 *   3. An "Event" (sports day) is a normal working day for staff.
 *   4. Paid leave spanning a holiday does not consume the holiday.
 *   5. Unpaid leave is loss of pay.
 *
 * August 2040 is used throughout: 31 days with 4 Sundays.
 */
class HrPayrollHolidayTest extends HrTestCase
{
    private Staff $staffMember;

    protected function setUp(): void
    {
        parent::setUp();

        // Sundays off, every Saturday working — keeps the arithmetic predictable.
        $this->school->forceFill([
            'weekly_off_days'  => ['Sunday'],
            'saturday_pattern' => 'none',
        ])->save();

        $this->staffMember = $this->makeStaff();
    }

    /** Flat basic salary, no statutory deductions, so earnings isolate the day maths. */
    private function giveSalary(float $basic): void
    {
        $salary = new StaffSalary([
            'staff_id'     => $this->staffMember->id,
            'basic_salary' => $basic,
            'earnings'     => [],
            'deductions'   => [],
            'enable_pf'    => false,
            'enable_esi'   => false,
            'enable_pt'    => false,
            'enable_tds'   => false,
        ]);
        $salary->school_id = $this->school->id;
        $salary->save();
    }

    private function markAttendance(int $day, string $status): void
    {
        $attendance = new StaffAttendance([
            'staff_id'        => $this->staffMember->id,
            'attendance_date' => sprintf('2040-08-%02d', $day),
            'status'          => $status,
            'method'          => 'manual',
        ]);
        $attendance->school_id = $this->school->id;
        $attendance->save();
    }

    /** Mark Present on every non-Sunday of Aug 2040, skipping $skipDays. */
    private function markMonthPresent(array $skipDays = []): void
    {
        $cursor = Carbon::create(2040, 8, 1);
        $end = $cursor->copy()->endOfMonth();

        for (; $cursor->lte($end); $cursor->addDay()) {
            if ($cursor->isSunday() || in_array($cursor->day, $skipDays, true)) {
                continue;
            }
            $this->markAttendance($cursor->day, 'Present');
        }
    }

    private function makeCalendarEntry(string $type, string $appliesTo = 'all'): void
    {
        // 15 Aug 2040 is a Wednesday — a real working day.
        $event = new Event([
            'title'       => 'Independence Day',
            'type'        => $type,
            'applies_to'  => $appliesTo,
            'start_date'  => '2040-08-15',
            'end_date'    => '2040-08-15',
            'description' => 'Payroll test fixture',
        ]);
        $event->school_id = $this->school->id;
        $event->save();
    }

    private function makeLeave(bool $isPaid, string $start, string $end): void
    {
        // school_id is guarded on LeaveType and auto-filled from the logged-in
        // user, so it must be set explicitly here (no auth context yet).
        $leaveType = new LeaveType([
            'name'    => 'Test Leave ' . uniqid(),
            'is_paid' => $isPaid,
        ]);
        $leaveType->school_id = $this->school->id;
        $leaveType->save();

        $leave = new LeaveRequest([
            'staff_id'      => $this->staffMember->id,
            'leave_type_id' => $leaveType->id,
            'start_date'    => $start,
            'end_date'      => $end,
            'reason'        => 'Payroll test',
            'status'        => 'approved',
        ]);
        $leave->school_id = $this->school->id;
        $leave->save();
    }

    private function generate(): PayrollItem
    {
        $this->actingAs($this->admin)
            ->post(route('school.payroll.generate'), ['month' => 'August', 'year' => 2040])
            ->assertRedirect();

        $payroll = Payroll::where('month', 'August')->where('year', 2040)->firstOrFail();

        return PayrollItem::where('payroll_id', $payroll->id)
            ->where('staff_id', $this->staffMember->id)
            ->firstOrFail();
    }

    public function test_half_day_is_paid_at_half_rate(): void
    {
        $this->giveSalary(27000.00); // 27 working days → ₹1,000/day

        $this->markMonthPresent([6, 7]);
        $this->markAttendance(6, 'Half Day');
        $this->markAttendance(7, 'Half Day');

        $item = $this->generate();

        $this->assertEquals(27, (int) $item->total_working_days);
        // 25 full + (2 × 0.5) = 26 payable days.
        $this->assertEquals(26.00, (float) $item->days_worked);
        $this->assertEquals(26000.00, (float) $item->total_earnings);
    }

    public function test_holiday_is_paid_and_reduces_working_days(): void
    {
        $this->giveSalary(26000.00);
        $this->makeCalendarEntry('holiday', 'all');
        $this->markMonthPresent([15]); // absent on the holiday itself

        $item = $this->generate();

        // 31 days − 4 Sundays − 1 holiday = 26 working days.
        $this->assertEquals(26, (int) $item->total_working_days);
        $this->assertEquals(1, (int) $item->total_holidays);
        $this->assertEquals(26.00, (float) $item->days_worked);
        // Full salary despite not attending on the holiday.
        $this->assertEquals(26000.00, (float) $item->total_earnings);
        $this->assertEquals(0.00, (float) $item->attendance_deduction);
    }

    public function test_students_only_holiday_does_not_apply_to_staff(): void
    {
        $this->giveSalary(27000.00);
        $this->makeCalendarEntry('holiday', 'students_only');
        $this->markMonthPresent();

        $item = $this->generate();

        $this->assertEquals(0, (int) $item->total_holidays);
        $this->assertEquals(27, (int) $item->total_working_days);
    }

    public function test_event_type_is_not_a_staff_holiday(): void
    {
        $this->giveSalary(27000.00);
        $this->makeCalendarEntry('event', 'all');
        $this->markMonthPresent();

        $item = $this->generate();

        $this->assertEquals(0, (int) $item->total_holidays);
        $this->assertEquals(27, (int) $item->total_working_days);
    }

    public function test_paid_leave_spanning_a_holiday_skips_the_holiday(): void
    {
        $this->giveSalary(26000.00);
        $this->makeCalendarEntry('holiday', 'all');

        // Tue 14 → Thu 16: 3 calendar days, but only 2 working days (15th is
        // the holiday). Mon 20 is an unexcused absence — without it the
        // payable-days cap would mask a miscount, so this test would pass
        // even with the holiday wrongly consumed.
        $this->makeLeave(true, '2040-08-14', '2040-08-16');
        $this->markMonthPresent([14, 15, 16, 20]);

        $item = $this->generate();

        // 23 present + 2 working days of paid leave = 25 of 26.
        // Counting the holiday as leave would wrongly yield 26.
        $this->assertEquals(26, (int) $item->total_working_days);
        $this->assertEquals(25.00, (float) $item->days_worked);
        $this->assertEquals(25000.00, (float) $item->total_earnings);
    }

    public function test_unpaid_leave_is_deducted(): void
    {
        $this->giveSalary(27000.00); // 27 working days → ₹1,000/day

        $this->makeLeave(false, '2040-08-14', '2040-08-15');
        $this->markMonthPresent([14, 15]);

        $item = $this->generate();

        $this->assertEquals(27, (int) $item->total_working_days);
        $this->assertEquals(25.00, (float) $item->days_worked);
        $this->assertEquals(25000.00, (float) $item->total_earnings);
    }
}

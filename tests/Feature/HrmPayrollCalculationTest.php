<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\School;
use App\Models\User;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\StaffLoan;
use App\Models\SalaryTemplate;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\AcademicSession;
use App\Models\StaffAttendance;
use App\Services\WorkingDayCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class HrmPayrollCalculationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected School $school;
    protected Staff $staff;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Fetch existing school context
        $this->school = School::firstOrFail();

        // 2. Set up current academic session
        AcademicSession::firstOrCreate(
            ['school_id' => $this->school->id, 'is_current' => true],
            ['name' => '2026-2027', 'start_date' => '2026-06-01', 'end_date' => '2027-05-31']
        );

        // 3. Create Admin user
        $this->adminUser = User::create([
            'name' => 'Admin Tester',
            'email' => 'admin.tester.' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'school_id' => $this->school->id,
            'user_type' => 'school_admin'
        ]);
        $this->adminUser->assignRole('school_admin');

        // 4. Create Staff user
        $staffUser = User::create([
            'name' => 'Staff Tester',
            'email' => 'staff.tester.' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'school_id' => $this->school->id,
            'user_type' => 'teacher'
        ]);
        
        $this->staff = Staff::create([
            'user_id' => $staffUser->id,
            'school_id' => $this->school->id,
            'staff_id_card' => 'TEST-STAFF-' . uniqid(),
            'designation' => 'Senior Teacher',
            'department' => 'Teaching',
            'phone' => '1234567890',
            'gender' => 'Female',
            'date_of_joining' => Carbon::now()->subYear(),
            'date_of_birth' => Carbon::now()->subYears(30),
        ]);
    }

    /**
     * Test creating a reusable salary template.
     */
    public function test_salary_template_creation(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('school.salary-templates.store'), [
                'name' => 'Standard Teacher Template',
                'basic_salary' => 25000.00,
                'earnings' => [
                    ['name' => 'HRA', 'amount' => 5000.00],
                    ['name' => 'DA', 'amount' => 2000.00],
                ],
                'deductions' => [
                    ['name' => 'Welfare Fund', 'amount' => 100.00],
                ],
                'enable_pf' => '1',
                'pf_rate_percentage' => 12.00,
                'enable_esi' => '1',
                'esi_rate_percentage' => 0.75,
                'enable_pt' => '1',
                'pt_state' => 'Maharashtra',
                'enable_tds' => '0',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('salary_templates', [
            'school_id' => $this->school->id,
            'name' => 'Standard Teacher Template',
            'basic_salary' => 25000.00,
            'enable_pf' => 1,
            'pt_state' => 'Maharashtra',
        ]);
    }

    /**
     * Test saving staff salary settings with overriding options.
     */
    public function test_saving_staff_salary_overrides(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('school.staff-salary.store'), [
                'staff_id' => $this->staff->id,
                'basic_salary' => 30000.00,
                'earnings' => [
                    ['name' => 'HRA', 'amount' => 6000.00],
                    ['name' => 'DA', 'amount' => 3000.00],
                ],
                'deductions' => [
                    ['name' => 'Welfare Fund', 'amount' => 150.00],
                ],
                'enable_pf' => '1',
                'pf_rate_percentage' => 12.00,
                'enable_esi' => '1',
                'esi_rate_percentage' => 0.75,
                'enable_pt' => '1',
                'pt_state' => 'Karnataka',
                'enable_tds' => '1',
                'tds_deduction_amount' => 1000.00,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('staff_salaries', [
            'staff_id' => $this->staff->id,
            'basic_salary' => 30000.00,
            'enable_pf' => 1,
            'enable_tds' => 1,
            'tds_deduction_amount' => 1000.00,
        ]);
    }

    /**
     * Test calculations of Statutory Deductions:
     *   1. PF with ₹15,000 ceiling.
     *   2. ESI with ₹21,000 monthly ceiling check.
     *   3. Professional Tax slab overrides.
     *   4. TDS fixed amounts.
     */
    public function test_statutory_deductions_in_payroll_generation(): void
    {
        // 1. Define salary structure for staff
        $salary = new StaffSalary([
            'staff_id' => $this->staff->id,
            'basic_salary' => 20000.00,
            'earnings' => [
                'HRA' => 4000.00,
                'DA' => 2000.00, // combined with basic, gross basis = 20000 + 2000 = 22000. Earned basic = 20000.
            ],
            'deductions' => [
                'Welfare Fund' => 100.00,
            ],
            'enable_pf' => true,
            'pf_rate_percentage' => 12.00,
            'enable_esi' => true,
            'esi_rate_percentage' => 0.75,
            'enable_pt' => true,
            'pt_state' => 'Maharashtra',
            'enable_tds' => true,
            'tds_deduction_amount' => 500.00,
        ]);
        $salary->school_id = $this->school->id;
        $salary->save();

        // 2. Mock attendance: Present all working days in July 2040
        // Sunday is weekly off, and let's assume 1st/3rd Saturdays are off.
        for ($day = 1; $day <= 31; $day++) {
            $dateStr = sprintf('2040-07-%02d', $day);
            $cDate = Carbon::parse($dateStr);
            if ($cDate->isSunday()) continue;
            if ($cDate->isSaturday() && in_array($cDate->dayOfWeek, [1, 3])) continue;

            $attendance = new StaffAttendance([
                'staff_id' => $this->staff->id,
                'attendance_date' => $dateStr,
                'status' => 'Present',
                'method' => 'manual',
            ]);
            $attendance->school_id = $this->school->id;
            $attendance->save();
        }

        $startDate = Carbon::create(2040, 7, 1)->startOfMonth();
        $endDate = Carbon::create(2040, 7, 1)->endOfMonth();

        // 3. Generate Payroll via Controller (calling POST to school.payroll.generate)
        $response = $this->actingAs($this->adminUser)
            ->post(route('school.payroll.generate'), [
                'month' => 'July',
                'year' => 2040,
            ]);

        $response->assertRedirect();
        
        // 4. Assert calculations in Database
        $payroll = Payroll::where('month', 'July')->where('year', 2040)->first();
        $this->assertNotNull($payroll);

        $item = PayrollItem::where('payroll_id', $payroll->id)->where('staff_id', $this->staff->id)->first();
        $this->assertNotNull($item);

        // Earned basic = 20000.00. Earned DA = 2000.00.
        // PF basis = 22000.00. Capped at 15000.00.
        // PF = 12% of 15000.00 = 1800.00.
        $this->assertEquals(1800.00, (float) $item->pf_deduction);

        // Earned Gross total = 20000 + 4000 + 2000 = 26000.00.
        // Gross is greater than 21000.00 eligibility ceiling, so ESI deduction must be 0.00.
        $this->assertEquals(0.00, (float) $item->esi_deduction);

        // Maharashtra Female Professional Tax slab lookup:
        // Earnings = 26000.00 (greater than 10,000 threshold).
        // Since the staff member's gender is Female and Maharashtra exempts women up to 25,000, 
        // but here total earnings are 26,000, she exceeds the exemption and must be charged.
        // Maharashtra standard monthly PT is 200.00.
        $this->assertEquals(200.00, (float) $item->pt_deduction);

        // TDS fixed amount = 500.00.
        $this->assertEquals(500.00, (float) $item->tds_deduction);
    }

    /**
     * Test Madhya Pradesh March override logic (₹212 instead of ₹208).
     */
    public function test_madhya_pradesh_march_override(): void
    {
        // 1. Define Madhya Pradesh PT salary
        $salary = new StaffSalary([
            'staff_id' => $this->staff->id,
            'basic_salary' => 28000.00,
            'earnings' => [],
            'deductions' => [],
            'enable_pf' => false,
            'enable_esi' => false,
            'enable_pt' => true,
            'pt_state' => 'Madhya_Pradesh',
            'enable_tds' => false,
        ]);
        $salary->school_id = $this->school->id;
        $salary->save();

        // Mock attendance: Present all working days in March 2040
        for ($day = 1; $day <= 31; $day++) {
            $dateStr = sprintf('2040-03-%02d', $day);
            $cDate = Carbon::parse($dateStr);
            if ($cDate->isSunday()) continue;

            $attendance = new StaffAttendance([
                'staff_id' => $this->staff->id,
                'attendance_date' => $dateStr,
                'status' => 'Present',
                'method' => 'manual',
            ]);
            $attendance->school_id = $this->school->id;
            $attendance->save();
        }

        // 2. Generate March 2040 Payroll
        $response = $this->actingAs($this->adminUser)
            ->post(route('school.payroll.generate'), [
                'month' => 'March',
                'year' => 2040,
            ]);

        $response->assertRedirect();

        $payroll = Payroll::where('month', 'March')->where('year', 2040)->first();
        $this->assertNotNull($payroll);
        $item = PayrollItem::where('payroll_id', $payroll->id)->where('staff_id', $this->staff->id)->first();

        // Madhya Pradesh Gross > 25,000 in March should trigger a ₹212.00 deduction.
        $this->assertEquals(212.00, (float) $item->pt_deduction);
    }

    /** @test */
    public function test_custom_state_professional_tax_calculation(): void
    {
        // 1. Define Custom PT salary
        $salary = new StaffSalary([
            'staff_id' => $this->staff->id,
            'basic_salary' => 20000.00,
            'earnings' => [],
            'deductions' => [],
            'enable_pf' => false,
            'enable_esi' => false,
            'enable_pt' => true,
            'pt_state' => 'Custom',
            'pt_amount' => 150.00,
            'enable_tds' => false,
        ]);
        $salary->school_id = $this->school->id;
        $salary->save();

        // Mock attendance: Present all working days in March 2040
        for ($day = 1; $day <= 31; $day++) {
            $dateStr = sprintf('2040-03-%02d', $day);
            $cDate = Carbon::parse($dateStr);
            if ($cDate->isSunday()) continue;

            $attendance = new StaffAttendance([
                'staff_id' => $this->staff->id,
                'attendance_date' => $dateStr,
                'status' => 'Present',
                'method' => 'manual',
            ]);
            $attendance->school_id = $this->school->id;
            $attendance->save();
        }

        // 2. Generate March 2040 Payroll
        $response = $this->actingAs($this->adminUser)
            ->post(route('school.payroll.generate'), [
                'month' => 'March',
                'year' => 2040,
            ]);

        $response->assertRedirect();

        $payroll = Payroll::where('month', 'March')->where('year', 2040)->first();
        $this->assertNotNull($payroll);
        $item = PayrollItem::where('payroll_id', $payroll->id)->where('staff_id', $this->staff->id)->first();

        // Flat amount specified in pt_amount should be applied.
        $this->assertEquals(150.00, (float) $item->pt_deduction);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\StaffAttendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveType;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\PayrollItem;
use Carbon\Carbon;

class HrmTestSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================================================
        // CONFIGURATION — adjust the school_id to match your existing school
        // =====================================================================
        $school = \App\Models\School::first();
        if (!$school) {
            $this->command->error('No school found! Please create a school first.');
            return;
        }
        $schoolId = $school->id;
        $this->command->info("Seeding HRM data for school: {$school->name} (ID: {$schoolId})");

        // =====================================================================
        // 1. DEPARTMENTS
        // =====================================================================
        $departments = ['Administration', 'Teaching', 'Accounts', 'Library', 'IT'];
        foreach ($departments as $dept) {
            Department::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $dept]
            );
        }
        $this->command->info('✅ Departments seeded: ' . count($departments));

        // =====================================================================
        // 2. DESIGNATIONS
        // =====================================================================
        $designations = ['Principal', 'Vice Principal', 'Senior Teacher', 'Junior Teacher', 'Accountant', 'Librarian', 'IT Admin', 'Receptionist'];
        foreach ($designations as $des) {
            Designation::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $des]
            );
        }
        $this->command->info('✅ Designations seeded: ' . count($designations));

        // =====================================================================
        // 3. LEAVE TYPES
        // =====================================================================
        $leaveTypes = [
            ['name' => 'Casual Leave', 'description' => '12 days per year', 'is_paid' => true],
            ['name' => 'Sick Leave', 'description' => '10 days per year', 'is_paid' => true],
            ['name' => 'Earned Leave', 'description' => '15 days per year', 'is_paid' => true],
            ['name' => 'Maternity Leave', 'description' => '90 days', 'is_paid' => true],
            ['name' => 'Unpaid Leave', 'description' => '30 days max', 'is_paid' => false],
        ];
        foreach ($leaveTypes as $lt) {
            LeaveType::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $lt['name']],
                ['description' => $lt['description'], 'is_paid' => $lt['is_paid']]
            );
        }
        $this->command->info('✅ Leave types seeded: ' . count($leaveTypes));

        // =====================================================================
        // 4. STAFF MEMBERS (with Users)
        // =====================================================================
        $staffData = [
            [
                'name' => 'Rajesh Kumar', 'email' => 'rajesh.kumar@test.com',
                'role' => 'teacher', 'designation' => 'Senior Teacher', 'department' => 'Teaching',
                'phone' => '9876543210', 'gender' => 'Male', 'salary' => 35000,
            ],
            [
                'name' => 'Priya Sharma', 'email' => 'priya.sharma@test.com',
                'role' => 'teacher', 'designation' => 'Junior Teacher', 'department' => 'Teaching',
                'phone' => '9876543211', 'gender' => 'Female', 'salary' => 28000,
            ],
            [
                'name' => 'Suresh Patel', 'email' => 'suresh.patel@test.com',
                'role' => 'accountant', 'designation' => 'Accountant', 'department' => 'Accounts',
                'phone' => '9876543212', 'gender' => 'Male', 'salary' => 25000,
            ],
            [
                'name' => 'Anita Verma', 'email' => 'anita.verma@test.com',
                'role' => 'librarian', 'designation' => 'Librarian', 'department' => 'Library',
                'phone' => '9876543213', 'gender' => 'Female', 'salary' => 22000,
            ],
            [
                'name' => 'Vikram Singh', 'email' => 'vikram.singh@test.com',
                'role' => 'teacher', 'designation' => 'Vice Principal', 'department' => 'Administration',
                'phone' => '9876543214', 'gender' => 'Male', 'salary' => 45000,
            ],
        ];

        $staffMembers = [];
        $counter = 1;
        foreach ($staffData as $sd) {
            $user = User::firstOrCreate(
                ['email' => $sd['email']],
                [
                    'name' => $sd['name'],
                    'password' => Hash::make('password123'),
                    'school_id' => $schoolId,
                    'user_type' => $sd['role'],
                ]
            );

            // Assign role
            if (!$user->hasRole($sd['role'])) {
                $user->assignRole($sd['role']);
            }

            $staff = Staff::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'school_id' => $schoolId,
                    'staff_id_card' => 'STAFF-' . str_pad($counter, 3, '0', STR_PAD_LEFT),
                    'designation' => $sd['designation'],
                    'department' => $sd['department'],
                    'phone' => $sd['phone'],
                    'gender' => $sd['gender'],
                    'date_of_joining' => Carbon::now()->subMonths(rand(3, 24)),
                    'date_of_birth' => Carbon::now()->subYears(rand(25, 50)),
                    'address' => 'Test Address, City',
                    'qualification' => 'M.Ed / B.Ed',
                    'work_experience' => rand(1, 15) . ' years',
                    'bank_name' => 'State Bank of India',
                    'bank_account_number' => '1234567890' . $counter,
                    'bank_ifsc_code' => 'SBIN000' . $counter,
                ]
            );

            // Salary structure
            StaffSalary::firstOrCreate(
                ['staff_id' => $staff->id],
                [
                    'school_id' => $schoolId,
                    'basic_salary' => $sd['salary'],
                    'earnings' => ['HRA' => round($sd['salary'] * 0.2), 'DA' => round($sd['salary'] * 0.1), 'TA' => 1500],
                    'deductions' => ['PF' => round($sd['salary'] * 0.12), 'ESI' => round($sd['salary'] * 0.0175)],
                ]
            );

            $staffMembers[] = $staff;
            $counter++;
        }
        $this->command->info('✅ Staff members seeded: ' . count($staffMembers));

        // =====================================================================
        // 5. STAFF ATTENDANCE (last 30 days)
        // =====================================================================
        $attendanceCount = 0;
        foreach ($staffMembers as $staff) {
            for ($i = 1; $i <= 25; $i++) {
                $date = Carbon::now()->subDays($i);
                if ($date->isWeekend()) continue;

                $status = (rand(1, 10) <= 8) ? 'present' : (rand(0, 1) ? 'absent' : 'half_day');
                StaffAttendance::firstOrCreate(
                    ['school_id' => $schoolId, 'staff_id' => $staff->id, 'attendance_date' => $date->format('Y-m-d')],
                    ['status' => $status, 'method' => 'manual']
                );
                $attendanceCount++;
            }
        }
        $this->command->info("✅ Staff attendance seeded: {$attendanceCount} records");

        // =====================================================================
        // 6. LEAVE REQUESTS
        // =====================================================================
        $leaveTypeIds = LeaveType::where('school_id', $schoolId)->pluck('id')->toArray();
        $leaveCount = 0;
        foreach ($staffMembers as $idx => $staff) {
            // Each staff gets 1-2 leave requests
            $numLeaves = rand(1, 2);
            for ($j = 0; $j < $numLeaves; $j++) {
                $startDate = Carbon::now()->subDays(rand(5, 60));
                $endDate = (clone $startDate)->addDays(rand(1, 3));
                $statuses = ['pending', 'approved', 'rejected'];

                LeaveRequest::firstOrCreate(
                    ['staff_id' => $staff->id, 'start_date' => $startDate->format('Y-m-d')],
                    [
                        'school_id' => $schoolId,
                        'leave_type_id' => $leaveTypeIds[array_rand($leaveTypeIds)],
                        'end_date' => $endDate->format('Y-m-d'),
                        'reason' => ['Family function', 'Medical emergency', 'Personal work', 'Out of station', 'Fever and cold'][$j + $idx] ?? 'Personal reason',
                        'status' => $statuses[array_rand($statuses)],
                    ]
                );
                $leaveCount++;
            }
        }
        $this->command->info("✅ Leave requests seeded: {$leaveCount}");

        // =====================================================================
        // 7. PAYROLL (last 2 months)
        // =====================================================================
        $months = [
            ['month' => Carbon::now()->subMonth()->format('F'), 'year' => Carbon::now()->subMonth()->year],
            ['month' => Carbon::now()->format('F'), 'year' => Carbon::now()->year],
        ];

        foreach ($months as $m) {
            $payroll = Payroll::firstOrCreate(
                ['school_id' => $schoolId, 'month' => $m['month'], 'year' => $m['year']],
                ['status' => 'generated']
            );

            foreach ($staffMembers as $staff) {
                $salary = StaffSalary::where('staff_id', $staff->id)->first();
                if (!$salary) continue;

                $totalDays = 30;
                $daysWorked = rand(22, 28);
                $basicSalary = $salary->basic_salary;
                $earnings = $salary->earnings ?? [];
                $deductions = $salary->deductions ?? [];
                $totalEarnings = $basicSalary + array_sum($earnings);
                $totalDeductions = array_sum($deductions);
                $attendanceDeduction = round(($totalDays - $daysWorked) / $totalDays * $basicSalary, 2);
                $netSalary = max(0, $totalEarnings - $totalDeductions - $attendanceDeduction);

                // First month paid, second month unpaid
                $isPaid = ($m['month'] === Carbon::now()->subMonth()->format('F'));

                PayrollItem::firstOrCreate(
                    ['payroll_id' => $payroll->id, 'staff_id' => $staff->id],
                    [
                        'basic_salary' => $basicSalary,
                        'total_days_in_month' => $totalDays,
                        'days_worked' => $daysWorked,
                        'earnings' => $earnings,
                        'deductions' => $deductions,
                        'attendance_deduction' => $attendanceDeduction,
                        'total_earnings' => $totalEarnings,
                        'total_deductions' => $totalDeductions,
                        'net_salary' => $netSalary,
                        'status' => $isPaid ? 'paid' : 'unpaid',
                        'payment_date' => $isPaid ? Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d') : null,
                    ]
                );
            }
            $this->command->info("✅ Payroll seeded: {$m['month']} {$m['year']}");
        }

        $this->command->newLine();
        $this->command->info('🎉 HRM test data seeding complete!');
        $this->command->info('   Login credentials for all test staff: password123');
        $this->command->newLine();
        $this->command->table(
            ['Name', 'Email', 'Role'],
            collect($staffData)->map(fn($s) => [$s['name'], $s['email'], $s['role']])->toArray()
        );
    }
}

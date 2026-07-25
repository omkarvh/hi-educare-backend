<?php

namespace Tests\Feature\Hr;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\User;

/**
 * Phase 1 — Complete employee record editing, plus Departments, Designations
 * and Staff Attendance.
 */
class HrStaffRecordTest extends HrTestCase
{
    public function test_admin_can_create_staff_with_employment_and_statutory_fields(): void
    {
        $email = 'new.teacher.' . uniqid() . '@example.test';
        $idCard = 'STF-' . strtoupper(uniqid());

        $response = $this->actingAs($this->admin)->post(route('school.staff.store'), [
            'name'            => 'Priya Menon',
            'email'           => $email,
            'role'            => 'teacher',
            'staff_id_card'   => $idCard,
            'designation'     => 'Senior Teacher',
            'department'      => 'Science',
            'gender'          => 'Female',
            'employment_type' => 'full_time',
            'pan_number'      => 'ABCDE1234F',
            'aadhaar_number'  => '111122223333',
            'blood_group'     => 'B+',
            'status'          => 'active',
        ]);

        $response->assertRedirect(route('school.staff.index'));

        $this->assertDatabaseHas('users', ['email' => $email, 'school_id' => $this->school->id]);
        $this->assertDatabaseHas('staff', [
            'staff_id_card'   => $idCard,
            'school_id'       => $this->school->id,
            'designation'     => 'Senior Teacher',
            'employment_type' => 'full_time',
            'pan_number'      => 'ABCDE1234F',
            'blood_group'     => 'B+',
        ]);

        // The created user must carry the assigned role.
        $user = User::where('email', $email)->first();
        $this->assertTrue($user->hasRole('teacher'));
    }

    public function test_staff_update_persists_lifecycle_and_statutory_changes(): void
    {
        $staff = $this->makeStaff();

        $response = $this->actingAs($this->admin)->put(
            route('school.staff.update', $staff),
            $this->staffUpdatePayload($staff, [
                'designation' => 'Head of Department',
                'status'      => 'on_leave',
                'uan_number'  => '100200300400',
                'employment_type' => 'probation',
            ])
        );

        $response->assertRedirect(route('school.staff.index'));
        $staff->refresh();
        $this->assertSame('Head of Department', $staff->designation);
        $this->assertSame('on_leave', $staff->status);
        $this->assertSame('100200300400', $staff->uan_number);
        $this->assertSame('probation', $staff->employment_type);
    }

    public function test_reporting_manager_cannot_be_self(): void
    {
        $staff = $this->makeStaff(['designation' => 'Original Title']);

        $response = $this->actingAs($this->admin)->put(
            route('school.staff.update', $staff),
            $this->staffUpdatePayload($staff, [
                'designation'          => 'Changed Title',
                'reporting_manager_id' => $staff->id, // self-reference is invalid
            ])
        );

        $response->assertSessionHasErrors('reporting_manager_id');
        // Nothing should have been written.
        $this->assertSame('Original Title', $staff->fresh()->designation);
    }

    public function test_employee_code_is_unique_per_school(): void
    {
        $first = $this->makeStaff(['employee_code' => 'EMP-DUP-' . uniqid()]);
        $code = $first->employee_code;
        $second = $this->makeStaff();

        $response = $this->actingAs($this->admin)->put(
            route('school.staff.update', $second),
            $this->staffUpdatePayload($second, ['employee_code' => $code])
        );

        $response->assertSessionHasErrors('employee_code');
        $this->assertNull($second->fresh()->employee_code);
    }

    public function test_reporting_manager_relation_resolves(): void
    {
        $manager = $this->makeStaff(['designation' => 'Principal']);
        $report = $this->makeStaff();

        $this->actingAs($this->admin)->put(
            route('school.staff.update', $report),
            $this->staffUpdatePayload($report, ['reporting_manager_id' => $manager->id])
        );

        $this->assertSame($manager->id, $report->fresh()->reporting_manager_id);
        $this->assertTrue($manager->fresh()->reports->contains($report->id));
    }

    // ---- Departments --------------------------------------------------------

    public function test_department_create_and_duplicate_is_rejected(): void
    {
        $name = 'Robotics ' . uniqid();

        $this->actingAs($this->admin)->post(route('school.departments.store'), ['name' => $name])
            ->assertRedirect();
        $this->assertDatabaseHas('departments', ['name' => $name, 'school_id' => $this->school->id]);

        // Duplicate within the same school is rejected.
        $this->actingAs($this->admin)->post(route('school.departments.store'), ['name' => $name])
            ->assertSessionHasErrors('name');
        $this->assertSame(1, Department::where('school_id', $this->school->id)->where('name', $name)->count());
    }

    public function test_department_in_use_cannot_be_deleted(): void
    {
        $name = 'Assigned Dept ' . uniqid();
        $dept = Department::create(['school_id' => $this->school->id, 'name' => $name]);
        $this->makeStaff(['department' => $name]);

        $this->actingAs($this->admin)->delete(route('school.departments.destroy', $dept))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $dept->id]);
    }

    // ---- Designations -------------------------------------------------------

    public function test_designation_in_use_cannot_be_deleted(): void
    {
        $name = 'Assigned Role ' . uniqid();
        $designation = Designation::create(['school_id' => $this->school->id, 'name' => $name]);
        $this->makeStaff(['designation' => $name]);

        $this->actingAs($this->admin)->delete(route('school.designations.destroy', $designation))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('designations', ['id' => $designation->id]);
    }

    // ---- Attendance ---------------------------------------------------------

    public function test_bulk_attendance_marking_creates_records(): void
    {
        $staff = $this->makeStaff();
        $date = '2040-09-10';

        $response = $this->actingAs($this->admin)->post(route('school.staff-attendance.store'), [
            'date'           => $date,
            'selected_staff' => [$staff->id],
            'attendances'    => [$staff->id => 'Present'],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('staff_attendances', [
            'staff_id'        => $staff->id,
            'attendance_date' => $date,
            'status'          => 'Present',
            'method'          => 'manual',
        ]);
    }

    public function test_attendance_detail_update_records_punch_times(): void
    {
        $staff = $this->makeStaff();
        $date = '2040-09-11';

        $this->actingAs($this->admin)->post(route('school.staff-attendance.update-detail'), [
            'staff_id'        => $staff->id,
            'attendance_date' => $date,
            'status'          => 'Late',
            'punch_in_time'   => '09:45',
            'remarks'         => 'Traffic',
        ])->assertRedirect();

        $record = StaffAttendance::where('staff_id', $staff->id)->where('attendance_date', $date)->first();
        $this->assertNotNull($record);
        $this->assertSame('Late', $record->status);
        $this->assertStringContainsString('09:45', (string) $record->punch_in_time);
    }

    public function test_staff_without_manage_permission_is_forbidden(): void
    {
        $plainUser = $this->makeUser('teacher', 'plain');

        $this->actingAs($plainUser)->post(route('school.staff.store'), [
            'name'          => 'Should Fail',
            'email'         => 'fail.' . uniqid() . '@example.test',
            'role'          => 'teacher',
            'staff_id_card' => 'STF-' . strtoupper(uniqid()),
            'designation'   => 'Teacher',
            'gender'        => 'Male',
        ])->assertForbidden();
    }
}

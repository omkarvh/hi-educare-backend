<?php

namespace Tests\Feature\Hr;

use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Shared scaffolding for the Human Resource module feature tests.
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction — nothing persists. Mirrors the override used by
 * {@see \Tests\Feature\InventoryModuleTest}.
 */
abstract class HrTestCase extends TestCase
{
    use DatabaseTransactions;

    /** Every HR permission the module gates on. */
    protected const HR_PERMISSIONS = [
        'hr.dashboard.view',
        'hr.staff.view',
        'hr.staff.manage',
        'hr.promotion.manage',
        'hr.payroll.manage',
        'hr.leave.approve',
        'hr.leave.apply',
        'hr.staff_attendance.manage',
        'hr.appraisal.manage',
        'hr.appraisal.review',
        'hr.appraisal.view',
        'hr.loans.manage',
    ];

    protected School $school;
    protected User $admin;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        $this->admin = $this->makeUser('school_admin', 'hr_admin');
        $this->grantHrPermissions($this->admin);
    }

    /**
     * Create a User scoped to the test school with the given role.
     */
    protected function makeUser(string $role, string $prefix = 'hr_user'): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::create([
            'name'      => ucfirst($prefix),
            'email'     => $prefix . '_' . uniqid() . '@example.test',
            'password'  => bcrypt('password123'),
            'user_type' => $role,
            'school_id' => $this->school->id,
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * Grant every HR permission directly to a user (creating any missing
     * permission rows first) so tests do not depend on role-seeding state.
     */
    protected function grantHrPermissions(User $user): void
    {
        foreach (self::HR_PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->givePermissionTo(self::HR_PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Create a Staff member (with its backing User) in the test school.
     */
    protected function makeStaff(array $overrides = []): Staff
    {
        $staffUser = $this->makeUser($overrides['role'] ?? 'teacher', 'staff');

        return Staff::create(array_merge([
            'school_id'       => $this->school->id,
            'user_id'         => $staffUser->id,
            'staff_id_card'   => 'STF-' . strtoupper(uniqid()),
            'designation'     => 'Teacher',
            'department'      => 'Academic',
            'gender'          => 'Male',
            'phone'           => '9990001112',
            'date_of_joining' => now()->subYear()->toDateString(),
            'date_of_birth'   => now()->subYears(30)->toDateString(),
            'status'          => 'active',
        ], collect($overrides)->except('role')->all()));
    }

    /**
     * Build a complete, valid payload for the staff update endpoint, seeded
     * from an existing staff record so only the overridden fields change.
     */
    protected function staffUpdatePayload(Staff $staff, array $overrides = []): array
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        return array_merge([
            'name'          => $staff->user->name,
            'email'         => $staff->user->email,
            'role'          => 'teacher',
            'staff_id_card' => $staff->staff_id_card,
            'designation'   => $staff->designation,
            'department'    => $staff->department,
            'gender'        => $staff->gender ?: 'Male',
            'status'        => $staff->status ?: 'active',
        ], $overrides);
    }
}

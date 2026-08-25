<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * TC & Exit Management — Slice 1.
 *
 * Marking a student as permanently left is a stronger act than a temporary
 * hold: it closes the enrollment, drops them off the roster and frees a plan
 * seat. It gets its own permission so a school can let front-desk staff suspend
 * a student without letting them strike one off the register.
 *
 * Backfilled to everyone who can already disable students, so nobody loses a
 * capability they had the day before this shipped.
 *
 * @see docs/student-exit-tc-plan.md §8
 */
return new class extends Migration
{
    private string $permission = 'student.exit.manage';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission]);

        foreach (Permission::whereIn('name', ['student.disable.manage'])->get() as $perm) {
            foreach ($perm->roles as $role) {
                $role->givePermissionTo($this->permission);
            }
            foreach ($perm->users as $user) {
                $user->givePermissionTo($this->permission);
            }
        }

        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

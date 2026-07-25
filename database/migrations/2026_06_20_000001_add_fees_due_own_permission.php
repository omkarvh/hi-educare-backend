<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Scoped due-fees visibility for the staff app.
 *
 * `fees.due.view` (existing) = whole-school due-fees report (web + app), for
 * admins / accountants. This adds `fees.due.view.own` for classroom teachers:
 * the staff-app ClassFeesDueController hard-scopes those users to their own
 * allotted sections. Kept as a SEPARATE permission on purpose — granting
 * teachers `fees.due.view` would expose the unscoped web report to them.
 */
return new class extends Migration
{
    private string $permission = 'fees.due.view.own';

    /** Roles that should be able to follow up on their own class's dues. */
    private array $teacherRoles = ['teacher', 'class_teacher', 'coordinator'];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission, 'guard_name' => 'web']);

        foreach ($this->teacherRoles as $name) {
            foreach (Role::where('name', $name)->where('guard_name', 'web')->get() as $role) {
                $role->givePermissionTo($this->permission);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if ($perm = Permission::where('name', $this->permission)->first()) {
            $perm->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

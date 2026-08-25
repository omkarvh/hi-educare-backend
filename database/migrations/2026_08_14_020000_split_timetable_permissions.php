<?php

declare(strict_types=1);

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Database\Migrations\Migration;

/**
 * Split the overloaded `academics.timetable.manage` permission into three tiers.
 *
 * Historically ONE permission gated the whole timetable module, and the teacher
 * role held it — so a teacher could not only edit their own section's grid but also
 * manage school-wide Period Sets / shifts, load rules and substitutions. That is an
 * admin-level power in a teacher's hands (the same class of bug the QR-scanner
 * migration `2026_08_02_120000` fixed for attendance marking).
 *
 * New tiers:
 *   academics.timetable.view   — read-only surfaces (teacher schedules, printable
 *                                exports, master grid). Teachers get THIS.
 *   academics.timetable.manage — edit the class-timetable BUILDER grid. Admin /
 *                                coordinator only. Teachers lose it (view-only).
 *   academics.timetable.setup  — structural config: Period Sets (shifts), periods,
 *                                load rules, substitutions. Admin-only, never a teacher.
 *
 * Every role that currently holds `manage` gains `view` so its read surfaces keep
 * working under the new gating; only the teacher role is downgraded to view-only.
 * school_admin additionally gains `setup`.
 */
return new class extends Migration
{
    private array $newPermissions = [
        'academics.timetable.view',
        'academics.timetable.setup',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->newPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Any role that could manage timetables should still be able to VIEW them
        // under the stricter gating (Teacher View / print / master moved to `view`).
        $rolesWithManage = Role::whereHas('permissions', fn($q) => $q->where('name', 'academics.timetable.manage'))->get();
        foreach ($rolesWithManage as $role) {
            $role->givePermissionTo('academics.timetable.view');
        }

        // Admins own the structural configuration (shifts, periods, load rules, cover).
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(['academics.timetable.view', 'academics.timetable.setup']);
        }

        // Teachers become view-only: keep the read surfaces, drop grid editing.
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->givePermissionTo('academics.timetable.view');
            if ($teacher->hasPermissionTo('academics.timetable.manage')) {
                $teacher->revokePermissionTo('academics.timetable.manage');
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Restore the teacher's original grid-editing grant.
        if ($teacher = Role::where('name', 'teacher')->first()) {
            if (Permission::where('name', 'academics.timetable.manage')->exists()) {
                $teacher->givePermissionTo('academics.timetable.manage');
            }
        }

        Permission::whereIn('name', $this->newPermissions)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

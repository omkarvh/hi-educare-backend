<?php

declare(strict_types=1);

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Database\Migrations\Migration;

/**
 * Scoped-marking permissions for the staff-app QR scanner ("Plan B", §4A of
 * docs/qr-attendance-staff-app-scanner-plan.md).
 *
 * The original module shipped a single `qr_attendance.mark` (whole-school) grant to
 * teachers as well as admins/receptionists. For a mobile scanner that a teacher
 * carries on a personal phone that is unsafe: a teacher could mark ANY child in the
 * school, and could scan staff cards (self / buddy punching). This migration splits
 * marking into three intents:
 *
 *   qr_attendance.mark        — GATE mode: any student, whole school (admin, front desk).
 *   qr_attendance.mark.own    — CLASSROOM mode: only the teacher's allotted sections
 *                               (clamped server-side to getAllottedSectionIds()).
 *   qr_attendance.mark.staff  — may mark STAFF attendance via the scanner (admin only,
 *                               and never yourself — see QrPunchCoordinator).
 *
 * Teachers are moved from `mark` (whole school) to `mark.own` (own sections). Admins
 * keep `mark` and additionally gain `mark.staff`. Receptionists (front desk = gate)
 * keep `mark`. Nothing here touches the menu or plan features — the module key and
 * sidebar already exist from the 2026_06_11_100100 migration.
 */
return new class extends Migration
{
    private array $newPermissions = [
        'qr_attendance.mark.own',
        'qr_attendance.mark.staff',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->newPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Admin: gate + staff marking (already holds qr_attendance.mark from the
        // original module migration).
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(['qr_attendance.mark.own', 'qr_attendance.mark.staff']);
        }

        // Teacher: scoped classroom marking only. Drop the whole-school grant so a
        // teacher can never mark a child outside their allotted sections.
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->givePermissionTo('qr_attendance.mark.own');
            if ($teacher->hasPermissionTo('qr_attendance.mark')) {
                $teacher->revokePermissionTo('qr_attendance.mark');
            }
        }

        // Receptionist stays a whole-school gate operator (keeps qr_attendance.mark).

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Restore the teacher's original whole-school grant.
        if ($teacher = Role::where('name', 'teacher')->first()) {
            if (Permission::where('name', 'qr_attendance.mark')->exists()) {
                $teacher->givePermissionTo('qr_attendance.mark');
            }
        }

        Permission::whereIn('name', $this->newPermissions)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

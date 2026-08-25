<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Remove the web QR kiosk from teachers.
 *
 * Teachers are now section-scoped (they hold `qr_attendance.mark.own`, not the
 * whole-school `qr_attendance.mark`) and scan via the staff-app scanner, which enforces
 * their section scope + geofence. The shared desktop kiosk, by contrast, has no scope or
 * geofence enforcement and no camera advantage for a teacher — and after the scoping
 * change the teacher's kiosk punch button 403s anyway (a dead button under a menu that
 * still showed).
 *
 * So: drop the teacher role's QR menu entries and revoke the two web-kiosk-only
 * permissions (`qr_attendance.view` = open the kiosk, `qr_attendance.report` =
 * whole-school report, which teachers should not see anyway). **`qr_attendance.mark.own`
 * is kept** — the app scanner depends on it.
 */
return new class extends Migration
{
    private array $webKioskPerms = ['qr_attendance.view', 'qr_attendance.report'];

    public function up(): void
    {
        $teacher = Role::where('name', 'teacher')->first();
        if (!$teacher) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Remove every QR menu row (group + children) for the teacher role.
        $qrMenuIds = MasterMenuItem::where('module_key', 'qr_attendance')->pluck('id');
        RoleMenuStructure::where('role_id', $teacher->id)
            ->whereIn('master_menu_item_id', $qrMenuIds)
            ->delete();

        // 2. Revoke the web-kiosk-only permissions; keep qr_attendance.mark.own (app).
        foreach ($this->webKioskPerms as $perm) {
            if ($teacher->hasPermissionTo($perm)) {
                $teacher->revokePermissionTo($perm);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $teacher = Role::where('name', 'teacher')->first();
        if (!$teacher) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Restore the permissions (the reversible part that matters).
        foreach ($this->webKioskPerms as $perm) {
            if (\Spatie\Permission\Models\Permission::where('name', $perm)->exists()) {
                $teacher->givePermissionTo($perm);
            }
        }

        // Best-effort: re-attach the QR group + the index & report children for teachers,
        // mirroring the original wiring migrations.
        $parent = MasterMenuItem::where('name', 'QR Code Attendance')->first();
        if ($parent) {
            $managementHeader = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->first();
            $headerStructureId = $managementHeader
                ? optional(RoleMenuStructure::where('role_id', $teacher->id)
                    ->where('master_menu_item_id', $managementHeader->id)
                    ->whereNull('parent_id')->first())->id
                : null;

            $parentStructure = RoleMenuStructure::firstOrCreate(
                ['role_id' => $teacher->id, 'master_menu_item_id' => $parent->id, 'parent_id' => $headerStructureId],
                ['order' => (int) RoleMenuStructure::where('role_id', $teacher->id)->where('parent_id', $headerStructureId)->max('order') + 1]
            );

            foreach (['school.qr-attendance.index', 'school.qr-attendance.report'] as $i => $route) {
                if ($child = MasterMenuItem::where('route', $route)->first()) {
                    RoleMenuStructure::firstOrCreate(
                        ['role_id' => $teacher->id, 'master_menu_item_id' => $child->id, 'parent_id' => $parentStructure->id],
                        ['order' => $i + 1]
                    );
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * QR Scan Audit Log (evidence viewer for the staff-app scanner).
 *
 * Deliberately gated tighter than the attendance report: the audit trail exposes
 * forensic device / GPS / IP data and blocked attempts, so it is **admin-only**
 * (`qr_attendance.audit` → school_admin), NOT the teacher-visible
 * `qr_attendance.report`.
 *
 *   1. Permission `qr_attendance.audit` (school_admin only).
 *   2. Sidebar item "QR Scan Audit" (route school.qr-attendance.audit) under the
 *      existing "QR Code Attendance" group for school_admin.
 * Idempotent — mirrors 2026_06_11_100200_add_qr_attendance_report_permission_and_menu.
 */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'qr_attendance.audit', 'guard_name' => 'web']);
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo('qr_attendance.audit');
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.qr-attendance.audit'],
            [
                'name'       => 'QR Scan Audit',
                'module_key' => 'qr_attendance',
                'icon'       => 'fas fa-fw fa-shield-alt',
                'is_header'  => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'QR Code Attendance')->first();
        if (!$parent) {
            return;
        }

        // Only school_admin sees the audit log.
        $admin = Role::where('name', 'school_admin')->first();
        if (!$admin) {
            return;
        }

        $parentStructure = RoleMenuStructure::where('role_id', $admin->id)
            ->where('master_menu_item_id', $parent->id)
            ->first();
        if (!$parentStructure) {
            return;
        }

        RoleMenuStructure::firstOrCreate(
            [
                'role_id'             => $admin->id,
                'master_menu_item_id' => $item->id,
                'parent_id'           => $parentStructure->id,
            ],
            [
                'order' => (int) RoleMenuStructure::where('role_id', $admin->id)
                    ->where('parent_id', $parentStructure->id)->max('order') + 1,
            ]
        );
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.qr-attendance.audit')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', 'qr_attendance.audit')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

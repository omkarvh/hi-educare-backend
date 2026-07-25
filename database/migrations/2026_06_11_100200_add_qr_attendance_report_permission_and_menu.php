<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the QR Attendance Report:
 *   1. Permission `qr_attendance.report` (granted to admin + receptionist + teacher).
 *   2. Sidebar item "QR Attendance Report" (route school.qr-attendance.report) under
 *      the existing "QR Code Attendance" group for those roles.
 * Idempotent — safe to re-run and to apply to existing clients via `php artisan migrate`.
 */
return new class extends Migration
{
    private array $roles = ['school_admin', 'receptionist', 'teacher'];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'qr_attendance.report']);
        foreach ($this->roles as $roleName) {
            if ($role = Role::where('name', $roleName)->first()) {
                $role->givePermissionTo('qr_attendance.report');
            }
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.qr-attendance.report'],
            [
                'name'       => 'QR Attendance Report',
                'module_key' => 'qr_attendance',
                'icon'       => 'fas fa-fw fa-chart-bar',
                'is_header'  => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'QR Code Attendance')->first();
        if (!$parent) {
            return;
        }

        foreach ($this->roles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (!$parentStructure) {
                continue;
            }

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $parentStructure->id)->max('order') + 1,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.qr-attendance.report')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', 'qr_attendance.report')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gate Pass — permissions, gate/security role, and sidebar entry (P0 of
 * docs/gate-pass-module-plan.md).
 *
 * Permission split matters here, because a gate pass authorises a child out of the
 * building:
 *   - `request`  a class teacher may *raise* a request — for their own class only, which
 *                the controller enforces. They may never approve or issue one.
 *   - `manage`   office staff create / edit / cancel any pass.
 *   - `approve`  the authority signature.
 *   - `verify`   the gate itself: scan out / scan in. Nothing else.
 *
 * A `security` role is seeded because most installs have no user type that maps to the
 * gate, and handing the guard a receptionist login would give them the whole front office.
 *
 * Idempotent — follows 2026_08_02_122000_add_qr_scan_audit_permission_and_menu.
 */
return new class extends Migration
{
    /** permission => roles that receive it. */
    private const GRANTS = [
        'frontoffice.gatepass.view' => ['school_admin', 'receptionist', 'teacher', 'security'],
        'frontoffice.gatepass.request' => ['school_admin', 'receptionist', 'teacher'],
        'frontoffice.gatepass.manage' => ['school_admin', 'receptionist'],
        'frontoffice.gatepass.approve' => ['school_admin', 'receptionist'],
        'frontoffice.gatepass.verify' => ['school_admin', 'receptionist', 'security'],
        'frontoffice.gatepass.report' => ['school_admin'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // The gate/security role — only ever sees gate passes.
        Role::firstOrCreate(['name' => 'security', 'guard_name' => 'web']);

        foreach (self::GRANTS as $permission => $roles) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);

            foreach ($roles as $roleName) {
                if ($role = Role::where('name', $roleName)->first()) {
                    $role->givePermissionTo($permission);
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.front-office.gate-passes.index'],
            [
                'name' => 'Gate Passes',
                'module_key' => 'front_office',
                'icon' => 'fas fa-fw fa-door-open',
                'is_header' => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Front Office')->first();
        if (! $parent) {
            return;
        }

        // Attach under Front Office for every role that already has that group, rather
        // than naming roles here — schools reorder their own sidebars.
        $parentStructures = RoleMenuStructure::where('master_menu_item_id', $parent->id)->get();

        foreach ($parentStructures as $parentStructure) {
            RoleMenuStructure::firstOrCreate(
                [
                    'role_id' => $parentStructure->role_id,
                    'master_menu_item_id' => $item->id,
                    'parent_id' => $parentStructure->id,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $parentStructure->role_id)
                        ->where('parent_id', $parentStructure->id)
                        ->max('order') + 1,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.front-office.gate-passes.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', array_keys(self::GRANTS))->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // The `security` role is intentionally left in place: a school may have assigned
        // real users to it, and dropping it would silently strip their access.
    }
};

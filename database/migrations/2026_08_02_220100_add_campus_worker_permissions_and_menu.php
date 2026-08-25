<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Campus Workers — permissions + sidebar entry (W1 of docs/campus-workers-plan.md).
 *
 * Note there is no `worker.verify` permission: gate scanning of a worker badge reuses
 * `frontoffice.gatepass.verify`, because the guard must not need to know whether they are
 * scanning a gate pass or a worker badge. One scanner, one screen, one permission.
 *
 * Idempotent — mirrors 2026_08_02_190000.
 */
return new class extends Migration
{
    private const GRANTS = [
        'frontoffice.worker.view' => ['school_admin', 'receptionist', 'security'],
        'frontoffice.worker.manage' => ['school_admin', 'receptionist'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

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
            ['route' => 'school.front-office.campus-workers.index'],
            [
                'name' => 'Campus Workers',
                'module_key' => 'front_office',
                'icon' => 'fas fa-fw fa-hard-hat',
                'is_header' => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Front Office')->first();
        if (! $parent) {
            return;
        }

        // Attach for every role that already has the Front Office group, rather than
        // naming roles here — schools reorder their own sidebars.
        foreach (RoleMenuStructure::where('master_menu_item_id', $parent->id)->get() as $parentStructure) {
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
        if ($item = MasterMenuItem::where('route', 'school.front-office.campus-workers.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', array_keys(self::GRANTS))->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

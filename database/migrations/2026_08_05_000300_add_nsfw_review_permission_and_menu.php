<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use App\Support\AdminMenuCache;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * School-admin "Content Safety" panel — permission + sidebar link under the
 * existing "Settings & Billing" group. Reviewing flagged uploads is an admin
 * capability; the permission is granted to school_admin only (NOT teachers).
 * Idempotent; mirrors add_parents_menu_item.
 */
return new class extends Migration
{
    private string $permission = 'nsfw.review';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission]);

        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.nsfw.index'],
            [
                'name'      => 'Content Safety',
                'icon'      => 'fas fa-fw fa-shield-alt',
                'is_header' => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Settings & Billing')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Settings & Billing')->first();
        if (! $parent) {
            AdminMenuCache::bump();
            return;
        }

        foreach (['school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (! $parentStructure) {
                continue;
            }

            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentStructure->id)
                ->max('order');

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                ['order' => $order + 1]
            );
        }

        AdminMenuCache::bump();
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.nsfw.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AdminMenuCache::bump();
    }
};

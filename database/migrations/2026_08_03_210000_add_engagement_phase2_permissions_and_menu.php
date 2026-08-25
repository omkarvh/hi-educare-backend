<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Engagement Phase 2 (auto-send) wiring: the `engagement.manage` permission
 * (birthday/festival auto-send config + managers) and three sidebar children
 * under the existing "Engagement" group — Birthday Manager, Festival Greetings,
 * Auto-send Settings.
 *
 * NB: master_menu_items.name is globally UNIQUE — these three names were checked
 * free before shipping (same lesson as "Card Designs" → "Creatives").
 */
return new class extends Migration
{
    private array $permissions = ['engagement.manage'];

    private array $children = [
        'Birthday Manager'   => ['route' => 'school.engagement.birthdays.index', 'icon' => 'fas fa-fw fa-birthday-cake'],
        'Festival Greetings' => ['route' => 'school.engagement.festivals.index', 'icon' => 'fas fa-fw fa-gift'],
        'Auto-send Settings' => ['route' => 'school.engagement.settings.edit',   'icon' => 'fas fa-fw fa-sliders-h'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Engagement'],
            ['route' => null, 'module_key' => 'engagement', 'icon' => 'fas fa-fw fa-bullhorn', 'is_header' => false]
        );

        $childItems = [];
        foreach ($this->children as $name => $meta) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $meta['route']],
                ['name' => $name, 'module_key' => 'engagement', 'icon' => $meta['icon'], 'is_header' => false]
            );
        }

        $modulesHeader = MasterMenuItem::where('name', 'MODULES')->where('is_header', true)->first();

        foreach (['school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $headerStructureId = null;
            if ($modulesHeader) {
                $headerStructureId = optional(
                    RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $modulesHeader->id)
                        ->whereNull('parent_id')->first()
                )->id;
            }

            $parentStructure = RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $parent->id,
                    'parent_id'           => $headerStructureId,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $headerStructureId)->max('order') + 1,
                ]
            );

            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentStructure->id)->max('order');

            foreach ($childItems as $childItem) {
                $order++;
                RoleMenuStructure::firstOrCreate(
                    [
                        'role_id'             => $role->id,
                        'master_menu_item_id' => $childItem->id,
                        'parent_id'           => $parentStructure->id,
                    ],
                    ['order' => $order]
                );
            }
        }
    }

    public function down(): void
    {
        $routes = array_map(fn ($c) => $c['route'], $this->children);
        $itemIds = MasterMenuItem::whereIn('route', $routes)->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

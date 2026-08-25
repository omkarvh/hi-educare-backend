<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\Plan;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Self-contained wiring for the Engagement & Creatives module (Phase 1 —
 * Creatives / designs surface):
 *   1. Permission engagement.design.manage + admin grant.
 *   2. Sidebar group "Engagement" under the MODULES header with the one Phase-1
 *      child that has a live route (Card Designs). Later phases add children
 *      (Birthday Manager, Feed, …) via their own migrations.
 *   3. Adds the `engagement` module key to every plan's feature list so the
 *      module_key-gated menu (and `module:engagement` route middleware) surfaces
 *      — no live school loses it; only NEW plans can omit it.
 *
 * Mirrors the shipped Surveys wiring migration (…100001_add_survey_…).
 */
return new class extends Migration
{
    private array $permissions = [
        'engagement.design.manage', // create / edit / delete birthday & festival designs
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permissions.
        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Menu palette items.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Engagement'],
            ['route' => null, 'module_key' => 'engagement', 'icon' => 'fas fa-fw fa-bullhorn', 'is_header' => false]
        );

        // NB: master_menu_items.name is globally UNIQUE. "Card Designs" is
        // already owned by the ID Cards module, so this child is named
        // "Creatives" (reads as Engagement → Creatives in the sidebar).
        $cardDesigns = MasterMenuItem::firstOrCreate(
            ['route' => 'school.engagement.designs.index'],
            ['name' => 'Creatives', 'module_key' => 'engagement', 'icon' => 'fas fa-fw fa-palette', 'is_header' => false]
        );

        // 3. Attach the group to school_admin under the MODULES header (or top-level).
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
                        ->whereNull('parent_id')
                        ->first()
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

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $cardDesigns->id,
                    'parent_id'           => $parentStructure->id,
                ],
                ['order' => 1]
            );
        }

        // 4. Add `engagement` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('engagement', $features, true)) {
                $features[] = 'engagement';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'engagement')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('engagement', $features, true)) {
                $plan->features = array_values(array_diff($features, ['engagement']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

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
 * Self-contained wiring for the CCTV / Live Surveillance module (Slice 1 —
 * Camera Wall surface). The camera fleet already exists as
 * `biometric_devices` rows with push_mode='camera' (RTSP → MediaMTX → HLS);
 * this migration promotes live-view into its own badged, plan-gated module so a
 * buyer can see "CCTV" in the sidebar rather than it hiding inside Biometric.
 *
 *   1. Permission cctv.view + school_admin grant. (cctv.view.own — teacher
 *      class-scoped — lands in Slice 2 once cameras carry a class_id.)
 *   2. Sidebar group "CCTV" under the MODULES header with the one Slice-1 child
 *      that has a live route (Camera Wall → school.cctv.wall). Later slices add
 *      children (parent view settings, recordings, …) via their own migrations.
 *   3. Adds the `cctv` module key to every plan's feature list so the
 *      module_key-gated menu (and `module:cctv` route middleware) surfaces — no
 *      live school loses it; only NEW plans can omit it.
 *
 * Mirrors the shipped Engagement wiring migration
 * (…140040_add_engagement_permissions_menu_and_plan_feature).
 */
return new class extends Migration
{
    private array $permissions = [
        'cctv.view', // view live camera feeds (all school cameras)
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

        // 2. Menu palette items. master_menu_items.name is globally UNIQUE;
        //    "CCTV" and "Camera Wall" are both free.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'CCTV'],
            ['route' => null, 'module_key' => 'cctv', 'icon' => 'fas fa-fw fa-video', 'is_header' => false]
        );

        $wall = MasterMenuItem::firstOrCreate(
            ['route' => 'school.cctv.wall'],
            ['name' => 'Camera Wall', 'module_key' => 'cctv', 'icon' => 'fas fa-fw fa-th-large', 'is_header' => false]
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
                    'master_menu_item_id' => $wall->id,
                    'parent_id'           => $parentStructure->id,
                ],
                ['order' => 1]
            );
        }

        // 4. Add `cctv` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('cctv', $features, true)) {
                $features[] = 'cctv';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'cctv')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('cctv', $features, true)) {
                $plan->features = array_values(array_diff($features, ['cctv']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

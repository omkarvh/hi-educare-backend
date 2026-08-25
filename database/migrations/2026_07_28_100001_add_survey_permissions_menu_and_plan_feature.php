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
 * Self-contained wiring for the Feedback & Surveys module (P0):
 *   1. Permissions + role grants (admin builds/publishes; staff & teachers respond).
 *   2. Sidebar group "Surveys & Feedback" with the P0 children that have live
 *      routes (All Surveys, My Surveys).
 *   3. Adds the `survey` module key to every plan's feature list so the
 *      module_key-gated menu (and `module:survey` route middleware) surfaces.
 *
 * Mirrors the shipped Continuous Assessment wiring migration (…130003_add_assessment_…).
 */
return new class extends Migration
{
    private array $permissions = [
        'survey.view',     // see the survey list + results (admin)
        'survey.create',   // build / edit surveys
        'survey.publish',  // publish / close (send to recipients)
        'survey.respond',  // answer a survey addressed to me
    ];

    /** Admin: full builder + publish + can also respond. */
    private array $adminPermissions = [
        'survey.view', 'survey.create', 'survey.publish', 'survey.respond',
    ];

    /** Staff & teachers: respond only in P0. */
    private array $responderPermissions = ['survey.respond'];

    private array $roleChildren = [
        'school_admin' => ['All Surveys', 'My Surveys'],
        'teacher'      => ['My Surveys'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permissions.
        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->adminPermissions);
        }
        foreach (['teacher', 'staff', 'accountant', 'librarian'] as $roleName) {
            if ($role = Role::where('name', $roleName)->first()) {
                $role->givePermissionTo($this->responderPermissions);
            }
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Menu palette items.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Surveys & Feedback'],
            ['route' => null, 'module_key' => 'survey', 'icon' => 'fas fa-fw fa-poll', 'is_header' => false]
        );

        $children = [
            'All Surveys' => 'school.survey.index',
            'My Surveys'  => 'school.survey.mine',
        ];
        $childIcons = [
            'All Surveys' => 'fas fa-fw fa-list-ul',
            'My Surveys'  => 'fas fa-fw fa-inbox',
        ];
        $childItems = [];
        foreach ($children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'survey', 'icon' => $childIcons[$name], 'is_header' => false]
            );
        }

        // 3. Attach the group to each role under the MANAGEMENT header (or top-level).
        $managementHeader = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->first();

        foreach ($this->roleChildren as $roleName => $childNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $headerStructureId = null;
            if ($managementHeader) {
                $headerStructureId = optional(
                    RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $managementHeader->id)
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

            $order = 1;
            foreach ($childNames as $childName) {
                $childItem = $childItems[$childName] ?? null;
                if (!$childItem) {
                    continue;
                }
                RoleMenuStructure::firstOrCreate(
                    [
                        'role_id'             => $role->id,
                        'master_menu_item_id' => $childItem->id,
                        'parent_id'           => $parentStructure->id,
                    ],
                    ['order' => $order]
                );
                $order++;
            }
        }

        // 4. Add `survey` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('survey', $features, true)) {
                $features[] = 'survey';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'survey')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('survey', $features, true)) {
                $plan->features = array_values(array_diff($features, ['survey']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

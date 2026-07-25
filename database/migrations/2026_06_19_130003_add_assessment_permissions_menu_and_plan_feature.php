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
 * Self-contained wiring for the Continuous Assessment module:
 *   1. Permissions + role grants (admin all; teacher the working subset; an
 *      optional `coordinator` role gets publish + view if it exists).
 *   2. Sidebar group "Continuous Assessment" with the P0 children that have
 *      live routes (Dashboard, Guide). P1 adds Assessments / Mark Entry /
 *      Reports once their routes exist.
 *   3. Adds the `assessment` module key to every plan's feature list so the
 *      module_key-gated menu actually surfaces.
 *
 * Mirrors the shipped OSM wiring migration (…130900_add_osm_…).
 */
return new class extends Migration
{
    private array $permissions = [
        'assessment.dashboard.view',
        'assessment.manage',        // create/edit assessments
        'assessment.marks.enter',   // teacher mark entry
        'assessment.marks.publish', // admin/coordinator gate
        'assessment.report.view',
    ];

    /** Teachers: see the module, build/run tests, enter marks, view reports. No publish. */
    private array $teacherPermissions = [
        'assessment.dashboard.view',
        'assessment.manage',
        'assessment.marks.enter',
        'assessment.report.view',
    ];

    /** Coordinators (if the role exists): publish + view, no mark entry. */
    private array $coordinatorPermissions = [
        'assessment.dashboard.view',
        'assessment.marks.publish',
        'assessment.report.view',
    ];

    private array $roleChildren = [
        'school_admin' => ['Assessment Dashboard', 'Assessment Guide'],
        'teacher'      => ['Assessment Dashboard', 'Assessment Guide'],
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
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->givePermissionTo($this->teacherPermissions);
        }
        if ($coordinator = Role::where('name', 'coordinator')->first()) {
            $coordinator->givePermissionTo($this->coordinatorPermissions);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Menu palette items.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Continuous Assessment'],
            ['route' => null, 'module_key' => 'assessment', 'icon' => 'fas fa-fw fa-clipboard-check', 'is_header' => false]
        );

        $children = [
            'Assessment Dashboard' => 'school.assessment.dashboard',
            'Assessment Guide'     => 'school.assessment.guide',
        ];
        $childIcons = [
            'Assessment Dashboard' => 'fas fa-fw fa-tachometer-alt',
            'Assessment Guide'     => 'fas fa-fw fa-book-open',
        ];
        $childItems = [];
        foreach ($children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'assessment', 'icon' => $childIcons[$name], 'is_header' => false]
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

        // 4. Add `assessment` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('assessment', $features, true)) {
                $features[] = 'assessment';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'assessment')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('assessment', $features, true)) {
                $plan->features = array_values(array_diff($features, ['assessment']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

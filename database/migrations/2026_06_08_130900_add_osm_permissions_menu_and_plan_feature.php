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
 * Self-contained wiring for the Digital Evaluation (On-Screen Marking) module:
 *   1. Permissions + role grants (admin gets all; teacher gets upload/evaluate/report).
 *   2. Sidebar group "Digital Evaluation (OSM)" with role-appropriate children.
 *   3. Adds the `digital_evaluation` module key to every plan's feature list so
 *      the module_key-gated menu actually surfaces.
 *
 * Mirrors the shipped PTM wiring migration (…120100_add_ptm_…).
 */
return new class extends Migration
{
    private array $permissions = [
        'osm.dashboard.view',
        'osm.session.manage',
        'osm.upload.manage',
        'osm.evaluate.manage',
        'osm.moderate.manage', // Phase 3 — created now, granted to admin only
        'osm.report.view',
    ];

    /** Teachers: upload own classes, evaluate own assignments, view reports. No session admin / moderation. */
    private array $teacherPermissions = [
        'osm.dashboard.view',
        'osm.upload.manage',
        'osm.evaluate.manage',
        'osm.report.view',
    ];

    private array $roleChildren = [
        'school_admin' => ['OSM Dashboard', 'OSM Sessions', 'OSM Evaluate', 'OSM Reports', 'OSM Guide'],
        'teacher'      => ['OSM Dashboard', 'OSM Evaluate', 'OSM Reports', 'OSM Guide'],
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
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Menu palette items.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Digital Evaluation (OSM)'],
            ['route' => null, 'module_key' => 'digital_evaluation', 'icon' => 'fas fa-fw fa-pen-nib', 'is_header' => false]
        );

        $children = [
            'OSM Dashboard' => 'school.osm.dashboard',
            'OSM Sessions'  => 'school.osm.sessions.index',
            'OSM Evaluate'  => 'school.osm.evaluate.index',
            'OSM Reports'   => 'school.osm.reports.index',
            'OSM Guide'     => 'school.osm.guide',
        ];
        $childIcons = [
            'OSM Dashboard' => 'fas fa-fw fa-tachometer-alt',
            'OSM Sessions'  => 'fas fa-fw fa-layer-group',
            'OSM Evaluate'  => 'fas fa-fw fa-pen-nib',
            'OSM Reports'   => 'fas fa-fw fa-chart-bar',
            'OSM Guide'     => 'fas fa-fw fa-book-open',
        ];
        $childItems = [];
        foreach ($children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'digital_evaluation', 'icon' => $childIcons[$name], 'is_header' => false]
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

        // 4. Add `digital_evaluation` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('digital_evaluation', $features, true)) {
                $features[] = 'digital_evaluation';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'digital_evaluation')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('digital_evaluation', $features, true)) {
                $plan->features = array_values(array_diff($features, ['digital_evaluation']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

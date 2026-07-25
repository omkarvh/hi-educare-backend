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
 * Self-contained wiring for the Parent–Teacher Meetings (PTM) module:
 *   1. Permissions + role grants (admin gets all; teacher all except scheduling).
 *   2. Sidebar group "Parent Meetings (PTM)" with role-appropriate children.
 *   3. Adds the `ptm` module key to every plan's feature list so the
 *      module_key-gated menu actually surfaces.
 */
return new class extends Migration
{
    private array $permissions = [
        'ptm.dashboard.view',
        'ptm.meeting.manage',
        'ptm.attendance.manage',
        'ptm.remark.manage',
        'ptm.followup.manage',
        'ptm.report.view',
    ];

    /** Teachers get everything except billable meeting scheduling. */
    private array $teacherPermissions = [
        'ptm.dashboard.view',
        'ptm.attendance.manage',
        'ptm.remark.manage',
        'ptm.followup.manage',
        'ptm.report.view',
    ];

    /** Child menu items per role (admin sees scheduling, teacher does not). */
    private array $roleChildren = [
        'school_admin' => ['PTM Dashboard', 'PTM Schedule Meetings', 'PTM Guide'],
        'teacher'      => ['PTM Dashboard', 'PTM Guide'],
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
            ['name' => 'Parent Meetings (PTM)'],
            ['route' => null, 'module_key' => 'ptm', 'icon' => 'fas fa-fw fa-handshake', 'is_header' => false]
        );

        $children = [
            'PTM Dashboard'         => 'school.ptm.dashboard',
            'PTM Schedule Meetings' => 'school.ptm.meetings.index',
            'PTM Guide'             => 'school.ptm.guide',
        ];
        $childIcons = [
            'PTM Dashboard'         => 'fas fa-fw fa-tachometer-alt',
            'PTM Schedule Meetings' => 'fas fa-fw fa-handshake',
            'PTM Guide'             => 'fas fa-fw fa-book-open',
        ];
        $childItems = [];
        foreach ($children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'ptm', 'icon' => $childIcons[$name], 'is_header' => false]
            );
        }

        // 3. Attach the group to each role under the MANAGEMENT header (or top-level).
        $managementHeader = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->first();

        foreach ($this->roleChildren as $roleName => $childNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            // Grandparent: the MANAGEMENT header's structure row for this role, if any.
            $headerStructureId = null;
            if ($managementHeader) {
                $headerStructureId = optional(
                    RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $managementHeader->id)
                        ->whereNull('parent_id')
                        ->first()
                )->id;
            }

            // Parent group structure (idempotent).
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

            // Children.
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

        // 4. Add `ptm` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('ptm', $features, true)) {
                $features[] = 'ptm';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        // Remove menu structure + palette items.
        $itemIds = MasterMenuItem::where('module_key', 'ptm')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        // Remove `ptm` from plan features.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('ptm', $features, true)) {
                $plan->features = array_values(array_diff($features, ['ptm']));
                $plan->save();
            }
        }

        // Permissions.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

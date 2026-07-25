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
 * Self-contained wiring for the QR Code / Barcode Attendance module:
 *   1. Permissions + role grants (admin: all; receptionist + teacher: view + mark).
 *   2. Sidebar group "QR Code Attendance" with children "Attendance" and "Setting".
 *   3. Adds the `qr_attendance` module key to every plan's feature list so the
 *      module_key-gated menu surfaces for existing clients on `php artisan migrate`.
 *
 * Mirrors the shipped OSM wiring migration (…130900_add_osm_…).
 */
return new class extends Migration
{
    private array $permissions = [
        'qr_attendance.view',     // open the scan screen
        'qr_attendance.mark',     // resolve a scan + write attendance
        'qr_attendance.settings', // manage the per-school settings
    ];

    /** Front desk / teachers can run a scan station but not change settings. */
    private array $operatorPermissions = [
        'qr_attendance.view',
        'qr_attendance.mark',
    ];

    /** Which menu children each role sees. */
    private array $roleChildren = [
        'school_admin' => ['QR Attendance', 'QR Attendance Setting'],
        'receptionist' => ['QR Attendance'],
        'teacher'      => ['QR Attendance'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permissions + grants.
        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }
        foreach (['receptionist', 'teacher'] as $roleName) {
            if ($role = Role::where('name', $roleName)->first()) {
                $role->givePermissionTo($this->operatorPermissions);
            }
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Menu palette items.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'QR Code Attendance'],
            ['route' => null, 'module_key' => 'qr_attendance', 'icon' => 'fas fa-fw fa-qrcode', 'is_header' => false]
        );

        $children = [
            'QR Attendance'         => 'school.qr-attendance.index',
            'QR Attendance Setting' => 'school.qr-attendance.settings',
        ];
        $childIcons = [
            'QR Attendance'         => 'fas fa-fw fa-id-card',
            'QR Attendance Setting' => 'fas fa-fw fa-cog',
        ];
        $childLabels = [
            // Display label shown in the sidebar (the palette `name` must stay unique,
            // so we keep distinct names above and relabel here is unnecessary — names
            // double as labels). Kept for clarity / future i18n.
            'QR Attendance'         => 'QR Attendance',
            'QR Attendance Setting' => 'QR Attendance Setting',
        ];
        $childItems = [];
        foreach ($children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $childLabels[$name], 'module_key' => 'qr_attendance', 'icon' => $childIcons[$name], 'is_header' => false]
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

        // 4. Add `qr_attendance` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('qr_attendance', $features, true)) {
                $features[] = 'qr_attendance';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'qr_attendance')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('qr_attendance', $features, true)) {
                $plan->features = array_values(array_diff($features, ['qr_attendance']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

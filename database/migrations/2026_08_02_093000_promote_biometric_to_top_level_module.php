<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Promote Biometric out of Settings & Billing into its own sidebar group.
 *
 * The module ships fingerprint/face devices, cloud-push (ADMS) devices, IP
 * camera face recognition, a Windows sync agent and live monitoring — and its
 * single menu entry sat twelfth in the Settings submenu, where a buyer would
 * never find it. It now sits beside QR Code Attendance, the other
 * attendance-capture module, as:
 *
 *   Biometric Devices
 *     ├─ All Devices        (the existing page — this row is MOVED, not copied)
 *     ├─ Attendance Logs    (punches captured by the devices)
 *     ├─ Face Monitoring    (IP camera face-detection surveillance)
 *     └─ Agent Logs         (Windows agent debug output)
 *
 * Menu only: no route, controller or permission changes. Children are gated by
 * the permission their routes already require, and the whole group keeps
 * `module_key = biometric`, so plan/module gating is unchanged.
 */
return new class extends Migration
{
    private const CHILD_PERMISSION = 'settings.school.manage';

    private array $children = [
        'All Devices'      => ['route' => 'school.biometric.devices.index',   'icon' => 'fas fa-fw fa-fingerprint'],
        'Attendance Logs'  => ['route' => 'school.biometric.logs.index',      'icon' => 'fas fa-fw fa-clipboard-list'],
        'Face Monitoring'  => ['route' => 'school.biometric.monitoring_logs', 'icon' => 'fas fa-fw fa-shield-alt'],
        'Agent Logs'       => ['route' => 'school.biometric.logs.system',     'icon' => 'fas fa-fw fa-terminal'],
    ];

    public function up(): void
    {
        // 1. The existing "Biometric Devices" leaf becomes the group's first
        //    child. Renaming (rather than creating a second item) keeps every
        //    role's existing row — and frees the name for the group, which the
        //    menu seeder looks up by name.
        $devicesItem = MasterMenuItem::where('route', 'school.biometric.devices.index')->first();
        if ($devicesItem) {
            $devicesItem->update([
                'name' => 'All Devices',
                'icon' => $this->children['All Devices']['icon'],
                'module_key' => 'biometric',
            ]);
        }

        $group = MasterMenuItem::firstOrCreate(
            ['name' => 'Biometric Devices'],
            ['route' => null, 'module_key' => 'biometric', 'icon' => 'fas fa-fw fa-fingerprint', 'is_header' => false]
        );

        $childItems = [];
        foreach ($this->children as $name => $def) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $def['route']],
                ['name' => $name, 'module_key' => 'biometric', 'icon' => $def['icon'], 'is_header' => false]
            );
        }

        // 2. Roles that already had the biometric page keep it — nobody else
        //    gains a module they could not open.
        $roleIds = RoleMenuStructure::where('master_menu_item_id', $childItems['All Devices']->id)
            ->distinct()->pluck('role_id');

        $qrGroupId = MasterMenuItem::where('name', 'QR Code Attendance')->value('id');
        $managementHeaderId = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->value('id');

        foreach ($roleIds as $roleId) {
            $hasPermission = DB::table('role_has_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where('role_has_permissions.role_id', $roleId)
                ->where('permissions.name', self::CHILD_PERMISSION)
                ->exists();

            // Place next to QR Code Attendance; fall back to the end of the
            // MANAGEMENT header, then to top level.
            $anchor = $qrGroupId
                ? RoleMenuStructure::where('role_id', $roleId)->where('master_menu_item_id', $qrGroupId)->first()
                : null;

            if ($anchor) {
                $parentId = $anchor->parent_id;
                $order = $anchor->order + 1;
                RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $parentId)
                    ->where('order', '>=', $order)
                    ->increment('order');
            } else {
                $parentId = $managementHeaderId
                    ? optional(
                        RoleMenuStructure::where('role_id', $roleId)
                            ->where('master_menu_item_id', $managementHeaderId)
                            ->whereNull('parent_id')->first()
                    )->id
                    : null;
                $order = (int) RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $parentId)->max('order') + 1;
            }

            $groupRow = RoleMenuStructure::firstOrCreate(
                ['role_id' => $roleId, 'master_menu_item_id' => $group->id, 'parent_id' => $parentId],
                ['order' => $order]
            );

            // 3. Move the existing Devices row under the group, then add the
            //    pages that were only ever reachable as buttons on that page.
            $childOrder = 1;
            foreach ($childItems as $name => $item) {
                if ($name !== 'All Devices' && !$hasPermission) {
                    continue;
                }

                $existing = RoleMenuStructure::where('role_id', $roleId)
                    ->where('master_menu_item_id', $item->id)
                    ->first();

                if ($existing) {
                    $existing->parent_id = $groupRow->id;
                    $existing->order = $childOrder;
                    $existing->save();
                } else {
                    RoleMenuStructure::create([
                        'role_id' => $roleId,
                        'master_menu_item_id' => $item->id,
                        'parent_id' => $groupRow->id,
                        'order' => $childOrder,
                    ]);
                }
                $childOrder++;
            }
        }
    }

    public function down(): void
    {
        $group = MasterMenuItem::where('name', 'Biometric Devices')->whereNull('route')->first();
        $devicesItem = MasterMenuItem::where('route', 'school.biometric.devices.index')->first();
        $settingsGroupId = MasterMenuItem::where('name', 'Settings & Billing')->value('id');

        // Send Devices back under Settings & Billing.
        if ($devicesItem) {
            foreach (RoleMenuStructure::where('master_menu_item_id', $devicesItem->id)->get() as $row) {
                $settingsRow = $settingsGroupId
                    ? RoleMenuStructure::where('role_id', $row->role_id)
                        ->where('master_menu_item_id', $settingsGroupId)->first()
                    : null;

                $row->parent_id = $settingsRow?->id;
                $row->order = (int) RoleMenuStructure::where('role_id', $row->role_id)
                    ->where('parent_id', $settingsRow?->id)
                    ->where('id', '!=', $row->id)->max('order') + 1;
                $row->save();
            }

            $devicesItem->update(['name' => 'Biometric Devices', 'icon' => 'fas fa-fw fa-fingerprint']);
        }

        // Drop the group and the three pages it introduced.
        $newRoutes = ['school.biometric.logs.index', 'school.biometric.monitoring_logs', 'school.biometric.logs.system'];
        $newItemIds = MasterMenuItem::whereIn('route', $newRoutes)->pluck('id');
        if ($group) {
            $newItemIds = $newItemIds->push($group->id);
        }

        RoleMenuStructure::whereIn('master_menu_item_id', $newItemIds)->delete();
        MasterMenuItem::whereIn('id', $newItemIds)->delete();
    }
};

<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Move "Backup Management" out of the Settings & Billing submenu and up to a
 * sibling of it, directly below, under the SYSTEM header.
 *
 * Backups are not a preference — they are the thing a school reaches for on
 * their worst day, and they were eleven items deep in a submenu that also holds
 * font choices and module toggles. It stays in SYSTEM (that is where it
 * belongs) but is now one click, not two.
 *
 * Two defects fixed while here:
 *
 *   - The menu row carried `module_key = student_info`, copied from a
 *     neighbouring item. Harmless today only because `student_info` is core, so
 *     the gate always passed; had anyone made it non-core, backups would have
 *     silently disappeared from the sidebar. Backups are permission-gated, not
 *     plan-gated, so the key is now null.
 *   - The `system.backup.manage` permission and this menu item existed in the
 *     database but in NO seeder or migration — a fresh install had neither, so
 *     the route would 403 for every role and the page was unreachable. Both are
 *     now created here (idempotently) and in PermissionSeeder / MasterMenuSeeder.
 */
return new class extends Migration
{
    private const ITEM = 'Backup Management';
    private const PERMISSION = 'system.backup.manage';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => self::PERMISSION]);
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(self::PERMISSION);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $item = MasterMenuItem::firstOrCreate(
            ['name' => self::ITEM],
            ['route' => 'school.backups.index', 'icon' => 'fas fa-fw fa-hdd', 'is_header' => false]
        );
        $item->update(['route' => 'school.backups.index', 'icon' => 'fas fa-fw fa-hdd', 'module_key' => null]);

        $systemHeaderId = MasterMenuItem::where('name', 'SYSTEM')->where('is_header', true)->value('id');
        $settingsId = MasterMenuItem::where('name', 'Settings & Billing')->value('id');

        if (!$systemHeaderId) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $item->id)->get() as $row) {
            $roleId = $row->role_id;
            $oldParentId = $row->parent_id;
            $oldOrder = $row->order;

            $headerRow = RoleMenuStructure::where('role_id', $roleId)
                ->where('master_menu_item_id', $systemHeaderId)
                ->whereNull('parent_id')
                ->first();

            if (!$headerRow) {
                continue;
            }

            // Land immediately after Settings & Billing; if that role does not
            // have it, fall to the end of the SYSTEM block.
            $settingsRow = $settingsId
                ? RoleMenuStructure::where('role_id', $roleId)
                    ->where('master_menu_item_id', $settingsId)
                    ->where('parent_id', $headerRow->id)
                    ->first()
                : null;

            if ($settingsRow) {
                $newOrder = $settingsRow->order + 1;
                RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $headerRow->id)
                    ->where('order', '>=', $newOrder)
                    ->where('id', '!=', $row->id)
                    ->increment('order');
            } else {
                $newOrder = (int) RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $headerRow->id)
                    ->where('id', '!=', $row->id)
                    ->max('order') + 1;
            }

            $row->parent_id = $headerRow->id;
            $row->order = $newOrder;
            $row->save();

            // Close the hole it left in the Settings submenu.
            if ($oldParentId && $oldParentId !== $headerRow->id) {
                RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $oldParentId)
                    ->where('order', '>', $oldOrder)
                    ->decrement('order');
            }
        }
    }

    public function down(): void
    {
        $item = MasterMenuItem::where('name', self::ITEM)->first();
        $settingsId = MasterMenuItem::where('name', 'Settings & Billing')->value('id');

        if (!$item || !$settingsId) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $item->id)->get() as $row) {
            $settingsRow = RoleMenuStructure::where('role_id', $row->role_id)
                ->where('master_menu_item_id', $settingsId)
                ->first();

            if (!$settingsRow) {
                continue;
            }

            $row->parent_id = $settingsRow->id;
            $row->order = (int) RoleMenuStructure::where('role_id', $row->role_id)
                ->where('parent_id', $settingsRow->id)
                ->where('id', '!=', $row->id)
                ->max('order') + 1;
            $row->save();
        }

        $item->update(['module_key' => 'student_info']);
    }
};

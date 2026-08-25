<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * `exam.datesheet.manage` + the "Datesheet" item under the existing
 * "Offline Examinations" group, for every role that already carries that group.
 *
 * Backfilled onto whoever can already manage exam schedules: the datesheet is a
 * *view* of the schedule they already own, so anyone allowed to set exam dates
 * is allowed to publish the sheet of those dates. Withholding it would just mean
 * the person who typed the dates has to ask someone else to press Publish.
 *
 * NB: master_menu_items.name is globally UNIQUE — "Datesheet" was checked free
 * before shipping (the same lesson as "Card Designs" → "Creatives").
 */
return new class extends Migration
{
    private string $permission = 'exam.datesheet.manage';
    private string $route = 'school.datesheets.index';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission]);

        foreach (Permission::whereIn('name', ['exam.schedule.manage', 'exam.setup.manage'])->get() as $perm) {
            foreach ($perm->roles as $role) {
                $role->givePermissionTo($this->permission);
            }
            foreach ($perm->users as $user) {
                $user->givePermissionTo($this->permission);
            }
        }

        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $item = MasterMenuItem::firstOrCreate(
            ['route' => $this->route],
            [
                'name'       => 'Datesheet',
                'module_key' => 'exams',
                'icon'       => 'fas fa-fw fa-calendar-alt',
                'is_header'  => false,
            ]
        );

        $examParent = MasterMenuItem::where('name', 'Offline Examinations')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Offline Examinations')->first();

        if (!$examParent) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $examParent->id)->get() as $parentStructure) {
            $exists = RoleMenuStructure::where('role_id', $parentStructure->role_id)
                ->where('master_menu_item_id', $item->id)
                ->where('parent_id', $parentStructure->id)
                ->exists();

            if ($exists) {
                continue;
            }

            RoleMenuStructure::create([
                'role_id'             => $parentStructure->role_id,
                'master_menu_item_id' => $item->id,
                'parent_id'           => $parentStructure->id,
                'order'               => (int) RoleMenuStructure::where('role_id', $parentStructure->role_id)
                    ->where('parent_id', $parentStructure->id)->max('order') + 1,
            ]);
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', $this->route)->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $permissions = ['hr.appraisal.manage', 'hr.appraisal.review', 'hr.appraisal.view'];

    private array $menu = [
        ['name' => 'Appraisal Cycles',   'route' => 'school.appraisal-cycles.index',   'icon' => 'fas fa-fw fa-calendar-check'],
        ['name' => 'Appraisal Criteria', 'route' => 'school.appraisal-criteria.index', 'icon' => 'fas fa-fw fa-list-check'],
        ['name' => 'Appraisals',         'route' => 'school.appraisals.index',         'icon' => 'fas fa-fw fa-star-half-alt'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // Backfill: staff managers get manage+review+view.
        if ($staffManage = Permission::where('name', 'hr.staff.manage')->first()) {
            foreach ($staffManage->roles as $role) {
                $role->givePermissionTo($this->permissions);
            }
            foreach ($staffManage->users as $user) {
                $user->givePermissionTo($this->permissions);
            }
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Add the three items under the "Human Resource" parent for school_admin.
        $adminRole = Role::where('name', 'school_admin')->first();
        if (!$adminRole) {
            return;
        }
        $parentMenu = MasterMenuItem::where('name', 'Human Resource')->first();
        $parentEntry = $parentMenu
            ? RoleMenuStructure::where('role_id', $adminRole->id)->where('master_menu_item_id', $parentMenu->id)->first()
            : null;

        foreach ($this->menu as $item) {
            $menuItem = MasterMenuItem::firstOrCreate(
                ['route' => $item['route']],
                ['name' => $item['name'], 'icon' => $item['icon'], 'module_key' => 'hr', 'is_header' => false]
            );

            $maxOrder = RoleMenuStructure::where('role_id', $adminRole->id)
                ->where('parent_id', $parentEntry?->id)
                ->max('order');

            RoleMenuStructure::firstOrCreate(
                ['role_id' => $adminRole->id, 'master_menu_item_id' => $menuItem->id],
                ['parent_id' => $parentEntry?->id, 'order' => ($maxOrder ? $maxOrder + 1 : 1)]
            );
        }
    }

    public function down(): void
    {
        foreach ($this->menu as $item) {
            if ($menuItem = MasterMenuItem::where('route', $item['route'])->first()) {
                RoleMenuStructure::where('master_menu_item_id', $menuItem->id)->delete();
                $menuItem->delete();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Create the new Master Menu Item if it doesn't exist
        $cbcDashboardItem = MasterMenuItem::firstOrCreate(
            ['name' => 'CBC Dashboard'],
            [
                'route' => 'school.cbc.dashboard',
                'icon' => 'fas fa-fw fa-tachometer-alt',
                'is_header' => false,
            ]
        );

        // 2. Find the parent menu item "CBC Academics"
        $parentItem = MasterMenuItem::where('name', 'CBC Academics')->first();
        if (!$parentItem) return;

        // 3. Find the school_admin role
        $adminRole = Role::where('name', 'school_admin')->first();
        if (!$adminRole) return;

        // 4. Find the parent role_menu_structure entry for "CBC Academics" for the school_admin
        $parentStructure = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('master_menu_item_id', $parentItem->id)
            ->first();
        if (!$parentStructure) return;

        // 5. Add the CBC Dashboard to the role_menu_structure under CBC Academics (at order 1)
        $existing = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('master_menu_item_id', $cbcDashboardItem->id)
            ->first();

        if (!$existing) {
            // Shift existing children down by 1 to make room at the top (order = 1)
            RoleMenuStructure::where('role_id', $adminRole->id)
                ->where('parent_id', $parentStructure->id)
                ->increment('order');

            RoleMenuStructure::create([
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $cbcDashboardItem->id,
                'parent_id' => $parentStructure->id,
                'order' => 1,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $cbcDashboardItem = MasterMenuItem::where('name', 'CBC Dashboard')->first();
        if ($cbcDashboardItem) {
            RoleMenuStructure::where('master_menu_item_id', $cbcDashboardItem->id)->delete();
            $cbcDashboardItem->delete();
        }
    }
};

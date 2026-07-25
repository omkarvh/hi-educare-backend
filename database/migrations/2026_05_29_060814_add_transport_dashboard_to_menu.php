<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add to MasterMenuItem
        $dashboardItem = MasterMenuItem::firstOrCreate([
            'name' => 'Transport Dashboard',
            'route' => 'school.transport.dashboard',
            'icon' => 'fas fa-fw fa-tachometer-alt',
        ]);

        // 2. Find Transport parent
        $parentItem = MasterMenuItem::where('name', 'Transport')->first();

        // 3. Find school_admin role
        $adminRole = Role::where('name', 'school_admin')->first();

        if ($parentItem && $adminRole && $dashboardItem) {
            // Find the parent entry in role_menu_structures
            $parentStructure = RoleMenuStructure::where('role_id', $adminRole->id)
                ->where('master_menu_item_id', $parentItem->id)
                ->first();

            if ($parentStructure) {
                // Determine order (put it first, so shift others down or just use 0)
                RoleMenuStructure::where('role_id', $adminRole->id)
                    ->where('parent_id', $parentStructure->id)
                    ->increment('order'); // Shift existing items down by 1

                RoleMenuStructure::firstOrCreate([
                    'role_id' => $adminRole->id,
                    'master_menu_item_id' => $dashboardItem->id,
                    'parent_id' => $parentStructure->id,
                ], [
                    'order' => 1
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $dashboardItem = MasterMenuItem::where('name', 'Transport Dashboard')->first();
        if ($dashboardItem) {
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();
            $dashboardItem->delete();
        }
    }
};

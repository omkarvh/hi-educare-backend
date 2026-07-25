<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
        // 1. Add 'Teacher Remarks' to MasterMenuItem if not exists
        $menuItem = MasterMenuItem::firstOrCreate([
            'name' => 'Teacher Remarks',
        ], [
            'route' => 'school.marksheet-remarks.index',
            'icon' => 'fas fa-fw fa-comment-dots',
        ]);

        // 2. Add it to the school_admin role under Offline Examinations
        $adminRole = Role::where('name', 'school_admin')->first();
        if ($adminRole) {
            $parentMenu = MasterMenuItem::where('name', 'Offline Examinations')->first();
            $parentEntry = null;

            if ($parentMenu) {
                $parentEntry = RoleMenuStructure::where('role_id', $adminRole->id)
                    ->where('master_menu_item_id', $parentMenu->id)
                    ->first();
            }

            // Find max order under this parent to append it
            $maxOrder = RoleMenuStructure::where('role_id', $adminRole->id)
                ->where('parent_id', $parentEntry ? $parentEntry->id : null)
                ->max('order');

            RoleMenuStructure::firstOrCreate([
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $menuItem->id,
            ], [
                'parent_id' => $parentEntry ? $parentEntry->id : null,
                'order' => ($maxOrder ? $maxOrder + 1 : 1),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $menuItem = MasterMenuItem::where('name', 'Teacher Remarks')->first();
        if ($menuItem) {
            RoleMenuStructure::where('master_menu_item_id', $menuItem->id)->delete();
            $menuItem->delete();
        }
    }
};

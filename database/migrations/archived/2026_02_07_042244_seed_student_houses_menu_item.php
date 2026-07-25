<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create Master Menu Item
        $menuItem = \App\Models\MasterMenuItem::firstOrCreate(
            ['route' => 'school.student-houses.index'],
            [
                'name' => 'Student Houses',
                'icon' => 'fas fa-home', // A generic house icon
                'is_header' => 0,
            ]
        );

        // 2. Find Parent Menu Item ("Student Information")
        // We try a few common names
        $parentItem = \App\Models\MasterMenuItem::whereIn('name', ['Student Information', 'Student Info', 'Students'])->first();
        $parentId = $parentItem ? $parentItem->id : null;

        // 3. Assign to Roles (Super Admin and Admin)
        $roles = \Spatie\Permission\Models\Role::whereIn('name', ['superadmin', 'admin', 'Super Admin', 'Admin'])->get();

        foreach ($roles as $role) {
            // Check if already assigned
            $exists = \App\Models\RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $menuItem->id)
                ->exists();

            if (!$exists) {
                // Get the max order for the parent (or root) to append at the end
                $maxOrder = \App\Models\RoleMenuStructure::where('role_id', $role->id)
                    ->where('parent_id', $parentId)
                    ->max('order');

                \App\Models\RoleMenuStructure::create([
                    'role_id' => $role->id,
                    'master_menu_item_id' => $menuItem->id,
                    'parent_id' => $parentId,
                    'order' => $maxOrder + 1,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $menuItem = \App\Models\MasterMenuItem::where('route', 'school.student-houses.index')->first();

        if ($menuItem) {
            \App\Models\RoleMenuStructure::where('master_menu_item_id', $menuItem->id)->delete();
            $menuItem->delete();
        }
    }
};

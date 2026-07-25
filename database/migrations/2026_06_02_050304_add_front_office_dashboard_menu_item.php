<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Insert the new "Front Office Dashboard" master menu item if it doesn't exist
        $dashboardItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.front-office.dashboard'],
            [
                'name'       => 'Front Office Dashboard',
                'module_key' => 'front_office', // Based on existing module_key
                'icon'       => 'fas fa-fw fa-desktop',
                'is_header'  => false,
            ]
        );

        // 2. Find the parent 'Front Office' item ID
        $parentItem = MasterMenuItem::where('name', 'Front Office')->first();
        if (!$parentItem) {
            return;
        }
        $parentItemId = $parentItem->id;

        // 3. For every role that has the Front Office parent in role_menu_structures,
        //    insert the dashboard as the first child (order = 0) and shift existing children down.
        $parentStructures = RoleMenuStructure::where('master_menu_item_id', $parentItemId)->get();

        foreach ($parentStructures as $parentStructure) {
            // Check if it already exists to be idempotent
            $exists = RoleMenuStructure::where('role_id', $parentStructure->role_id)
                ->where('master_menu_item_id', $dashboardItem->id)
                ->where('parent_id', $parentStructure->id)
                ->exists();

            if (!$exists) {
                // Shift existing children order up by 1
                RoleMenuStructure::where('parent_id', $parentStructure->id)->increment('order');

                // Insert the dashboard as the first child
                RoleMenuStructure::create([
                    'role_id'              => $parentStructure->role_id,
                    'master_menu_item_id'  => $dashboardItem->id,
                    'parent_id'            => $parentStructure->id,
                    'order'                => 1,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Find the dashboard menu item
        $dashboardItem = MasterMenuItem::where('route', 'school.front-office.dashboard')->first();

        if ($dashboardItem) {
            // Remove all role_menu_structures referencing this item
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();

            // Delete the master menu item itself
            $dashboardItem->delete();
        }
    }
};

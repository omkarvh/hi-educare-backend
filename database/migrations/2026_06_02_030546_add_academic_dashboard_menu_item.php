<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data-only migration: no-op when the menu tables do not exist. They are
        // created by the baseline schema in database/migrations/archived/, which Laravel
        // does not auto-discover, so a freshly migrated database (migrate:fresh, as every
        // RefreshDatabase test runs) has neither table.
        if (! Schema::hasTable('master_menu_items') || ! Schema::hasTable('role_menu_structures')) {
            return;
        }

        // 1. Insert the new "Academic Dashboard" master menu item if it doesn't exist
        $dashboardItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.academics.dashboard'],
            [
                'name'       => 'Academic Dashboard',
                'module_key' => 'academics',
                'icon'       => 'fas fa-fw fa-th-large',
                'is_header'  => false,
            ]
        );

        // 2. We skip updating the parent "Academics" item's route to avoid 
        // a unique constraint violation on 'master_menu_items_route_unique'
        // since the child item 'Academic Dashboard' now owns the route.
        // It's better for the parent to just be a collapsible header with route=null anyway.
        
        // 3. For every role that has the Academics parent in role_menu_structures,
        //    insert the dashboard as the first child (order = 0) and shift existing children down.
        $academicsParentItemId = 6;

        $parentStructures = RoleMenuStructure::where('master_menu_item_id', $academicsParentItemId)->get();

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
        if (! Schema::hasTable('master_menu_items') || ! Schema::hasTable('role_menu_structures')) {
            return;
        }

        // Find the dashboard menu item
        $dashboardItem = MasterMenuItem::where('route', 'school.academics.dashboard')->first();

        if ($dashboardItem) {
            // Remove all role_menu_structures referencing this item
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();

            // Delete the master menu item itself
            $dashboardItem->delete();
        }
    }
};

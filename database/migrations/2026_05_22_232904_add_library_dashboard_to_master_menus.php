<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create the palette item
        $item = MasterMenuItem::firstOrCreate(
            ['name' => 'Library Dashboard'],
            [
                'route' => 'school.library.dashboard',
                'icon' => 'fas fa-fw fa-tachometer-alt',
            ]
        );

        // 2. Find all 'Library' parent entries in role_menu_structure and inject Dashboard as first child
        $libraryMaster = MasterMenuItem::where('name', 'Library')->first();
        
        if ($libraryMaster) {
            $libraryParents = RoleMenuStructure::where('master_menu_item_id', $libraryMaster->id)->get();
            
            foreach ($libraryParents as $parent) {
                $alreadyExists = RoleMenuStructure::where('parent_id', $parent->id)
                    ->where('master_menu_item_id', $item->id)
                    ->exists();

                if (!$alreadyExists) {
                    // Shift existing children down
                    RoleMenuStructure::where('parent_id', $parent->id)->increment('order');

                    // Insert dashboard as first child
                    RoleMenuStructure::create([
                        'role_id' => $parent->role_id,
                        'master_menu_item_id' => $item->id,
                        'parent_id' => $parent->id,
                        'order' => 1,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $item = MasterMenuItem::where('name', 'Library Dashboard')->first();
        
        if ($item) {
            // Remove from role menu structures
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            // Remove the master menu item itself
            $item->delete();
        }
    }
};

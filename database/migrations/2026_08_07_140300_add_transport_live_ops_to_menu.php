<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Sidebar entry for Transport → Live Operations.
 *
 * The sidebar is built from role_menu_structures, not from Spatie permissions,
 * so a new page is otherwise reachable only by typing the URL. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.transport.live.index'],
            ['name' => 'Live Operations', 'icon' => 'fas fa-fw fa-satellite-dish']
        );

        $parent = MasterMenuItem::where('name', 'Transport')->first();
        if (! $parent) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $parent->id)->get() as $parentStructure) {
            RoleMenuStructure::firstOrCreate(
                [
                    'role_id' => $parentStructure->role_id,
                    'master_menu_item_id' => $item->id,
                    'parent_id' => $parentStructure->id,
                ],
                ['order' => 2]
            );
        }
    }

    public function down(): void
    {
        $item = MasterMenuItem::where('route', 'school.transport.live.index')->first();

        if ($item) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};

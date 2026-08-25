<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

class SchoolWebsiteMenuSeeder extends Seeder
{
    /** Clearer label so it reads as the advanced/legacy option next to "Website Builder". */
    private const LABEL = 'Website (Full HTML)';

    public function run(): void
    {
        // Superseded by the "School Website" top-level group (MasterMenuSeeder +
        // …150000_promote_website_to_top_level_module), which owns this row now.
        // Re-running would move it back under Settings & Billing.
        if (MasterMenuItem::where('name', 'School Website')->whereNull('route')->exists()) {
            return;
        }

        // 1. Create (or rename the legacy "School Website") MasterMenuItem.
        //    The new drag-and-drop "Website Builder" is the primary entry; this
        //    page is now the advanced Full-HTML escape hatch, so relabel it.
        $masterItem = MasterMenuItem::where('name', 'School Website')
            ->orWhere('name', self::LABEL)
            ->first();

        if ($masterItem) {
            $masterItem->update(['name' => self::LABEL, 'route' => 'school.landing-page.index', 'icon' => 'fas fa-fw fa-code']);
        } else {
            $masterItem = MasterMenuItem::create([
                'name'       => self::LABEL,
                'route'      => 'school.landing-page.index',
                'icon'       => 'fas fa-fw fa-code',
                'module_key' => null,
                'is_header'  => false,
            ]);
        }

        // 2. Find the "Settings & Billing" parent menu item
        $settingsParent = MasterMenuItem::where('name', 'Settings & Billing')->first();

        // 3. Assign to school_admin role
        $roleNames = ['school_admin'];

        foreach ($roleNames as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            // Check if already exists to avoid duplicates
            $exists = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $masterItem->id)
                ->exists();

            if (!$exists) {
                $roleParentStructure = null;
                if ($settingsParent) {
                    $roleParentStructure = RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $settingsParent->id)
                        ->first();
                }

                $maxOrder = 0;
                if ($roleParentStructure) {
                    $maxOrder = RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $roleParentStructure->id)
                        ->max('order') ?? 0;
                }

                RoleMenuStructure::create([
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $masterItem->id,
                    'parent_id'           => $roleParentStructure ? $roleParentStructure->id : null,
                    'order'               => $maxOrder + 1,
                ]);
            }
        }
    }
}

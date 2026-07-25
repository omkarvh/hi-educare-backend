<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

class SchoolWebsiteMenuSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create the MasterMenuItem for School Website
        $masterItem = MasterMenuItem::firstOrCreate(
            ['name' => 'School Website'],
            [
                'route'      => 'school.landing-page.index',
                'icon'       => 'fas fa-fw fa-globe',
                'module_key' => null,
                'is_header'  => false,
            ]
        );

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

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

class GalleryMenuSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create the MasterMenuItem for Image Gallery
        $masterItem = MasterMenuItem::firstOrCreate(
            ['name' => 'Image Gallery'],
            [
                'route'      => 'school.gallery.index',
                'icon'       => 'fas fa-fw fa-images',
                'module_key' => null,
                'is_header'  => false,
            ]
        );

        // 2. Find the "Communicate" parent menu item
        $communicateParent = MasterMenuItem::where('name', 'Communicate')->first();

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
                if ($communicateParent) {
                    $roleParentStructure = RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $communicateParent->id)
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

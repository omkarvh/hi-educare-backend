<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

/**
 * AppsCenterMenuSeeder — Adds the "Apps Center" top-level sidebar menu item
 * and assigns it to school_admin and teacher roles.
 *
 * Run: php artisan db:seed --class=AppsCenterMenuSeeder
 *
 * Idempotent — safe to run multiple times.
 */
class AppsCenterMenuSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create the MasterMenuItem for Apps Center
        $masterItem = MasterMenuItem::firstOrCreate(
            ['name' => 'Apps Center'],
            [
                'route'      => 'school.apps.index',
                'icon'       => 'fas fa-fw fa-th',
                'module_key' => 'apps_center',
                'is_header'  => false,
            ]
        );

        // 2. Determine the next top-level order position
        $maxOrder = RoleMenuStructure::whereNull('parent_id')->max('order') ?? 0;
        $nextOrder = $maxOrder + 1;

        // 3. Assign to these roles (top-level, no parent)
        $roleNames = ['school_admin', 'teacher'];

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
                RoleMenuStructure::create([
                    'role_id'            => $role->id,
                    'master_menu_item_id' => $masterItem->id,
                    'parent_id'          => null, // Top-level item
                    'order'              => $nextOrder,
                ]);
            }
        }
    }
}

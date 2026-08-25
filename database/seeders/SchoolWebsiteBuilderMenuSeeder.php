<?php

namespace Database\Seeders;

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Adds the "Website Builder" sidebar entry (section-builder CMS) for
 * school_admin, under the "Settings & Billing" parent. Idempotent.
 *
 *   php artisan db:seed --class=SchoolWebsiteBuilderMenuSeeder
 */
class SchoolWebsiteBuilderMenuSeeder extends Seeder
{
    public function run(): void
    {
        // Superseded by the "School Website" top-level group (MasterMenuSeeder +
        // …150000_promote_website_to_top_level_module). Re-running this after the
        // promotion would drag the entry back under Settings & Billing.
        if (MasterMenuItem::where('name', 'School Website')->whereNull('route')->exists()) {
            return;
        }

        $masterItem = MasterMenuItem::firstOrCreate(
            ['name' => 'Website Builder'],
            [
                'route'      => 'school.website.dashboard',
                'icon'       => 'fas fa-fw fa-globe',
                'module_key' => null,
                'is_header'  => false,
            ]
        );

        $settingsParent = MasterMenuItem::where('name', 'Settings & Billing')->first();

        foreach (['school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $exists = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $masterItem->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $parentStructure = $settingsParent
                ? RoleMenuStructure::where('role_id', $role->id)
                    ->where('master_menu_item_id', $settingsParent->id)
                    ->first()
                : null;

            $maxOrder = $parentStructure
                ? (RoleMenuStructure::where('role_id', $role->id)->where('parent_id', $parentStructure->id)->max('order') ?? 0)
                : 0;

            RoleMenuStructure::create([
                'role_id'             => $role->id,
                'master_menu_item_id' => $masterItem->id,
                'parent_id'           => $parentStructure?->id,
                'order'               => $maxOrder + 1,
            ]);
        }
    }
}

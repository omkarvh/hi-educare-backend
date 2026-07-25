<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

class StaffIdCardMenuSeeder extends Seeder
{
    public function run()
    {
        // 1. Create Master Menu Item
        $masterItem = MasterMenuItem::firstOrCreate(
            ['name' => 'Staff ID Card'],
            [
                'route' => 'school.staff-id-card.index',
                'icon' => 'fas fa-fw fa-id-badge',
            ]
        );

        // 2. Get School Admin Role
        $adminRole = Role::where('name', 'school_admin')->first();
        if (!$adminRole) return;

        // 3. Find Parent (Human Resource)
        // First find the MasterMenuItem for Human Resource
        $parentMasterItem = MasterMenuItem::where('name', 'Human Resource')->first();
        if (!$parentMasterItem) return;

        // Then find the RoleMenuStructure entry for this role and this master item
        $parentStructure = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('master_menu_item_id', $parentMasterItem->id)
            ->first();

        if (!$parentStructure) return;

        // 4. Check if already exists to avoid duplicates
        $exists = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('master_menu_item_id', $masterItem->id)
            ->exists();

        if (!$exists) {
            RoleMenuStructure::create([
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $masterItem->id,
                'parent_id' => $parentStructure->id,
                'order' => 99, // Put it at the end
            ]);
        }
    }
}

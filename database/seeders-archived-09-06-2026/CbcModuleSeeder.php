<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;

class CbcModuleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // =====================================================================
        // 1. SEED CBC PERMISSIONS (additive — skips if already exist)
        // =====================================================================
        $this->command->info('Seeding CBC permissions...');

        $cbcPermissions = [
            'cbc.strand.manage',
            'cbc.assessment.manage',
            'cbc.competency.manage',
            'cbc.pathway.manage',
            'cbc.report.view',
        ];

        foreach ($cbcPermissions as $permName) {
            Permission::firstOrCreate(['name' => $permName]);
        }

        // Assign to school_admin (all CBC permissions)
        $adminRole = Role::where('name', 'school_admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($cbcPermissions);
            $this->command->info('  ✅ Assigned all CBC permissions to school_admin.');
        }

        // Assign subset to teacher
        $teacherRole = Role::where('name', 'teacher')->first();
        if ($teacherRole) {
            $teacherRole->givePermissionTo([
                'cbc.assessment.manage',
                'cbc.competency.manage',
                'cbc.report.view',
            ]);
            $this->command->info('  ✅ Assigned CBC assessment/competency/report to teacher.');
        }

        // =====================================================================
        // 2. SEED CBC MENU ITEMS (additive — skips if already exist)
        // =====================================================================
        $this->command->info('Seeding CBC menu items...');

        $paletteItems = [
            ['name' => 'CBC Academics', 'icon' => 'fas fa-fw fa-cubes', 'route' => null],
            ['name' => 'Strands & Outcomes', 'icon' => 'fas fa-fw fa-stream', 'route' => 'school.cbc.strands.index'],
            ['name' => 'CBC Assessments', 'icon' => 'fas fa-fw fa-tasks', 'route' => 'school.cbc.assessments.index'],
            ['name' => 'Core Competencies', 'icon' => 'fas fa-fw fa-star', 'route' => 'school.cbc.competencies.index'],
            ['name' => 'Pathways & Tracks', 'icon' => 'fas fa-fw fa-route', 'route' => 'school.cbc.pathways.index'],
            ['name' => 'CBC Reports', 'icon' => 'fas fa-fw fa-file-pdf', 'route' => 'school.cbc.cbcreports.index'],
        ];

        foreach ($paletteItems as $item) {
            MasterMenuItem::updateOrCreate(
                ['name' => $item['name']],
                [
                    'icon' => $item['icon'], 
                    'route' => $item['route'],
                    'module_key' => 'cbc' // CRITICAL: This links the menu to the module toggle switch!
                ]
            );
        }

        $this->command->info('  ✅ CBC palette items created.');

        // =====================================================================
        // 3. ATTACH CBC MENU TO school_admin ROLE (additive — skips if exists)
        // =====================================================================
        if (!$adminRole) {
            $this->command->warn('  ⚠ school_admin role not found, skipping menu structure.');
            return;
        }

        $allItems = MasterMenuItem::all()->keyBy('name');
        $cbcParent = $allItems->get('CBC Academics');

        if (!$cbcParent) {
            $this->command->error('  ❌ CBC Academics palette item not found.');
            return;
        }

        // Find the MODULES header to attach under it
        $modulesHeader = RoleMenuStructure::where('role_id', $adminRole->id)
            ->whereHas('menuItem', fn($q) => $q->where('name', 'MODULES'))
            ->first();

        $parentId = $modulesHeader?->id;

        // Find or create parent entry
        $cbcEntry = RoleMenuStructure::firstOrCreate(
            [
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $cbcParent->id,
            ],
            [
                'parent_id' => $parentId,
                'order' => RoleMenuStructure::where('role_id', $adminRole->id)->where('parent_id', $parentId)->max('order') + 1,
            ]
        );

        // Create child entries
        $childNames = ['Strands & Outcomes', 'CBC Assessments', 'Core Competencies', 'Pathways & Tracks', 'CBC Reports'];
        
        $maxChildOrder = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('parent_id', $cbcEntry->id)
            ->max('order') ?? 0;

        foreach ($childNames as $childName) {
            $childItem = $allItems->get($childName);
            if ($childItem) {
                $exists = RoleMenuStructure::where('role_id', $adminRole->id)
                    ->where('master_menu_item_id', $childItem->id)
                    ->exists();

                if (!$exists) {
                    RoleMenuStructure::create([
                        'role_id' => $adminRole->id,
                        'master_menu_item_id' => $childItem->id,
                        'parent_id' => $cbcEntry->id,
                        'order' => ++$maxChildOrder,
                    ]);
                    $this->command->info("  + Added missing menu link: $childName");
                }
            }
        }

        $this->command->info('  ✅ CBC menu structure attached to school_admin under MODULES.');
        $this->command->info('CBC Module seeding complete! 🎉');
    }
}

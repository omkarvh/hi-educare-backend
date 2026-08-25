<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * TC & Exit Management — Slice 2.
 *
 * The sidebar is rendered from each tenant's `role_menu_structure`, not from
 * MasterMenuSeeder, so changing the seeder alone would leave every existing
 * school pointing at "Disabled Students" forever.
 *
 * We UPDATE the master item in place rather than inserting a new one:
 * `role_menu_structure` rows reference `master_menu_item_id`, so one update
 * carries the rename to every role in every school at once, keeps each role's
 * chosen position in the sidebar, and cannot produce a duplicate entry for
 * schools that re-run the seeder.
 *
 * The old route name still resolves — it redirects into the On Hold tab.
 *
 * @see docs/student-exit-tc-plan.md §8
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::where('route', 'school.disabled-students.index')->first();

        if ($item) {
            $item->update([
                'name'  => 'TC & Exit',
                'route' => 'school.student-exits.index',
            ]);

            return;
        }

        // Fresh install where the seeder already wrote the new entry — nothing to do.
        MasterMenuItem::firstOrCreate(
            ['route' => 'school.student-exits.index'],
            [
                'name'       => 'TC & Exit',
                'module_key' => 'student_info',
                'icon'       => 'fas fa-fw fa-user-slash',
                'is_header'  => false,
            ]
        );
    }

    public function down(): void
    {
        MasterMenuItem::where('route', 'school.student-exits.index')->update([
            'name'  => 'Disabled Students',
            'route' => 'school.disabled-students.index',
        ]);
    }
};

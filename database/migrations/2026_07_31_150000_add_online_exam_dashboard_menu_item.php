<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Sidebar wiring for the new Online Exams dashboard — the module's landing page.
 *
 * Done as a migration rather than a seeder edit because `MasterMenuSeeder`
 * truncates `master_menu_items` and `role_menu_structure`, which would throw
 * away every menu a school has customised. This adds one palette item and slots
 * it into whichever roles already carry the "Online Examinations" group, so an
 * upgrade is `php artisan migrate` and nothing else. (The seeder is updated too,
 * for fresh installs.)
 *
 * No permission is created: the route reuses `exam.online_exam.manage`, which
 * every role that can already reach this module holds.
 */
return new class extends Migration
{
    private const ROUTE = 'school.online-exam.dashboard';
    private const NAME = 'Online Exam Dashboard';
    private const GROUP = 'Online Examinations';

    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => self::ROUTE],
            [
                'name'      => self::NAME,
                'icon'      => 'fas fa-fw fa-tachometer-alt',
                'is_header' => false,
            ]
        );

        $group = MasterMenuItem::where('name', self::GROUP)->first();

        if (!$group) {
            return; // Module not in this installation's palette; nothing to attach to.
        }

        // Every role that already shows the group gets the dashboard — including
        // custom roles a school built, which a hard-coded role list would miss.
        $groupEntries = RoleMenuStructure::where('master_menu_item_id', $group->id)->get();

        foreach ($groupEntries as $entry) {
            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $entry->role_id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $entry->id,
                ],
                // 0 puts it above the existing children without renumbering them.
                ['order' => 0]
            );
        }
    }

    public function down(): void
    {
        $item = MasterMenuItem::where('route', self::ROUTE)->first();

        if (!$item) {
            return;
        }

        RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
        $item->delete();
    }
};

<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Sidebar wiring for Chapters & Topics.
 *
 * Same shape as the Online Exam dashboard migration, and for the same reason:
 * `MasterMenuSeeder` TRUNCATES `master_menu_items` and `role_menu_structure`,
 * so adding a menu item by re-running it would discard every menu a school has
 * customised. Upgrade is `php artisan migrate`.
 *
 * Sits directly after Question Bank in the group, because that is the screen an
 * author is on when they discover the topic picker is empty.
 *
 * No permission is created: the routes reuse `exam.online_exam.settings`, which
 * is the same gate the question bank itself sits behind.
 */
return new class extends Migration
{
    private const ROUTE = 'school.online-exam.question-topics.index';
    private const NAME = 'Chapters & Topics';
    private const GROUP = 'Online Examinations';
    private const AFTER_ROUTE = 'school.online-exam.question-bank.index';

    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => self::ROUTE],
            [
                'name'      => self::NAME,
                'icon'      => 'fas fa-fw fa-sitemap',
                'is_header' => false,
            ]
        );

        $group = MasterMenuItem::where('name', self::GROUP)->first();

        if (!$group) {
            return; // Module not in this installation's palette; nothing to attach to.
        }

        $bank = MasterMenuItem::where('route', self::AFTER_ROUTE)->first();

        foreach (RoleMenuStructure::where('master_menu_item_id', $group->id)->get() as $entry) {
            // Slot in just after Question Bank where that role has it, so the
            // two related screens sit together. Falls back to the end of the
            // group for a role that has the group but not the bank.
            $order = $bank
                ? RoleMenuStructure::where('role_id', $entry->role_id)
                    ->where('parent_id', $entry->id)
                    ->where('master_menu_item_id', $bank->id)
                    ->value('order')
                : null;

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $entry->role_id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $entry->id,
                ],
                ['order' => $order !== null ? (int) $order + 1 : 99]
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

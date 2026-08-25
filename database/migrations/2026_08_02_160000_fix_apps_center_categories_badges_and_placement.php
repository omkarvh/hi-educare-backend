<?php

declare(strict_types=1);

use App\Apps\Core\Models\AppsTool;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Apps Center presentation fixes.
 *
 * 1. TWO LIVE TOOLS WERE UNREACHABLE BY EVERY FILTER PILL.
 *    The gallery builds its pills from `config('apps.categories')` keys and
 *    counts with `where('category', $key)`. `financial_analytics` was filed as
 *    `data_analytics` and `digital_whiteboard` as `Academic` (capital A) —
 *    neither is a config key. Both were counted in "All" but belonged to no
 *    pill, so clicking any filter made the two newest tools vanish, and both
 *    rendered the raw DB key as their tag with the grey fallback styling.
 *
 * 2. "NEW" MEANT NOTHING. Every live tool carried `is_new`, so the badge
 *    appeared on 100% of cards — and because `getBadge()` checked New before
 *    Popular, the Popular badge could never render anywhere in the product.
 *    The flag is now cleared on the three original tools (shipped April–June)
 *    and kept on the three genuinely recent ones.
 *
 * 3. PLACEMENT. "Apps Center" sat at top level after the SYSTEM header, so it
 *    rendered among the plumbing (Settings & Billing, Audit Trail). It is a
 *    product shelf, not configuration — it moves to the top of MODULES.
 */
return new class extends Migration
{
    /** Mis-filed category => the config key it belongs to. */
    private array $categoryFixes = [
        'financial_analytics' => 'analytics',
        'digital_whiteboard'  => 'academic',
    ];

    /** Shipped April–June; not new any more. student_360 keeps is_popular. */
    private array $noLongerNew = [
        'question_paper_generator',
        'student_360',
        'seating_planner',
    ];

    public function up(): void
    {
        foreach ($this->categoryFixes as $key => $category) {
            AppsTool::where('key', $key)->update(['category' => $category]);
        }

        // Anything else that drifted in casing/spacing — the model mutator only
        // guards writes made through it.
        foreach (AppsTool::all() as $tool) {
            $normalised = str_replace(' ', '_', strtolower(trim((string) $tool->category)));
            if ($normalised !== $tool->category) {
                AppsTool::where('id', $tool->id)->update(['category' => $normalised]);
            }
        }

        AppsTool::whereIn('key', $this->noLongerNew)->update(['is_new' => false]);

        $this->moveMenuItemUnderModules();
    }

    /**
     * Re-parent "Apps Center" from top level (which renders it under the SYSTEM
     * header) to the first child of the MODULES header, per role.
     */
    private function moveMenuItemUnderModules(): void
    {
        $item = MasterMenuItem::where('name', 'Apps Center')->first();
        $modulesHeaderId = MasterMenuItem::where('name', 'MODULES')->where('is_header', true)->value('id');

        if (!$item || !$modulesHeaderId) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $item->id)->get() as $row) {
            $headerRow = RoleMenuStructure::where('role_id', $row->role_id)
                ->where('master_menu_item_id', $modulesHeaderId)
                ->whereNull('parent_id')
                ->first();

            if (!$headerRow) {
                continue;
            }

            RoleMenuStructure::where('role_id', $row->role_id)
                ->where('parent_id', $headerRow->id)
                ->increment('order');

            $row->parent_id = $headerRow->id;
            $row->order = 1;
            $row->save();
        }
    }

    public function down(): void
    {
        AppsTool::where('key', 'financial_analytics')->update(['category' => 'data_analytics']);
        AppsTool::where('key', 'digital_whiteboard')->update(['category' => 'Academic']);
        AppsTool::whereIn('key', $this->noLongerNew)->update(['is_new' => true]);

        $item = MasterMenuItem::where('name', 'Apps Center')->first();
        if (!$item) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $item->id)->get() as $row) {
            $row->parent_id = null;
            $row->order = (int) RoleMenuStructure::where('role_id', $row->role_id)
                ->whereNull('parent_id')
                ->where('id', '!=', $row->id)
                ->max('order') + 1;
            $row->save();
        }
    }
};

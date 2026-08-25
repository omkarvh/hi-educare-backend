<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Put the ID Cards group directly under Certificates in the sidebar.
 *
 * The group was appended to the end of its header (…Asset Management, ID Cards,
 * Reports & Analytics), which is nowhere near the thing it is related to. ID
 * cards and certificates come off the same engine and the same template
 * library, so people look for one right where the other is.
 *
 * Position only — no items, permissions or routes change. Each role is handled
 * independently because roles do not share a menu tree, and a role that has no
 * Certificates entry is simply left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $idCardsItemId = MasterMenuItem::where('name', 'ID Cards')->value('id');
        $certificatesItemIds = MasterMenuItem::where('name', 'Certificates')->pluck('id');

        if (!$idCardsItemId || $certificatesItemIds->isEmpty()) {
            return;
        }

        $groupRows = RoleMenuStructure::where('master_menu_item_id', $idCardsItemId)->get();

        foreach ($groupRows as $row) {
            $certRow = RoleMenuStructure::where('role_id', $row->role_id)
                ->whereIn('master_menu_item_id', $certificatesItemIds)
                ->orderBy('order')
                ->first();

            if (!$certRow) {
                continue;
            }

            // Make room for one slot straight after Certificates.
            RoleMenuStructure::where('role_id', $row->role_id)
                ->where('parent_id', $certRow->parent_id)
                ->where('order', '>', $certRow->order)
                ->where('id', '!=', $row->id)
                ->increment('order');

            $row->parent_id = $certRow->parent_id;
            $row->order = $certRow->order + 1;
            $row->save();
        }
    }

    public function down(): void
    {
        // Send it back to the end of the MODULES header, where it started.
        $idCardsItemId = MasterMenuItem::where('name', 'ID Cards')->value('id');
        $modulesHeaderId = MasterMenuItem::where('name', 'MODULES')->where('is_header', true)->value('id');

        if (!$idCardsItemId) {
            return;
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $idCardsItemId)->get() as $row) {
            $headerStructureId = $modulesHeaderId
                ? optional(
                    RoleMenuStructure::where('role_id', $row->role_id)
                        ->where('master_menu_item_id', $modulesHeaderId)
                        ->whereNull('parent_id')
                        ->first()
                )->id
                : null;

            $row->parent_id = $headerStructureId;
            $row->order = (int) RoleMenuStructure::where('role_id', $row->role_id)
                ->where('parent_id', $headerStructureId)
                ->where('id', '!=', $row->id)
                ->max('order') + 1;
            $row->save();
        }
    }
};

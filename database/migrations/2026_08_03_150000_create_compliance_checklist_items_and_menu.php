<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Phase 5 — inspection-checklist responses. One row per (school, checklist, item)
 * holding the school's status + note. Templates live in config
 * (compliance.inspection_checklists); this only stores answers. Also adds the
 * Inspections and Compliance Calendar menu items.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('checklist_key', 64);
            $table->string('item_key', 100);
            $table->string('status', 16)->default('pending'); // done | pending | na
            $table->text('note')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'checklist_key', 'item_key'], 'cci_unique');
        });

        $this->addMenuItems();
    }

    public function down(): void
    {
        foreach (['school.compliance.inspections.index', 'school.compliance.calendar'] as $route) {
            if ($item = MasterMenuItem::where('route', $route)->first()) {
                RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
                $item->delete();
            }
        }
        Schema::dropIfExists('compliance_checklist_items');
    }

    private function addMenuItems(): void
    {
        $group = MasterMenuItem::where('name', 'Compliance & Governance')->whereNull('route')->first();
        if (!$group) {
            return;
        }

        $new = [
            'Inspections'         => ['route' => 'school.compliance.inspections.index', 'icon' => 'fas fa-fw fa-clipboard-list'],
            'Compliance Calendar' => ['route' => 'school.compliance.calendar',          'icon' => 'fas fa-fw fa-calendar-alt'],
        ];

        foreach (Role::where('name', 'school_admin')->get() as $role) {
            $groupRow = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $group->id)->first();
            if (!$groupRow) {
                continue;
            }
            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $groupRow->id)->max('order');

            foreach ($new as $name => $def) {
                $item = MasterMenuItem::firstOrCreate(
                    ['route' => $def['route']],
                    ['name' => $name, 'module_key' => 'compliance', 'icon' => $def['icon'], 'is_header' => false]
                );
                $order++;
                RoleMenuStructure::firstOrCreate(
                    ['role_id' => $role->id, 'master_menu_item_id' => $item->id, 'parent_id' => $groupRow->id],
                    ['order' => $order]
                );
            }
        }
    }
};

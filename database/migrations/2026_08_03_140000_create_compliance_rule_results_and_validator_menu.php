<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Phase 4 — cached validator findings + the Data Validator and Government
 * Reports menu items. Results are replaced per run (one row per finding).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_rule_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('applies_to', 16);        // student | staff | school
            $table->unsignedBigInteger('record_id');
            $table->string('record_label')->nullable(); // denormalised name for display
            $table->string('rule_key', 64);
            $table->string('severity', 16);          // error | warning
            $table->text('message');
            $table->uuid('run_id');
            $table->timestamps();

            $table->index(['school_id', 'applies_to', 'severity']);
            $table->index(['school_id', 'rule_key']);
        });

        $this->addMenuItems();
    }

    public function down(): void
    {
        foreach (['school.compliance.validator.index', 'school.compliance.reports.index'] as $route) {
            if ($item = MasterMenuItem::where('route', $route)->first()) {
                RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
                $item->delete();
            }
        }
        Schema::dropIfExists('compliance_rule_results');
    }

    private function addMenuItems(): void
    {
        $group = MasterMenuItem::where('name', 'Compliance & Governance')->whereNull('route')->first();
        if (!$group) {
            return;
        }

        $new = [
            'Data Validator'     => ['route' => 'school.compliance.validator.index', 'icon' => 'fas fa-fw fa-check-double'],
            'Government Reports'  => ['route' => 'school.compliance.reports.index',   'icon' => 'fas fa-fw fa-file-export'],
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

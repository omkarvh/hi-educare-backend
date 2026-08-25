<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Phase 2 — the statutory Document Vault. A single unified store for compliance
 * documents that EXPIRE and need renewal: school-level (Fire NOC, Affiliation,
 * PAN…), staff (Police Verification, TET) and student (birth certificate…).
 *
 * Deliberately separate from the existing student_documents / staff_documents
 * tables (bare name + file_path, used for misc uploads across the app) — those
 * stay untouched. This table adds category, dates, status and renewal tracking.
 *
 * owner_type = school|student|staff; owner_id is null for school-level docs
 * (school_id already identifies the owner). Document CATEGORIES come from the
 * installed pack's documentCategories(), so they are country/board correct.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->string('owner_type', 16)->default('school'); // school|student|staff
            $table->unsignedBigInteger('owner_id')->nullable();  // null for school-level

            $table->string('category', 64)->default('other');    // pack documentCategories() key
            $table->string('title');
            $table->string('doc_number')->nullable();
            $table->string('issuing_authority')->nullable();

            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();

            // valid | expiring | expired | no_expiry — computed by DocumentExpiryService
            $table->string('status', 16)->default('no_expiry');
            $table->json('reminder_days')->nullable();           // e.g. [30, 7]

            $table->string('file_path')->nullable();             // private (local) disk

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'owner_type', 'category']);
            $table->index(['school_id', 'expiry_date']);
            $table->index(['school_id', 'status']);
            $table->index(['owner_type', 'owner_id']);
        });

        $this->addMenuItems();
    }

    public function down(): void
    {
        foreach (['school.compliance.documents.index', 'school.compliance.checklist'] as $route) {
            if ($item = MasterMenuItem::where('route', $route)->first()) {
                RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
                $item->delete();
            }
        }
        Schema::dropIfExists('compliance_documents');
    }

    private function addMenuItems(): void
    {
        $group = MasterMenuItem::where('name', 'Compliance & Governance')->whereNull('route')->first();
        if (!$group) {
            return;
        }

        $new = [
            'Document Vault'      => ['route' => 'school.compliance.documents.index', 'icon' => 'fas fa-fw fa-folder-open'],
            'Compliance Checklist'=> ['route' => 'school.compliance.checklist',        'icon' => 'fas fa-fw fa-clipboard-check'],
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

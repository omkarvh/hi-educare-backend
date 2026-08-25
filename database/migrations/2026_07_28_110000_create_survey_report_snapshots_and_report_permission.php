<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Feedback & Surveys — P1 (Reporting).
 *
 *   1. survey_report_snapshots — a frozen aggregate for a survey (optionally a
 *      single recurrence cycle). Writing one is how a report gets "published":
 *      the survey's report_visibility flips at the same time. Reached only via
 *      the school-scoped survey, so it carries no school_id of its own.
 *   2. survey.report.view permission (granted to school_admin) — capability gate
 *      for the results/report screens. A separate "Survey Reports" menu child is
 *      intentionally NOT added; reports are opened per-survey from the list/detail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_report_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->string('cycle_key', 40)->nullable();
            $table->timestamp('generated_at');
            $table->json('payload');                  // the frozen aggregate the report renders
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->index(['survey_id', 'cycle_key']);
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'survey.report.view']);
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo('survey.report.view');
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_report_snapshots');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', 'survey.report.view')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

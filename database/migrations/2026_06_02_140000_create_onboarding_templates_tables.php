<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Region-aware, SuperAdmin-managed onboarding templates.
     * These are platform-global (NO school_id) — a shared catalog reused across schools.
     * See docs/dynamic-onboarding-templates-plan.md
     */
    public function up(): void
    {
        Schema::create('onboarding_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // NULL country_code = global template (offered to every school).
            $table->string('country_code', 8)->nullable()->index();
            $table->string('board')->nullable()->comment('e.g. CBSE, ICSE, CBC, National');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            // At most one default per country_code (suggested when a school in that region onboards).
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('onboarding_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_template_id')->constrained()->cascadeOnDelete();
            // class_group | subject_group | grade_scale | fee_type | term_set
            $table->string('type', 32)->index();
            $table->string('label');
            $table->string('icon')->nullable();
            $table->json('payload');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_template_items');
        Schema::dropIfExists('onboarding_templates');
    }
};

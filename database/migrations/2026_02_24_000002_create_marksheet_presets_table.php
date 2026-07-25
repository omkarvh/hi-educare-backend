<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marksheet_presets', function (Blueprint $table) {
            $table->id();
            // NULL school_id = system preset available to all schools.
            // Non-null = school-specific custom preset.
            $table->foreignId('school_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('description')->nullable();
            // The column definition array — same structure as report_card_setups.column_config
            $table->json('column_config');
            // Visual style overrides
            $table->json('style_config')->nullable();
            // Section toggles (attendance, signatures, grading scale)
            $table->json('section_config')->nullable();
            // System presets cannot be deleted by school admins
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marksheet_presets');
    }
};

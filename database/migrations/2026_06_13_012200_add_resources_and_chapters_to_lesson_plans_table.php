<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add resources_required (e.g. "Black board, chalk, flashcards") and
 * chapter_names (multi-chapter plans) columns to lesson_plans so that
 * schools can capture the full detail seen in their paper-based plans.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_plans', function (Blueprint $table) {
            $table->text('resources_required')->nullable()->after('planned_periods');
            $table->text('chapter_names')->nullable()->after('resources_required');
        });
    }

    public function down(): void
    {
        Schema::table('lesson_plans', function (Blueprint $table) {
            $table->dropColumn(['resources_required', 'chapter_names']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // It's good practice to check for the doctrine/dbal package
        // which is required for modifying columns.
        // The user already has it in composer.json.
        Schema::table('study_materials', function (Blueprint $table) {
            $table->foreignId('syllabus_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            // Revert back to not nullable if migration is rolled back
            $table->foreignId('syllabus_id')->nullable(false)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fix the syllabus_id FK on study_materials.
     * 
     * The original migration used onDelete('cascade'), but since
     * syllabus_id was later made nullable, the FK should use 'set null'
     * to prevent accidental cascade-deletion of materials when a
     * syllabus topic is deleted.
     */
    public function up(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            // Drop the old FK constraint
            $table->dropForeign(['syllabus_id']);
            // Re-add with SET NULL instead of CASCADE
            $table->foreign('syllabus_id')
                  ->references('id')
                  ->on('syllabuses')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            $table->dropForeign(['syllabus_id']);
            $table->foreign('syllabus_id')
                  ->references('id')
                  ->on('syllabuses')
                  ->onDelete('cascade');
        });
    }
};

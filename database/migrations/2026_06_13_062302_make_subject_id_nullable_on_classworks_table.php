<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Logbook entries are class-wide, not subject-specific.
     * Allow subject_id to be null so logbook entries can be stored without a subject.
     */
    public function up(): void
    {
        Schema::table('classworks', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->foreignId('subject_id')->nullable()->change();
            $table->foreign('subject_id')->references('id')->on('subjects')->nullOnDelete();
        });
    }

    /**
     * Restore subject_id to NOT NULL with cascadeOnDelete.
     */
    public function down(): void
    {
        // First, fill any NULLs so the NOT NULL constraint can be applied.
        // In a rollback scenario this is best-effort — pick the first subject in the same school.
        \Illuminate\Support\Facades\DB::statement('
            UPDATE classworks
            SET subject_id = (
                SELECT MIN(s.id) FROM subjects s WHERE s.school_id = classworks.school_id
            )
            WHERE subject_id IS NULL
        ');

        Schema::table('classworks', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->foreignId('subject_id')->nullable(false)->change();
            $table->foreign('subject_id')->references('id')->on('subjects')->cascadeOnDelete();
        });
    }
};

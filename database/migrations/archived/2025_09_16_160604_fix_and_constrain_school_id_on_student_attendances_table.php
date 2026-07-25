<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * school_id was added directly to the create_student_attendances_table migration.
     * This migration is now a no-op kept for historical compatibility.
     */
    public function up(): void
    {
        // school_id column and its foreign key are defined in the create migration.
        // No action needed.
    }

    public function down(): void
    {
        // No action needed.
    }
};

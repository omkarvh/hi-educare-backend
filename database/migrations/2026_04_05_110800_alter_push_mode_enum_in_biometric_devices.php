<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify ENUM column directly using raw SQL since Doctrine DBAL has issues with ENUMs in Laravel
        DB::statement("ALTER TABLE biometric_devices MODIFY COLUMN push_mode ENUM('agent', 'push', 'camera') DEFAULT 'agent'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If rolling back and 'camera' exists, it might cause issues, 
        // so we just reset the enum to the default two values.
        // It will fail if there are existing rows with 'camera'.
        DB::statement("ALTER TABLE biometric_devices MODIFY COLUMN push_mode ENUM('agent', 'push') DEFAULT 'agent'");
    }
};

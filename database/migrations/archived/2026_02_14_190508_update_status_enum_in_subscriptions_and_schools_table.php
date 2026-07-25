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
        // Fix for 'Data truncated' error.
        // The subscriptions table 'status' column likely doesn't have 'inactive' in its ENUM list.
        // We update it to include all necessary statuses.
        // Using raw SQL because Laravel Schema builder has limitations with changing ENUMs on some DBs.
        DB::statement("ALTER TABLE subscriptions MODIFY COLUMN status ENUM('active', 'inactive', 'expired', 'cancelled', 'pending') NOT NULL DEFAULT 'inactive'");

        // Also ensuring schools table has it, although checking schema showed it was varchar, 
        // enforcing consistent ENUM isn't a bad idea, but let's stick to fixing the known error first 
        // and not break the schools table if it's already working as varchar.
        // However, if we want strict typing, we could change it, but 'varchar' is safe for 'inactive' string.
        // So we ONLY focus on the subscriptions table which threw the error.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to original (assumed)
        // DB::statement("ALTER TABLE subscriptions MODIFY COLUMN status ENUM('active', 'expired') NOT NULL DEFAULT 'active'");
    }
};

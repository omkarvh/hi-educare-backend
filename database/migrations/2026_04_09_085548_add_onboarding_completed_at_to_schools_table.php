<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->timestamp('onboarding_completed_at')->nullable()->after('status');
        });

        // Backfill: Mark existing schools that already have an academic session as onboarded
        DB::statement('
            UPDATE schools
            SET onboarding_completed_at = created_at
            WHERE id IN (SELECT DISTINCT school_id FROM academic_sessions)
        ');
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('onboarding_completed_at');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: per-session toggle to expose finalized evaluated copies to parents
 * in the parent portal. (`sync_to_report_card` already exists from Phase 1.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('osm_sessions', function (Blueprint $table) {
            $table->boolean('publish_to_parent')->default(false)->after('sync_to_report_card');
        });
    }

    public function down(): void
    {
        Schema::table('osm_sessions', function (Blueprint $table) {
            $table->dropColumn('publish_to_parent');
        });
    }
};

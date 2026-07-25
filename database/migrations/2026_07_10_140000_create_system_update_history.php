<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persisted history for the platform updater. Previously the version transition
 * lived only in transient session state and was lost after finalize, so the
 * operator had no record of what was deployed and when. Each finalized deploy
 * (and each rollback) writes one row here for the Software Updates page.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_update_history')) {
            Schema::create('system_update_history', function (Blueprint $table) {
                $table->id();
                $table->string('previous_version', 32)->nullable();
                $table->string('new_version', 32)->nullable();
                $table->string('status', 20)->default('success'); // success | rolled_back | failed
                $table->unsignedInteger('file_count')->nullable();
                $table->string('performed_by')->nullable(); // admin name/email snapshot
                $table->text('note')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_update_history');
    }
};

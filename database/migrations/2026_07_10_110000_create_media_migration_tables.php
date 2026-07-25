<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ledger for the Infrastructure Center media migration engine. Every file to
 * move is a row, so a run is fully resumable after a crash/timeout — the step
 * processor only ever touches rows that are not yet done.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media_migration_runs')) {
            Schema::create('media_migration_runs', function (Blueprint $table) {
                $table->id();
                $table->string('source_disk');
                $table->string('dest_disk');
                // planning | ready | running | paused | completed | cutover | rolled_back | failed
                $table->string('state')->default('planning')->index();
                $table->unsignedBigInteger('total_files')->default(0);
                $table->unsignedBigInteger('done_files')->default(0);
                $table->unsignedBigInteger('failed_files')->default(0);
                $table->unsignedBigInteger('total_bytes')->default(0);
                $table->unsignedBigInteger('done_bytes')->default(0);
                $table->text('note')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('media_migration_items')) {
            Schema::create('media_migration_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('run_id')->constrained('media_migration_runs')->cascadeOnDelete();
                $table->string('path', 1024);
                $table->unsignedBigInteger('size')->default(0);
                // pending | done | failed
                $table->string('status')->default('pending');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->text('error')->nullable();
                $table->timestamps();

                $table->index(['run_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_migration_items');
        Schema::dropIfExists('media_migration_runs');
    }
};

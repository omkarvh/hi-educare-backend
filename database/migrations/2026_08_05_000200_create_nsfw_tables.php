<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NSFW / Content-Safety module — Phase 1 schema.
 *
 * `nsfw_scans` is the incremental scan ledger: one row per discovered image.
 * Discovery (disk sweep) inserts `pending` rows; a scan engine (browser/Node/
 * Chrome) writes the verdict; flagged images are quarantined off the public disk.
 * Already-scanned files are never re-scanned — that is the whole low-load promise.
 *
 * `nsfw_whitelist_hashes` remembers images a human confirmed as clean (by content
 * hash) so a restored false-positive can never be re-flagged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nsfw_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('disk', 32)->default('public');
            $table->string('path', 500);
            $table->string('sha256', 64)->nullable()->index();
            $table->string('source_key', 64)->nullable()->comment('module the image belongs to, e.g. gallery/website/student_photo');
            $table->string('scannable_type', 128)->nullable();
            $table->unsignedBigInteger('scannable_id')->nullable();
            $table->enum('status', ['pending', 'clean', 'flagged', 'quarantined', 'error', 'skipped'])->default('pending');
            $table->decimal('unsafe_score', 5, 4)->nullable()->comment('0..1 probability the image is unsafe');
            $table->json('labels')->nullable()->comment('per-class scores from the engine');
            $table->string('engine', 16)->nullable()->comment('node|chrome|browser');
            $table->string('quarantine_path', 500)->nullable()->comment('where the file was moved on the private disk');
            $table->timestamp('scanned_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_action', 24)->nullable()->comment('restored|deleted|kept');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['disk', 'path'], 'nsfw_scans_disk_path_unique');
            $table->index(['status']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('nsfw_whitelist_hashes', function (Blueprint $table) {
            $table->id();
            $table->string('sha256', 64)->unique();
            $table->foreignId('whitelisted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nsfw_whitelist_hashes');
        Schema::dropIfExists('nsfw_scans');
    }
};

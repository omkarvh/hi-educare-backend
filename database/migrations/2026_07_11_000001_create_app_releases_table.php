<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uploaded app binaries (APK / Windows EXE) for the App Distribution center.
 * One row per uploaded artifact; exactly one row per (app_key, platform) is
 * is_active and served by the download route. Store links (Play/App Store)
 * live in the Setting table (appdist_* keys), not here — this table only
 * tracks self-hosted files on the media_private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_releases')) {
            Schema::create('app_releases', function (Blueprint $table) {
                $table->id();
                $table->string('app_key', 40);            // parent | staff | driver | zk_sync_agent | camera_agent
                $table->string('platform', 20);           // android_apk | windows_exe
                $table->string('version', 40)->nullable();
                $table->string('file_name');              // original upload filename (served as download name)
                $table->string('file_path');              // path on the media_private disk
                $table->unsignedBigInteger('file_size');  // bytes
                $table->char('sha256', 64)->nullable();
                $table->text('release_notes')->nullable();
                $table->boolean('is_active')->default(false);
                $table->string('uploaded_by')->nullable(); // admin name/email snapshot
                $table->timestamps();

                $table->index(['app_key', 'platform', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};

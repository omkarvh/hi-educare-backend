<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Export Hub (data_import_export tool) — app-owned tables only.
 *
 * apps_export_presets — saved column/filter combinations per school.
 * apps_export_logs    — one row per generated export; doubles as the
 *                       sensitive-data audit trail (who exported what, when).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apps_export_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_key', 60);
            $table->string('name', 120);
            $table->json('columns_json');
            $table->json('filters_json')->nullable();
            $table->boolean('is_shared')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'source_key']);
        });

        Schema::create('apps_export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_key', 60);
            $table->string('format', 10); // csv | xlsx
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedSmallInteger('column_count')->default(0);
            $table->json('columns_json');
            $table->json('filters_json')->nullable();
            $table->boolean('contains_sensitive')->default(false);
            $table->timestamps();

            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apps_export_logs');
        Schema::dropIfExists('apps_export_presets');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Engagement module renders creatives (birthday cards, festival banners) to
 * a PNG on the private disk, not to HTML. The original generated_documents table
 * only had a required `html_content` column and no file pointer — so:
 *   - add nullable `file_path` + `file_disk` for the rendered image, and
 *   - make `html_content` nullable so image-only rows are valid.
 * Existing certificate/ID-card rows (which DO store html_content) are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generated_documents', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('html_content');
            $table->string('file_disk')->nullable()->after('file_path');
        });

        // Make html_content nullable (image-only rows carry no HTML). Guarded so
        // the migration is safe on drivers where doctrine/dbal change() differs.
        if (Schema::hasColumn('generated_documents', 'html_content')) {
            try {
                Schema::table('generated_documents', function (Blueprint $table) {
                    $table->longText('html_content')->nullable()->change();
                });
            } catch (\Throwable $e) {
                // Fallback for environments without doctrine/dbal: raw SQL (MySQL).
                try {
                    \Illuminate\Support\Facades\DB::statement(
                        'ALTER TABLE generated_documents MODIFY html_content LONGTEXT NULL'
                    );
                } catch (\Throwable $inner) {
                    // Leave as-is; image rows can pass an empty string if needed.
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('generated_documents', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'file_disk']);
        });
    }
};

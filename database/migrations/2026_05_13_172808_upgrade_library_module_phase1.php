<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enrich library_books with Google Books API-compatible fields
        Schema::table('library_books', function (Blueprint $table) {
            $table->text('description')->nullable()->after('isbn');
            $table->smallInteger('publication_year')->unsigned()->nullable()->after('description');
            $table->string('edition', 50)->nullable()->after('publication_year');
            $table->string('language', 50)->nullable()->after('edition');
            $table->integer('page_count')->unsigned()->nullable()->after('language');
            $table->string('cover_image_url', 500)->nullable()->after('page_count');
            $table->string('subject', 255)->nullable()->after('cover_image_url');
            $table->string('barcode', 100)->nullable()->unique()->after('subject');
        });

        // 2. Add library settings to schools table
        Schema::table('schools', function (Blueprint $table) {
            $table->json('library_settings')->nullable()->after('sms_config');
        });
    }

    public function down(): void
    {
        Schema::table('library_books', function (Blueprint $table) {
            $table->dropColumn([
                'description', 'publication_year', 'edition',
                'language', 'page_count', 'cover_image_url',
                'subject', 'barcode',
            ]);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('library_settings');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tracks which social platforms a content item was posted to.
     * Stored as JSON, e.g.: {"facebook": true, "instagram": false}
     */
    public function up(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->json('social_posted_to')->nullable()->after('published_at');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->json('social_posted_to')->nullable()->after('description');
        });

        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->json('social_posted_to')->nullable()->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->dropColumn('social_posted_to');
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('social_posted_to');
        });
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->dropColumn('social_posted_to');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The encrypted:array cast outputs a base64 string, not valid JSON.
     * Change the column from json → longText to support encrypted storage.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->longText('social_media_config')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->json('social_media_config')->nullable()->change();
        });
    }
};

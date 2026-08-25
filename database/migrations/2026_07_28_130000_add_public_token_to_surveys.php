<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback & Surveys — P3 (public links).
 *
 * A globally-unique share token for surveys whose audience_type is public/mixed.
 * Because the public respond page has no logged-in user (and thus no tenant
 * context), the token is how the page resolves which survey — and school — a
 * visitor is answering. Nullable: internal-only surveys never get one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->string('public_token', 40)->nullable()->unique()->after('audience_type');
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};

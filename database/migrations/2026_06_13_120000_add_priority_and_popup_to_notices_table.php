<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            // Priority drives sorting + a badge in the app: normal | high | urgent
            $table->string('priority')->default('normal')->after('content');

            // When true, the app shows this notice as a launch-time "News Alert"
            // popup until the parent dismisses it (optionally auto-expiring).
            $table->boolean('is_popup')->default(false)->after('priority');
            $table->timestamp('popup_expires_at')->nullable()->after('is_popup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->dropColumn(['priority', 'is_popup', 'popup_expires_at']);
        });
    }
};

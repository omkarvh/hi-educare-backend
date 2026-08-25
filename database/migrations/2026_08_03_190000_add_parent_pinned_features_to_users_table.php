<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persists the parent app's "Pinned" home shortcuts per user, so they survive a
 * reinstall and follow the parent to a new device (Recently-used stays local —
 * it is ephemeral, device-specific behaviour). App-only feature; nullable so a
 * parent who never customises just gets the app's default four.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'parent_pinned_features')) {
                $table->json('parent_pinned_features')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'parent_pinned_features')) {
                $table->dropColumn('parent_pinned_features');
            }
        });
    }
};

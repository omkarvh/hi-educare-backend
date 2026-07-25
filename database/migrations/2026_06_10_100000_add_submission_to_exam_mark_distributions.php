<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 — marks integrity. Adds a teacher "submitted" marker alongside the
 * admin "locked" marker (locked_at/locked_by added in Phase 0). Workflow:
 *   teacher enters → submits (submitted_at) → admin finalises (locked_at).
 * A locked distribution is read-only until an admin unlocks it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_mark_distributions', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('locked_by');
            $table->foreignId('submitted_by')->nullable()->after('submitted_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exam_mark_distributions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn('submitted_at');
        });
    }
};

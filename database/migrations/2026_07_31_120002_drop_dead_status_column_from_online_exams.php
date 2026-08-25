<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retire `online_exams.status`.
 *
 * It was an enum(pending,active,completed) that NOTHING has ever read: the
 * model's getStatusAttribute() accessor shadowed it from the day the table was
 * created and returned a value computed from the clock instead. So the stored
 * value was arbitrary — every row said 'pending' — while every screen showed
 * something else. A column that cannot be trusted and cannot be queried is
 * worse than no column, because the next person to find it will believe it.
 *
 * Two things had to happen before this was safe, and both did in P2:
 *   - `publish_state` took over the real lifecycle (draft/published/archived);
 *   - the two views that printed `$exam->status` now call `windowState()`.
 *
 * The accessor itself is removed from the model in the same change.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('online_exams') && Schema::hasColumn('online_exams', 'status')) {
            Schema::table('online_exams', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('online_exams') && !Schema::hasColumn('online_exams', 'status')) {
            Schema::table('online_exams', function (Blueprint $table) {
                $table->enum('status', ['pending', 'active', 'completed'])
                    ->default('pending')
                    ->after('passing_marks');
            });
        }
    }
};

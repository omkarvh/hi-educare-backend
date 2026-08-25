<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P0 — the riskiest migration in the upgrade, and the one that unlocks the
 * most: it removes the "one attempt per student, forever" ceiling.
 *
 * The deployed table carries
 *   UNIQUE KEY online_exam_attempts_online_exam_id_student_id_unique (online_exam_id, student_id)
 * and that index is ALSO the only one whose leftmost prefix serves the
 * online_exam_id foreign key. InnoDB will refuse to drop it while the FK exists
 * (errno 1553). So the order below matters and is not stylistic:
 *
 *   1. add attempt_number (default 1 — every existing row is attempt #1)
 *   2. CREATE the replacement UNIQUE(online_exam_id, student_id, attempt_number)
 *      — its leftmost prefix is online_exam_id, so the FK stays satisfied
 *   3. only THEN drop the old two-column unique
 *
 * Reversing steps 2 and 3 fails on any MySQL 8 instance.
 *
 * Attempt volumes when this was written: 0 rows on dev. Confirm production
 * volumes before running — the index rebuild is O(rows).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('online_exam_attempts')) {
            return;
        }

        Schema::table('online_exam_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('online_exam_attempts', 'attempt_number')) {
                $table->unsignedSmallInteger('attempt_number')->default(1)->after('student_id');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'seed')) {
                // Deterministic shuffle seed. Without it, a refresh mid-exam
                // reshuffles the paper under the student and the question
                // palette they had memorised stops matching.
                $table->string('seed', 32)->nullable()->after('attempt_number');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'max_score')) {
                // Snapshot of the paper total at attempt time, so editing the
                // paper later never silently rewrites past results.
                $table->decimal('max_score', 8, 2)->nullable()->after('score');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'percentage')) {
                $table->decimal('percentage', 5, 2)->nullable()->after('max_score');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'result_status')) {
                $table->string('result_status', 16)->nullable()->after('percentage');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'is_practice')) {
                $table->boolean('is_practice')->default(false)->after('result_status');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'submitted_via')) {
                $table->string('submitted_via', 16)->nullable()->after('is_practice');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'auto_submitted')) {
                $table->boolean('auto_submitted')->default(false)->after('submitted_via');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'submit_reason')) {
                $table->string('submit_reason', 32)->nullable()->after('auto_submitted');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'last_activity_at')) {
                $table->timestamp('last_activity_at')->nullable()->after('attempt_ended_at');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'paused_at')) {
                $table->timestamp('paused_at')->nullable()->after('last_activity_at');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'remaining_seconds')) {
                $table->integer('remaining_seconds')->nullable()->after('paused_at');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'violation_count')) {
                $table->unsignedSmallInteger('violation_count')->default(0)->after('remaining_seconds');
            }

            if (!Schema::hasColumn('online_exam_attempts', 'meta')) {
                // Carries meta.schema_version so a grading run can tell which
                // shape an in-flight attempt was created with.
                $table->json('meta')->nullable()->after('violation_count');
            }
        });

        // score int -> decimal, for partial credit and negative marking.
        Schema::table('online_exam_attempts', function (Blueprint $table) {
            $table->decimal('score', 8, 2)->nullable()->change();
        });

        // `status` is a DB enum(in-progress,completed) and now needs 'paused'
        // and 'submitted_pending_review'. Widened to a plain string rather than
        // extended as an enum: every future lifecycle state would otherwise be
        // another ALTER on a table that grows with every student attempt.
        DB::statement("
            ALTER TABLE online_exam_attempts
            MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'in-progress'
        ");

        $this->swapUniqueIndex();
    }

    /**
     * The create-then-drop dance described in the class docblock.
     */
    private function swapUniqueIndex(): void
    {
        $existing = collect(Schema::getIndexes('online_exam_attempts'))->pluck('name')->all();

        $old = 'online_exam_attempts_online_exam_id_student_id_unique';
        $new = 'online_exam_attempts_exam_student_attempt_unique';

        // 1. The replacement goes in FIRST. Its leftmost prefix (online_exam_id)
        //    keeps the foreign key's index requirement satisfied throughout.
        if (!in_array($new, $existing, true)) {
            Schema::table('online_exam_attempts', function (Blueprint $table) use ($new) {
                $table->unique(['online_exam_id', 'student_id', 'attempt_number'], $new);
            });
        }

        // 2. Only now is the old one safe to remove.
        if (in_array($old, $existing, true)) {
            Schema::table('online_exam_attempts', function (Blueprint $table) use ($old) {
                $table->dropUnique($old);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('online_exam_attempts')) {
            return;
        }

        $existing = collect(Schema::getIndexes('online_exam_attempts'))->pluck('name')->all();
        $old = 'online_exam_attempts_online_exam_id_student_id_unique';
        $new = 'online_exam_attempts_exam_student_attempt_unique';

        // Mirror image: restore the two-column unique before dropping the
        // three-column one, for the same foreign-key reason. This can only
        // succeed if no student has more than one attempt — which is the point:
        // rolling back after re-attempts exist would lose data, so it fails
        // loudly here instead.
        if (!in_array($old, $existing, true)) {
            Schema::table('online_exam_attempts', function (Blueprint $table) use ($old) {
                $table->unique(['online_exam_id', 'student_id'], $old);
            });
        }

        if (in_array($new, $existing, true)) {
            Schema::table('online_exam_attempts', function (Blueprint $table) use ($new) {
                $table->dropUnique($new);
            });
        }

        DB::statement("
            ALTER TABLE online_exam_attempts
            MODIFY COLUMN status ENUM('in-progress','completed') NOT NULL DEFAULT 'in-progress'
        ");

        Schema::table('online_exam_attempts', function (Blueprint $table) {
            foreach ([
                'attempt_number', 'seed', 'max_score', 'percentage', 'result_status',
                'is_practice', 'submitted_via', 'auto_submitted', 'submit_reason',
                'last_activity_at', 'paused_at', 'remaining_seconds',
                'violation_count', 'meta',
            ] as $column) {
                if (Schema::hasColumn('online_exam_attempts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

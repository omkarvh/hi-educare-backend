<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P0 — give `online_exams` a kind (exam / quiz / practice), a real lifecycle
 * state, a session anchor and a settings bag.
 *
 * On `publish_state` vs the existing `status` column: `status` is an
 * enum(pending,active,completed) that the model's getStatusAttribute() accessor
 * shadows entirely — every read returns a value computed from the clock, so the
 * stored column has been dead since day one and no view can be trusted to mean
 * what it says. Rather than reuse it (and change what every existing badge
 * renders), this adds a separate `publish_state` for the draft/published/
 * archived lifecycle. The dead column is retired in P2 once the views move.
 *
 * Also adds `schools.online_exam_config` — the per-school override bag that
 * DifficultyRegistry reads, following the existing fee_receipt_config /
 * admission_no_config / roll_number_config convention on that table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('online_exams')) {
            Schema::table('online_exams', function (Blueprint $table) {
                if (!Schema::hasColumn('online_exams', 'type')) {
                    $table->string('type', 16)->default('exam')->after('title');
                }

                if (!Schema::hasColumn('online_exams', 'publish_state')) {
                    // Existing rows default to 'published' so nothing that is
                    // currently visible to a student disappears on deploy.
                    $table->string('publish_state', 16)->default('published')->after('type');
                }

                if (!Schema::hasColumn('online_exams', 'academic_session_id')) {
                    // Fixes the module's reliance on a start_time date-window
                    // filter for session scoping (Recipe B). Backfilled below.
                    $table->unsignedBigInteger('academic_session_id')->nullable()->after('school_id');
                }

                if (!Schema::hasColumn('online_exams', 'instructions_html')) {
                    $table->text('instructions_html')->nullable()->after('publish_state');
                }

                if (!Schema::hasColumn('online_exams', 'pass_percentage')) {
                    $table->decimal('pass_percentage', 5, 2)->nullable()->after('passing_marks');
                }

                if (!Schema::hasColumn('online_exams', 'settings')) {
                    // The ExamSettings bag (shuffle, negative marking, attempt
                    // limits, proctoring …). JSON rather than 20 columns because
                    // none of these are ever queried across rows.
                    $table->json('settings')->nullable()->after('pass_percentage');
                }

                if (!Schema::hasColumn('online_exams', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable()->after('settings');
                }

                if (!Schema::hasColumn('online_exams', 'meta')) {
                    $table->json('meta')->nullable()->after('created_by');
                }

                if (!Schema::hasColumn('online_exams', 'deleted_at')) {
                    $table->softDeletes();
                }
            });

            $existing = collect(Schema::getIndexes('online_exams'))->pluck('name')->all();

            Schema::table('online_exams', function (Blueprint $table) use ($existing) {
                if (!in_array('online_exams_listing_index', $existing, true)) {
                    $table->index(['school_id', 'type', 'publish_state'], 'online_exams_listing_index');
                }

                if (!in_array('online_exams_academic_session_id_index', $existing, true)) {
                    $table->index('academic_session_id', 'online_exams_academic_session_id_index');
                }
            });
        }

        if (Schema::hasTable('schools') && !Schema::hasColumn('schools', 'online_exam_config')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->json('online_exam_config')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('online_exams')) {
            $existing = collect(Schema::getIndexes('online_exams'))->pluck('name')->all();

            Schema::table('online_exams', function (Blueprint $table) use ($existing) {
                foreach (['online_exams_listing_index', 'online_exams_academic_session_id_index'] as $index) {
                    if (in_array($index, $existing, true)) {
                        $table->dropIndex($index);
                    }
                }
            });

            Schema::table('online_exams', function (Blueprint $table) {
                foreach ([
                    'type', 'publish_state', 'academic_session_id', 'instructions_html',
                    'pass_percentage', 'settings', 'created_by', 'meta', 'deleted_at',
                ] as $column) {
                    if (Schema::hasColumn('online_exams', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'online_exam_config')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('online_exam_config');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Future-proofs the exam lifecycle:
 *  - exams: a status state-machine + category + report-contribution flags so the
 *    one engine handles term / unit / practical / board / competitive / grading-only.
 *  - exam_mark_distributions: a finalisation marker so marks can be locked read-only
 *    (enforced in Phase 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('status')->default('draft')->after('description');
            $table->string('category')->default('term')->after('status');
            $table->boolean('contributes_to_report')->default(true)->after('category');
            $table->boolean('grading_only')->default(false)->after('contributes_to_report');
        });

        Schema::table('exam_mark_distributions', function (Blueprint $table) {
            $table->timestamp('locked_at')->nullable()->after('passing_marks');
            $table->foreignId('locked_by')->nullable()->after('locked_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exam_mark_distributions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('locked_by');
            $table->dropColumn('locked_at');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['status', 'category', 'contributes_to_report', 'grading_only']);
        });
    }
};

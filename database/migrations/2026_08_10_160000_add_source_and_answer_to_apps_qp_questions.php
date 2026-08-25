<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two additive columns on the QPG bank:
 *  - source_question_bank_id: which Online-Exam-bank question this was copied
 *    from, so a re-import updates the same row instead of duplicating it.
 *  - answer_key_text: a printable answer for structured types (fill / match /
 *    ordering) whose answer can't live in apps_qp_options, so the answer key
 *    can show it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apps_qp_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('source_question_bank_id')->nullable()->after('created_by');
            $table->text('answer_key_text')->nullable()->after('source_question_bank_id');

            $table->index(['school_id', 'source_question_bank_id'], 'qp_q_source');
        });
    }

    public function down(): void
    {
        Schema::table('apps_qp_questions', function (Blueprint $table) {
            $table->dropIndex('qp_q_source');
            $table->dropColumn(['source_question_bank_id', 'answer_key_text']);
        });
    }
};

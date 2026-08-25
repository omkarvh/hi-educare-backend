<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TC & Exit Management — Slice 1.
 *
 * `reason_for_leaving` alone cannot answer "who left in June", "how many
 * transferred out vs dropped out", or "which TC number did we give them".
 * These columns record the exit as an EVENT.
 *
 * `exit_class_id` / `exit_session_id` are a deliberate SNAPSHOT, not a join:
 * the enrollment is mutated by the same transaction that writes them, and the
 * class ladder can be re-organised years later. A TC reprinted in 2031 must
 * still say the class the child actually left from.
 *
 * Every column is nullable — an exit with no TC at all (struck off, relocated,
 * simply stopped coming) is a first-class case.
 *
 * @see docs/student-exit-tc-plan.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('exit_type', 20)->nullable()->after('reason_for_leaving')->index();
            $table->date('leaving_date')->nullable()->after('exit_type');

            $table->unsignedBigInteger('exit_class_id')->nullable()->after('leaving_date');
            $table->unsignedBigInteger('exit_session_id')->nullable()->after('exit_class_id');
            $table->unsignedBigInteger('exited_by')->nullable()->after('exit_session_id');

            $table->string('tc_number', 40)->nullable()->after('exited_by');
            $table->date('tc_issued_on')->nullable()->after('tc_number');
            $table->unsignedBigInteger('tc_document_id')->nullable()->after('tc_issued_on');
        });

        // Foreign keys added separately so a partially-seeded tenant DB (missing
        // generated_documents, for instance) fails loudly on ONE key rather than
        // rolling back the whole column set.
        Schema::table('students', function (Blueprint $table) {
            $table->foreign('exit_class_id')->references('id')->on('school_classes')->nullOnDelete();
            $table->foreign('exit_session_id')->references('id')->on('academic_sessions')->nullOnDelete();
            $table->foreign('exited_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('tc_document_id')->references('id')->on('generated_documents')->nullOnDelete();
        });

        // A school may reuse a TC number across years by accident; the app warns
        // rather than blocks (legacy numbering is common), so this index exists
        // to make the register's duplicate lookup cheap, NOT to enforce.
        Schema::table('students', function (Blueprint $table) {
            $table->index(['school_id', 'tc_number'], 'students_school_tc_number_index');
            $table->index(['school_id', 'leaving_date'], 'students_school_leaving_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['exit_class_id']);
            $table->dropForeign(['exit_session_id']);
            $table->dropForeign(['exited_by']);
            $table->dropForeign(['tc_document_id']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_school_tc_number_index');
            $table->dropIndex('students_school_leaving_date_index');
            $table->dropIndex(['exit_type']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'exit_type', 'leaving_date', 'exit_class_id', 'exit_session_id',
                'exited_by', 'tc_number', 'tc_issued_on', 'tc_document_id',
            ]);
        });
    }
};

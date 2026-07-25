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
        Schema::table('student_cocurricular_grades', function (Blueprint $table) {
            // Drop foreign key because MySQL uses the unique index for this foreign key
            $table->dropForeign(['student_id']);

            // Drop old unique index that doesn't include exam_id
            $table->dropUnique('student_cocurricular_grade_unique');

            // Add new nullable exam_id
            $table->foreignId('exam_id')
                ->nullable()
                ->after('academic_session_id')
                ->constrained('exams')
                ->nullOnDelete();

            // Recreate unique index including exam_id
            $table->unique(
                ['student_id', 'academic_session_id', 'cocurricular_area_id', 'exam_id'],
                'student_cocurricular_grade_unique_exam'
            );

            // Recreate the foreign key
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_cocurricular_grades', function (Blueprint $table) {
            $table->dropUnique('student_cocurricular_grade_unique_exam');
            $table->dropForeign(['exam_id']);
            $table->dropColumn('exam_id');
            // Revert to old unique index
            $table->unique(
                ['student_id', 'academic_session_id', 'cocurricular_area_id'],
                'student_cocurricular_grade_unique'
            );
        });
    }
};

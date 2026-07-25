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
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->index(['student_id', 'school_class_id', 'section_id'], 'attendance_lookup_index');
            $table->index(['school_id', 'attendance_date'], 'attendance_report_index');
        });

        Schema::table('exam_marks', function (Blueprint $table) {
            $table->index(['student_id', 'exam_mark_distribution_id'], 'mark_student_dist_index');
        });

        Schema::table('exam_mark_distributions', function (Blueprint $table) {
            $table->index(['exam_id', 'school_class_id', 'subject_id'], 'dist_scaling_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropIndex('attendance_lookup_index');
            $table->dropIndex('attendance_report_index');
        });

        Schema::table('exam_marks', function (Blueprint $table) {
            $table->dropIndex('mark_student_dist_index');
        });

        Schema::table('exam_mark_distributions', function (Blueprint $table) {
            $table->dropIndex('dist_scaling_index');
        });
    }
};

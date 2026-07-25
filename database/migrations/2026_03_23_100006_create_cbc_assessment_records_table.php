<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbc_assessment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cbc_assessment_id')->constrained('cbc_assessments')->cascadeOnDelete();
            $table->foreignId('cbc_sub_strand_id')->constrained('cbc_sub_strands')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('teacher_comment')->nullable();
            $table->timestamps();

            $table->unique(['cbc_assessment_id', 'cbc_sub_strand_id', 'student_id'], 'cbc_record_unique');
            $table->index('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_assessment_records');
    }
};

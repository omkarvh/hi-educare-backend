<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbc_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('assessment_name');
            $table->date('assessment_date');
            $table->string('task_type')->comment('Project, Oral, Written, Practical, etc.');
            $table->unsignedTinyInteger('max_rating')->default(4);
            $table->timestamps();

            $table->index(['school_id', 'section_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_assessments');
    }
};

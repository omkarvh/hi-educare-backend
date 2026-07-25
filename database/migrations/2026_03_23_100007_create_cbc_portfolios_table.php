<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbc_portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cbc_assessment_id')->constrained('cbc_assessments')->cascadeOnDelete();
            $table->foreignId('cbc_sub_strand_id')->constrained('cbc_sub_strands')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_type', 20)->nullable();
            $table->string('caption')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_portfolios');
    }
};

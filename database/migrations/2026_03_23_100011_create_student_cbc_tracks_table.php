<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_cbc_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cbc_track_id')->constrained('cbc_tracks')->cascadeOnDelete();
            $table->json('elective_subject_ids')->nullable();
            $table->timestamps();

            $table->unique('student_id');
            $table->index('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_cbc_tracks');
    }
};

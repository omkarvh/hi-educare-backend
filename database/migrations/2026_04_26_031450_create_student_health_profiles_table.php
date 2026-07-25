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
        Schema::create('student_health_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->text('allergies')->nullable();
            $table->text('chronic_conditions')->nullable();
            $table->text('regular_medications')->nullable();
            $table->text('emergency_instructions')->nullable();
            $table->text('special_needs')->nullable();
            $table->string('family_doctor_name')->nullable();
            $table->string('family_doctor_phone')->nullable();
            $table->timestamps();

            $table->unique(['student_id']); // 1-to-1 relationship
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_health_profiles');
    }
};

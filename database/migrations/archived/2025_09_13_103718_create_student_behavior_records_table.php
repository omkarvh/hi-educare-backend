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
    Schema::create('student_behavior_records', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->foreignId('student_id')->constrained()->onDelete('cascade');
        $table->foreignId('staff_id')->constrained()->onDelete('cascade'); // Staff who reported
        $table->foreignId('academic_session_id')->constrained()->onDelete('cascade');
        $table->enum('type', ['positive', 'negative'])->default('positive');
        $table->string('title');
        $table->text('description');
        $table->text('action_taken')->nullable();
        $table->date('record_date');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_behavior_records');
    }
};

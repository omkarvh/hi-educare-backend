<?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
        public function up(): void
        {
            Schema::create('student_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->onDelete('cascade');
                $table->foreignId('school_class_id')->constrained()->onDelete('cascade');
                $table->foreignId('section_id')->constrained()->onDelete('cascade');
                $table->date('attendance_date');
                $table->enum('status', ['Present', 'Absent', 'Late', 'Half Day'])->default('Present');
                $table->string('method')->default('manual'); // To store 'manual', 'qr', 'biometric' etc.
                $table->text('remarks')->nullable();
                $table->timestamps();

                // Ensure a student can only have one attendance record per day
                $table->unique(['student_id', 'attendance_date']);
            });
        }

        public function down(): void
        {
            Schema::dropIfExists('student_attendances');
        }
    };

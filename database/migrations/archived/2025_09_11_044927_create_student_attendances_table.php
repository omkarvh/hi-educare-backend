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
                $table->foreignId('school_id')->constrained()->onDelete('cascade');
                $table->foreignId('student_id')->constrained()->onDelete('cascade');
                $table->foreignId('school_class_id')->constrained()->onDelete('cascade');
                $table->foreignId('section_id')->constrained()->onDelete('cascade');
                $table->date('attendance_date');
                $table->enum('status', ['Present', 'Absent', 'Late', 'Half Day'])->default('Present');
                $table->string('method')->default('manual');
                $table->text('remarks')->nullable();
                $table->timestamps();

                // Multi-tenant: one attendance record per student per day per school
                $table->unique(['school_id', 'student_id', 'attendance_date']);
            });
        }

        public function down(): void
        {
            Schema::dropIfExists('student_attendances');
        }
    };

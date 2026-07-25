<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 2) — entrance test result per lead (one row per lead).
 *
 * A dedicated table (not just an activity) because scores must be sortable for
 * a per-class merit list. `online_exam_id`/`online_exam_attempt_id` optionally
 * link the OnlineExam engine so an online test's marks flow in automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_entrance_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('admission_enquiry_id')->constrained('admission_enquiries')->onDelete('cascade');
            $table->timestamp('scheduled_at')->nullable();
            $table->string('venue')->nullable();
            $table->decimal('max_marks', 6, 2)->nullable();
            $table->decimal('obtained_marks', 6, 2)->nullable();
            $table->enum('result', ['pending', 'pass', 'fail', 'waitlist'])->default('pending');
            $table->unsignedBigInteger('online_exam_id')->nullable();          // optional OnlineExam link
            $table->unsignedBigInteger('online_exam_attempt_id')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique('admission_enquiry_id');   // one entrance record per lead
            $table->index(['school_id', 'result']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_entrance_tests');
    }
};

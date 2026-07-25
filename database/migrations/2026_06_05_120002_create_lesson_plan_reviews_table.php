<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only approval audit trail — one row per workflow transition
 * (submit / approve / reject / return / resubmit), with revision snapshots.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_plan_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_plan_id')->constrained('lesson_plans')->cascadeOnDelete();

            // null actor = a school admin acting as principal (no staff record).
            $table->foreignId('actor_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->enum('actor_role', ['teacher', 'hod', 'principal']);
            $table->enum('action', ['submit', 'approve', 'reject', 'return', 'resubmit']);

            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->integer('revision_number')->default(0);
            $table->text('comment')->nullable();

            $table->timestamps();

            $table->index(['lesson_plan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_reviews');
    }
};

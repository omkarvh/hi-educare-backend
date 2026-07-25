<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Evaluator ↔ session bundle metadata (workload tracking).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_evaluator_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_session_id')->constrained('osm_sessions')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();

            $table->unsignedInteger('assigned_count')->default(0);
            $table->unsignedInteger('completed_count')->default(0);
            $table->enum('status', ['assigned', 'in_progress', 'completed'])->default('assigned');
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->timestamps();

            $table->unique(['osm_session_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_evaluator_assignments');
    }
};

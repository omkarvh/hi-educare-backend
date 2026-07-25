<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * apps_student360_notes — the ONLY write surface of the Student 360 tool.
 *
 * Staff observations pinned to a student (person-level, not session-scoped).
 * App-owned per the BaseTool contract; the tool never writes to core tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apps_student360_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apps_student360_notes');
    }
};

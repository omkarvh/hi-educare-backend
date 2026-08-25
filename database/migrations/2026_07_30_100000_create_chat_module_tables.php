<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Per-school chat toggles. Master switch OFF by default: a school
        //    must explicitly opt in before any chat UI appears in the apps.
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('chat_enabled')->default(false)->after('fcm_enabled');
            $table->boolean('chat_teacher_student_enabled')->default(true)->after('chat_enabled');
            $table->boolean('chat_teacher_parent_enabled')->default(true)->after('chat_teacher_student_enabled');
        });

        // 2. One row per teacher↔(student|parent) conversation. `student_id` is
        //    always the context anchor, even for teacher↔parent threads.
        //    `section_id` is a display-only snapshot of the student's section at
        //    creation time — chat is people-scoped, never session-scoped.
        Schema::create('chat_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // teacher_student | teacher_parent
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('counterpart_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->boolean('is_frozen')->default(false);
            $table->timestamps();

            $table->unique(
                ['school_id', 'type', 'teacher_id', 'counterpart_id', 'student_id'],
                'chat_threads_unique_pair'
            );
            $table->index(['school_id', 'last_message_at']);
        });

        // 3. Two rows per thread — per-side read state and unread counters.
        Schema::create('chat_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->boolean('is_muted')->default(false);
            $table->timestamps();

            $table->unique(['thread_id', 'user_id']);
            $table->index(['user_id', 'unread_count']);
        });

        // 4. Messages. Soft delete = participant "unsend" (admin audit keeps the
        //    row). (thread_id, id) index serves both the incremental after_id
        //    poll and history pagination.
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_type', 30)->nullable(); // image | pdf
            $table->string('attachment_name')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['thread_id', 'id']);
        });

        // 5. Participant-raised flags for the school-admin moderation queue.
        Schema::create('chat_message_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 500)->nullable();
            $table->string('status', 20)->default('open'); // open | resolved | dismissed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_message_reports');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_participants');
        Schema::dropIfExists('chat_threads');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'chat_enabled',
                'chat_teacher_student_enabled',
                'chat_teacher_parent_enabled',
            ]);
        });
    }
};

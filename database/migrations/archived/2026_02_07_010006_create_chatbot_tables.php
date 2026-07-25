<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 2 tables - created now for future-proof schema.
     * These tables will be used when AI chatbot is implemented.
     */
    public function up(): void
    {
        Schema::create('kb_chatbot_conversations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable()->comment('Auto-generated from first message');
            $table->enum('status', ['active', 'closed'])->default('active');
            $table->string('context_type')->nullable()->comment('e.g., fees, attendance, general');
            $table->string('model_id')->nullable()->comment('AI Model used for this conversation');
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->index(['school_id', 'user_id', 'status']);
        });

        Schema::create('kb_chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('kb_chatbot_conversations')->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant', 'system'])->default('user');
            $table->longText('content');
            $table->json('sources')->nullable()->comment('References to KB articles or data APIs used');
            $table->unsignedInteger('tokens_used')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('kb_chatbot_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('kb_chatbot_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('rating')->comment('1-5 star rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_chatbot_feedback');
        Schema::dropIfExists('kb_chatbot_messages');
        Schema::dropIfExists('kb_chatbot_conversations');
    }
};

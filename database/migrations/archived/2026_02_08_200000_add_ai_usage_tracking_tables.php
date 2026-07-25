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
        // =================================================================
        // 1. AI Models Table
        // =================================================================
        if (!Schema::hasTable('ai_models')) {
            Schema::create('ai_models', function (Blueprint $table) {
                $table->id();
                $table->string('model_id', 100)->unique();           // e.g., 'gemini-1.5-flash'
                $table->string('provider', 50);                      // 'gemini', 'openai'
                $table->string('display_name', 100);                 // User-friendly name
                $table->text('description')->nullable();
                $table->decimal('input_price_per_1m', 10, 4)->default(0);    // Price per million input tokens
                $table->decimal('output_price_per_1m', 10, 4)->default(0);   // Price per million output tokens
                $table->integer('max_tokens')->default(8192);
                $table->integer('context_window')->default(128000);
                $table->boolean('is_enabled')->default(false);
                $table->integer('sort_order')->default(0);
                $table->json('capabilities')->nullable();            // e.g., ['vision', 'function_calling']
                $table->timestamps();
            });
        }

        // =================================================================
        // 2. AI Usage Limits Table
        // =================================================================
        if (!Schema::hasTable('ai_usage_limits')) {
            Schema::create('ai_usage_limits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('user_type', 50)->nullable();         // 'student', 'teacher', 'parent', 'admin', null=all
                $table->string('model_id', 100)->nullable();         // null = all models
                $table->integer('daily_token_limit')->nullable();
                $table->integer('monthly_token_limit')->nullable();
                $table->integer('daily_request_limit')->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'user_type', 'model_id'], 'ai_usage_limits_unique');
            });
        }

        // =================================================================
        // 3. AI Usage Daily Aggregation Table
        // =================================================================
        if (!Schema::hasTable('ai_usage_daily')) {
            Schema::create('ai_usage_daily', function (Blueprint $table) {
                $table->id();
                $table->date('date');
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('user_type', 50);                     // 'student', 'teacher', etc.
                $table->string('portal', 50)->default('school');     // 'school', 'parent', 'api'
                $table->string('model_id', 100);
                $table->integer('request_count')->default(0);
                $table->integer('prompt_tokens')->default(0);
                $table->integer('completion_tokens')->default(0);
                $table->integer('total_tokens')->default(0);
                $table->decimal('cost_usd', 10, 6)->default(0);
                $table->integer('avg_response_time_ms')->default(0);
                $table->timestamps();

                $table->unique(['date', 'user_id', 'model_id', 'portal'], 'ai_usage_daily_unique');
                $table->index(['date', 'school_id']);
                $table->index(['user_id', 'date']);
            });
        }

        // =================================================================
        // 4. Add columns to chatbot_messages
        // =================================================================
        if (Schema::hasTable('chatbot_messages')) {
            Schema::table('chatbot_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('chatbot_messages', 'prompt_tokens')) {
                    $table->integer('prompt_tokens')->nullable()->after('tokens_used');
                }
                if (!Schema::hasColumn('chatbot_messages', 'completion_tokens')) {
                    $table->integer('completion_tokens')->nullable()->after('prompt_tokens');
                }
                if (!Schema::hasColumn('chatbot_messages', 'model_id')) {
                    $table->string('model_id', 100)->nullable()->after('completion_tokens');
                }
                if (!Schema::hasColumn('chatbot_messages', 'cost_usd')) {
                    $table->decimal('cost_usd', 10, 6)->nullable()->after('model_id');
                }
            });
        }

        // =================================================================
        // 5. Add columns to chatbot_conversations
        // =================================================================
        if (Schema::hasTable('chatbot_conversations')) {
            Schema::table('chatbot_conversations', function (Blueprint $table) {
                if (!Schema::hasColumn('chatbot_conversations', 'user_type')) {
                    $table->string('user_type', 50)->nullable()->after('user_id');
                }
                if (!Schema::hasColumn('chatbot_conversations', 'portal')) {
                    $table->string('portal', 50)->default('school')->after('user_type');
                }
                if (!Schema::hasColumn('chatbot_conversations', 'model_id')) {
                    $table->string('model_id', 100)->nullable()->after('portal');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove added columns from chatbot_conversations
        if (Schema::hasTable('chatbot_conversations')) {
            Schema::table('chatbot_conversations', function (Blueprint $table) {
                $table->dropColumn(['user_type', 'portal', 'model_id']);
            });
        }

        // Remove added columns from chatbot_messages
        if (Schema::hasTable('chatbot_messages')) {
            Schema::table('chatbot_messages', function (Blueprint $table) {
                $table->dropColumn(['prompt_tokens', 'completion_tokens', 'model_id', 'cost_usd']);
            });
        }

        Schema::dropIfExists('ai_usage_daily');
        Schema::dropIfExists('ai_usage_limits');
        Schema::dropIfExists('ai_models');
    }
};

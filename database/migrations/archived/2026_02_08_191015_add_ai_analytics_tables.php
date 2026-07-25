<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AI Analytics & Usage Control System
     * 
     * Tables:
     *   - ai_models: Available AI models with pricing
     *   - ai_usage_limits: Per-school/user-type/model limits
     *   - ai_usage_daily: Daily aggregated usage for analytics
     * 
     * Modifications:
     *   - chatbot_messages: Add token tracking columns
     *   - chatbot_conversations: Add user_type, portal, model_id
     */
    public function up(): void
    {
        // =====================================================================
        // AI MODELS - Model configuration with pricing
        // =====================================================================
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->comment('gemini, openai, anthropic');
            $table->string('model_id', 50)->comment('gemini-1.5-flash, gpt-4o-mini');
            $table->string('display_name', 100);
            $table->text('description')->nullable();
            $table->decimal('input_price_per_1m', 10, 4)->default(0)->comment('USD per 1M input tokens');
            $table->decimal('output_price_per_1m', 10, 4)->default(0)->comment('USD per 1M output tokens');
            $table->unsignedInteger('context_window')->nullable()->comment('Max context tokens');
            $table->unsignedInteger('max_output_tokens')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['provider', 'model_id'], 'ai_models_unique');
            $table->index('is_enabled');
        });

        // =====================================================================
        // AI USAGE LIMITS - Per-school, per-user-type, per-model limits
        // =====================================================================
        Schema::create('ai_usage_limits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->comment('NULL = global default');
            $table->string('user_type', 20)->nullable()->comment('student, parent, teacher, admin; NULL = all');
            $table->string('model_id', 50)->nullable()->comment('NULL = all models');
            $table->unsignedInteger('daily_token_limit')->nullable()->comment('Max tokens per day');
            $table->unsignedInteger('monthly_token_limit')->nullable()->comment('Max tokens per month');
            $table->unsignedInteger('daily_request_limit')->nullable()->comment('Max requests per day');
            $table->boolean('is_enabled')->default(true)->comment('Enable/disable AI for this scope');
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->unique(['school_id', 'user_type', 'model_id'], 'ai_limits_unique');
        });

        // =====================================================================
        // AI USAGE DAILY - Aggregated usage for fast analytics
        // =====================================================================
        Schema::create('ai_usage_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_type', 20)->nullable();
            $table->string('portal', 20)->nullable()->comment('school, parent');
            $table->string('model_id', 50);
            $table->unsignedInteger('request_count')->default(0);
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('cost_usd', 12, 6)->default(0);
            $table->unsignedInteger('total_response_time_ms')->default(0)->comment('Sum for avg calculation');
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['date', 'school_id', 'user_id', 'model_id'], 'ai_usage_daily_unique');
            $table->index(['date', 'school_id']);
            $table->index(['date', 'model_id']);
        });

        // =====================================================================
        // MODIFY chatbot_messages - Add token tracking
        // =====================================================================
        Schema::table('chatbot_messages', function (Blueprint $table) {
            $table->unsignedInteger('prompt_tokens')->nullable()->after('response_time_ms');
            $table->unsignedInteger('completion_tokens')->nullable()->after('prompt_tokens');
            $table->string('model_id', 50)->nullable()->after('completion_tokens');
            $table->decimal('cost_usd', 10, 6)->nullable()->after('model_id');
        });

        // =====================================================================
        // MODIFY chatbot_conversations - Add user context
        // =====================================================================
        Schema::table('chatbot_conversations', function (Blueprint $table) {
            $table->string('user_type', 20)->nullable()->after('context_type');
            $table->string('portal', 20)->default('school')->after('user_type');
            $table->string('model_id', 50)->nullable()->after('portal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert chatbot_conversations modifications
        Schema::table('chatbot_conversations', function (Blueprint $table) {
            $table->dropColumn(['user_type', 'portal', 'model_id']);
        });

        // Revert chatbot_messages modifications
        Schema::table('chatbot_messages', function (Blueprint $table) {
            $table->dropColumn(['prompt_tokens', 'completion_tokens', 'model_id', 'cost_usd']);
        });

        // Drop new tables
        Schema::dropIfExists('ai_usage_daily');
        Schema::dropIfExists('ai_usage_limits');
        Schema::dropIfExists('ai_models');
    }
};

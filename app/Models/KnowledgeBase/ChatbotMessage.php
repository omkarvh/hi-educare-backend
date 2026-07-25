<?php

namespace App\Models\KnowledgeBase;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatbotMessage extends Model
{
    protected $table = 'kb_chatbot_messages';

    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'sources',
        'tokens_used',
        'response_time_ms',
        'prompt_tokens',
        'completion_tokens',
        'model_id',
        'cost_usd',
    ];

    protected $casts = [
        'sources'           => 'array',
        'tokens_used'       => 'integer',
        'response_time_ms'  => 'integer',
        'prompt_tokens'     => 'integer',
        'completion_tokens' => 'integer',
        'cost_usd'          => 'decimal:6',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatbotConversation::class, 'conversation_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(ChatbotFeedback::class, 'message_id');
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    public function isFromUser(): bool
    {
        return $this->role === 'user';
    }

    public function isFromAssistant(): bool
    {
        return $this->role === 'assistant';
    }
}

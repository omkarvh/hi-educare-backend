<?php

namespace App\Models\KnowledgeBase;

use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    protected $table = 'ai_models';

    protected $fillable = [
        'provider',
        'model_id',
        'display_name',
        'description',
        'input_price_per_1m',
        'output_price_per_1m',
        'context_window',
        'max_output_tokens',
        'is_enabled',
        'sort_order',
    ];

    protected $casts = [
        'input_price_per_1m'  => 'decimal:4',
        'output_price_per_1m' => 'decimal:4',
        'context_window'      => 'integer',
        'max_output_tokens'   => 'integer',
        'is_enabled'          => 'boolean',
        'sort_order'          => 'integer',
    ];

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    public function scopeByProvider($query, string $provider)
    {
        return $query->where('provider', $provider);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('display_name');
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Calculate cost for given token counts.
     */
    public function calculateCost(int $inputTokens, int $outputTokens): float
    {
        $inputCost  = ($inputTokens / 1_000_000) * $this->input_price_per_1m;
        $outputCost = ($outputTokens / 1_000_000) * $this->output_price_per_1m;
        
        return round($inputCost + $outputCost, 6);
    }

    /**
     * Get full model identifier for API calls.
     */
    public function getFullModelId(): string
    {
        return $this->model_id;
    }

    /**
     * Get the API endpoint base URL for this provider.
     */
    public function getApiBaseUrl(): string
    {
        return match ($this->provider) {
            'gemini'    => 'https://generativelanguage.googleapis.com/v1beta/models/',
            'openai'    => 'https://api.openai.com/v1/',
            'anthropic' => 'https://api.anthropic.com/v1/',
            default     => '',
        };
    }
}

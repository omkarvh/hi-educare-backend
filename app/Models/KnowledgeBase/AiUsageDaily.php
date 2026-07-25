<?php

namespace App\Models\KnowledgeBase;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AiUsageDaily extends Model
{
    protected $table = 'ai_usage_daily';

    protected $fillable = [
        'date',
        'school_id',
        'user_id',
        'user_type',
        'portal',
        'model_id',
        'request_count',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'cost_usd',
        'total_response_time_ms',
    ];

    protected $casts = [
        'date'                   => 'date',
        'request_count'          => 'integer',
        'prompt_tokens'          => 'integer',
        'completion_tokens'      => 'integer',
        'total_tokens'           => 'integer',
        'cost_usd'               => 'decimal:6',
        'total_response_time_ms' => 'integer',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    public function school(): BelongsTo
    {
        return $this->belongsTo(\App\Models\School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('date', Carbon::today());
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('date', Carbon::now()->month)
                     ->whereYear('date', Carbon::now()->year);
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForModel($query, string $modelId)
    {
        return $query->where('model_id', $modelId);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    // =========================================================================
    // STATIC HELPERS
    // =========================================================================

    /**
     * Record usage for a user/model.
     * Creates or updates the daily record.
     */
    public static function recordUsage(
        int $userId,
        ?int $schoolId,
        string $userType,
        string $portal,
        string $modelId,
        int $promptTokens,
        int $completionTokens,
        float $costUsd,
        int $responseTimeMs
    ): self {
        $today = Carbon::today()->toDateString();

        $record = self::firstOrCreate(
            [
                'date'      => $today,
                'school_id' => $schoolId,
                'user_id'   => $userId,
                'model_id'  => $modelId,
            ],
            [
                'user_type'              => $userType,
                'portal'                 => $portal,
                'request_count'          => 0,
                'prompt_tokens'          => 0,
                'completion_tokens'      => 0,
                'total_tokens'           => 0,
                'cost_usd'               => 0,
                'total_response_time_ms' => 0,
            ]
        );

        $record->increment('request_count');
        $record->increment('prompt_tokens', $promptTokens);
        $record->increment('completion_tokens', $completionTokens);
        $record->increment('total_tokens', $promptTokens + $completionTokens);
        $record->increment('cost_usd', $costUsd);
        $record->increment('total_response_time_ms', $responseTimeMs);

        return $record;
    }

    /**
     * Get user's total tokens used today for a model.
     */
    public static function getUserDailyTokens(int $userId, string $modelId): int
    {
        return self::today()
            ->where('user_id', $userId)
            ->where('model_id', $modelId)
            ->sum('total_tokens');
    }

    /**
     * Get user's total tokens used this month for a model.
     */
    public static function getUserMonthlyTokens(int $userId, string $modelId): int
    {
        return self::thisMonth()
            ->where('user_id', $userId)
            ->where('model_id', $modelId)
            ->sum('total_tokens');
    }

    /**
     * Get average response time.
     */
    public function getAverageResponseTimeAttribute(): ?int
    {
        if ($this->request_count === 0) return null;
        return (int) ($this->total_response_time_ms / $this->request_count);
    }
}

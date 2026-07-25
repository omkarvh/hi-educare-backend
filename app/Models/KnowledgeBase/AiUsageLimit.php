<?php

namespace App\Models\KnowledgeBase;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageLimit extends Model
{
    protected $table = 'ai_usage_limits';

    protected $fillable = [
        'school_id',
        'user_type',
        'model_id',
        'daily_token_limit',
        'monthly_token_limit',
        'daily_request_limit',
        'is_enabled',
    ];

    protected $casts = [
        'daily_token_limit'   => 'integer',
        'monthly_token_limit' => 'integer',
        'daily_request_limit' => 'integer',
        'is_enabled'          => 'boolean',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    public function school(): BelongsTo
    {
        return $this->belongsTo(\App\Models\School::class);
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeGlobal($query)
    {
        return $query->whereNull('school_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    public function scopeForUserType($query, ?string $userType)
    {
        return $query->where('user_type', $userType);
    }

    public function scopeForModel($query, ?string $modelId)
    {
        return $query->where('model_id', $modelId);
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    // =========================================================================
    // STATIC HELPERS
    // =========================================================================

    /**
     * Get the effective limit for a user.
     * Checks in order: user-specific > school-specific > global
     */
    public static function getEffectiveLimit(
        ?int $schoolId,
        ?string $userType,
        ?string $modelId
    ): ?self {
        // Most specific: school + user_type + model
        $limit = self::where('school_id', $schoolId)
            ->where('user_type', $userType)
            ->where('model_id', $modelId)
            ->first();

        if ($limit) return $limit;

        // School + user_type (any model)
        $limit = self::where('school_id', $schoolId)
            ->where('user_type', $userType)
            ->whereNull('model_id')
            ->first();

        if ($limit) return $limit;

        // School + model (any user_type)
        $limit = self::where('school_id', $schoolId)
            ->whereNull('user_type')
            ->where('model_id', $modelId)
            ->first();

        if ($limit) return $limit;

        // School only (any user_type, any model)
        $limit = self::where('school_id', $schoolId)
            ->whereNull('user_type')
            ->whereNull('model_id')
            ->first();

        if ($limit) return $limit;

        // Global + user_type + model
        $limit = self::whereNull('school_id')
            ->where('user_type', $userType)
            ->where('model_id', $modelId)
            ->first();

        if ($limit) return $limit;

        // Global + user_type
        $limit = self::whereNull('school_id')
            ->where('user_type', $userType)
            ->whereNull('model_id')
            ->first();

        if ($limit) return $limit;

        // Global + model
        $limit = self::whereNull('school_id')
            ->whereNull('user_type')
            ->where('model_id', $modelId)
            ->first();

        if ($limit) return $limit;

        // Global default
        return self::whereNull('school_id')
            ->whereNull('user_type')
            ->whereNull('model_id')
            ->first();
    }
}

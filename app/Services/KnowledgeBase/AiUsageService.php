<?php

namespace App\Services\KnowledgeBase;

use App\Models\KnowledgeBase\AiModel;
use App\Models\KnowledgeBase\AiUsageDaily;
use App\Models\KnowledgeBase\AiUsageLimit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AiUsageService
{
    // =========================================================================
    // MODEL QUERIES
    // =========================================================================

    /**
     * Get all enabled models for user selection.
     */
    public function getEnabledModels(): Collection
    {
        return AiModel::enabled()->ordered()->get();
    }

    /**
     * Get a specific model by ID.
     */
    public function getModel(string $modelId): ?AiModel
    {
        return AiModel::where('model_id', $modelId)->first();
    }

    /**
     * Get the default model (first enabled).
     */
    public function getDefaultModel(): ?AiModel
    {
        return AiModel::enabled()->ordered()->first();
    }

    // =========================================================================
    // USAGE QUERIES
    // =========================================================================

    /**
     * Get user's usage for today, grouped by model.
     * Returns array with model_id as key.
     */
    public function getUserDailyUsage(int $userId): array
    {
        $usage = AiUsageDaily::today()
            ->where('user_id', $userId)
            ->get()
            ->keyBy('model_id');

        return $usage->toArray();
    }

    /**
     * Get user's usage for a specific model today.
     */
    public function getUserModelUsageToday(int $userId, string $modelId): array
    {
        $usage = AiUsageDaily::today()
            ->where('user_id', $userId)
            ->where('model_id', $modelId)
            ->first();

        if (!$usage) {
            return [
                'request_count'     => 0,
                'total_tokens'      => 0,
                'prompt_tokens'     => 0,
                'completion_tokens' => 0,
            ];
        }

        return [
            'request_count'     => $usage->request_count,
            'total_tokens'      => $usage->total_tokens,
            'prompt_tokens'     => $usage->prompt_tokens,
            'completion_tokens' => $usage->completion_tokens,
        ];
    }

    /**
     * Get remaining tokens for user on a model.
     */
    public function getRemainingTokens(
        int $userId,
        ?int $schoolId,
        ?string $userType,
        string $modelId
    ): ?int {
        $limit = AiUsageLimit::getEffectiveLimit($schoolId, $userType, $modelId);
        
        if (!$limit) {
            $limit = $this->getDefaultLimitForUser($userType);
        }

        if (!$limit || !$limit->daily_token_limit) {
            return null; // Unlimited (only if default is also 0/null)
        }

        $usedToday = AiUsageDaily::getUserDailyTokens($userId, $modelId);
        $remaining = $limit->daily_token_limit - $usedToday;

        return max(0, $remaining);
    }

    /**
     * Get user's usage summary for display in UI.
     * Returns data for all enabled models with limits.
     */
    public function getUserUsageSummary(
        int $userId,
        ?int $schoolId,
        ?string $userType
    ): array {
        $models = $this->getEnabledModels();
        $summary = [];

        foreach ($models as $model) {
            $usage = $this->getUserModelUsageToday($userId, $model->model_id);
            $limit = AiUsageLimit::getEffectiveLimit($schoolId, $userType, $model->model_id);
            
            if (!$limit) {
                $limit = $this->getDefaultLimitForUser($userType);
            }

            $dailyLimit = $limit?->daily_token_limit;
            $remaining = $dailyLimit 
                ? max(0, $dailyLimit - $usage['total_tokens']) 
                : null;

            $summary[] = [
                'model_id'     => $model->model_id,
                'display_name' => $model->display_name,
                'used_tokens'  => $usage['total_tokens'],
                'daily_limit'  => $dailyLimit,
                'remaining'    => $remaining,
                'is_unlimited' => $dailyLimit === null,
                'percentage'   => $dailyLimit 
                    ? min(100, round(($usage['total_tokens'] / $dailyLimit) * 100)) 
                    : 0,
            ];
        }

        return $summary;
    }

    // =========================================================================
    // LIMIT CHECKING
    // =========================================================================

    /**
     * Check if user is within limits for a model.
     * Returns true if allowed, false if over limit.
     */
    public function isWithinLimits(
        int $userId,
        ?int $schoolId,
        ?string $userType,
        string $modelId
    ): bool {
        $limit = AiUsageLimit::getEffectiveLimit($schoolId, $userType, $modelId);

        // Fallback to default if no specific limit found
        if (!$limit) {
            $limit = $this->getDefaultLimitForUser($userType);
        }
        
        // No limit configured (and default returned null? unlikely) = allowed
        if (!$limit) {
            return true;
        }

        // AI disabled for this scope
        if (!$limit->is_enabled) {
            return false;
        }

        // Check daily token limit
        if ($limit->daily_token_limit) {
            $usedToday = AiUsageDaily::getUserDailyTokens($userId, $modelId);
            if ($usedToday >= $limit->daily_token_limit) {
                return false;
            }
        }

        // Check daily request limit
        if ($limit->daily_request_limit) {
            $requestsToday = AiUsageDaily::today()
                ->where('user_id', $userId)
                ->where('model_id', $modelId)
                ->sum('request_count');
            if ($requestsToday >= $limit->daily_request_limit) {
                return false;
            }
        }

        // Check monthly token limit
        if ($limit->monthly_token_limit) {
            $usedThisMonth = AiUsageDaily::getUserMonthlyTokens($userId, $modelId);
            if ($usedThisMonth >= $limit->monthly_token_limit) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the reason why user is over limit.
     */
    public function getLimitExceededReason(
        int $userId,
        ?int $schoolId,
        ?string $userType,
        string $modelId
    ): ?string {
        $limit = AiUsageLimit::getEffectiveLimit($schoolId, $userType, $modelId);

        if (!$limit) {
            $limit = $this->getDefaultLimitForUser($userType);
        }

        if (!$limit) {
            return null;
        }

        if (!$limit->is_enabled) {
            return 'AI is currently disabled for your account.';
        }

        if ($limit->daily_token_limit) {
            $usedToday = AiUsageDaily::getUserDailyTokens($userId, $modelId);
            if ($usedToday >= $limit->daily_token_limit) {
                return "You've reached your daily token limit ({$limit->daily_token_limit} tokens). Try again tomorrow!";
            }
        }

        if ($limit->daily_request_limit) {
            $requestsToday = AiUsageDaily::today()
                ->where('user_id', $userId)
                ->where('model_id', $modelId)
                ->sum('request_count');
            if ($requestsToday >= $limit->daily_request_limit) {
                return "You've reached your daily message limit ({$limit->daily_request_limit} messages). Try again tomorrow!";
            }
        }

        if ($limit->monthly_token_limit) {
            $usedThisMonth = AiUsageDaily::getUserMonthlyTokens($userId, $modelId);
            if ($usedThisMonth >= $limit->monthly_token_limit) {
                return "You've reached your monthly token limit. Limit resets next month.";
            }
        }

        return null;
    }

    // =========================================================================
    // RECORDING USAGE
    // =========================================================================

    /**
     * Record usage after an API call.
     */
    public function recordUsage(
        int $userId,
        ?int $schoolId,
        string $userType,
        string $portal,
        string $modelId,
        int $promptTokens,
        int $completionTokens,
        float $costUsd,
        int $responseTimeMs
    ): void {
        AiUsageDaily::recordUsage(
            $userId,
            $schoolId,
            $userType,
            $portal,
            $modelId,
            $promptTokens,
            $completionTokens,
            $costUsd,
            $responseTimeMs
        );
    }

    // =========================================================================
    // ANALYTICS (Superadmin)
    // =========================================================================

    /**
     * Get aggregated stats for dashboard.
     */
    public function getDashboardStats(
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $schoolId = null
    ): array {
        $query = AiUsageDaily::query();

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        } else {
            $query->today();
        }

        if ($schoolId) {
            $query->forSchool($schoolId);
        }

        $data = $query->selectRaw('
            SUM(request_count) as total_requests,
            SUM(prompt_tokens) as total_prompt_tokens,
            SUM(completion_tokens) as total_completion_tokens,
            SUM(total_tokens) as total_tokens,
            SUM(cost_usd) as total_cost,
            SUM(total_response_time_ms) as total_response_time,
            COUNT(DISTINCT user_id) as unique_users,
            COUNT(DISTINCT school_id) as unique_schools
        ')->first();

        $avgResponseTime = $data->total_requests > 0
            ? round($data->total_response_time / $data->total_requests)
            : 0;

        return [
            'total_requests'       => (int) $data->total_requests,
            'total_tokens'         => (int) $data->total_tokens,
            'total_prompt_tokens'  => (int) $data->total_prompt_tokens,
            'total_completion_tokens' => (int) $data->total_completion_tokens,
            'total_cost'           => round((float) $data->total_cost, 4),
            'avg_response_time_ms' => $avgResponseTime,
            'unique_users'         => (int) $data->unique_users,
            'unique_schools'       => (int) $data->unique_schools,
        ];
    }

    /**
     * Get usage by model for charts.
     */
    public function getUsageByModel(
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $query = AiUsageDaily::query()
            ->selectRaw('model_id, SUM(total_tokens) as tokens, SUM(cost_usd) as cost, SUM(request_count) as requests')
            ->groupBy('model_id');

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return $query->get()->toArray();
    }

    /**
     * Get usage by school for charts.
     */
    public function getUsageBySchool(
        ?string $startDate = null,
        ?string $endDate = null,
        int $limit = 10
    ): array {
        $query = AiUsageDaily::query()
            ->join('schools', 'ai_usage_daily.school_id', '=', 'schools.id')
            ->selectRaw('schools.name as school_name, schools.id as school_id, SUM(total_tokens) as tokens, SUM(cost_usd) as cost, SUM(request_count) as requests')
            ->groupBy('schools.id', 'schools.name')
            ->orderByDesc('tokens')
            ->limit($limit);

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return $query->get()->toArray();
    }

    /**
     * Get daily trend for charts.
     */
    public function getDailyTrend(int $days = 30, ?int $schoolId = null): array
    {
        $startDate = Carbon::today()->subDays($days - 1)->toDateString();
        $endDate = Carbon::today()->toDateString();

        $query = AiUsageDaily::query()
            ->selectRaw('date, SUM(total_tokens) as tokens, SUM(request_count) as requests, SUM(cost_usd) as cost')
            ->dateRange($startDate, $endDate)
            ->groupBy('date')
            ->orderBy('date');

        if ($schoolId) {
            $query->forSchool($schoolId);
        }

        return $query->get()->toArray();
    }
    /**
     * Get the default limit from system settings for a user type.
     */
    private function getDefaultLimitForUser(?string $userType): AiUsageLimit
    {
        // Default safe limit
        $defaultTokens = 10000; 

        if ($userType) {
            // Map 'school_admin' or 'admin' to 'admin' setting key
            $typeKey = match($userType) {
                'school_admin', 'super_admin' => 'admin',
                default => $userType
            };
            
            $key = 'ai_default_limit_' . strtolower($typeKey);
            $settingValue = \App\Models\Setting::where('key', $key)->value('value');
            
            if ($settingValue !== null && is_numeric($settingValue)) {
                $defaultTokens = (int) $settingValue;
            }
        }

        // Return a partial model instance (not saved to DB)
        // If 0, we treat it as unlimited in some contexts, or high limit?
        // Usually 0 means unlimited in many systems, but here getRemaining checks if daily_token_limit is truthy.
        // So if setting is 0, it behaves as unlimited.
        
        return new AiUsageLimit([
            'daily_token_limit' => $defaultTokens,
            'is_enabled' => true, 
        ]);
    }
}

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\AiModel;
use App\Models\KnowledgeBase\AiUsageDaily;
use App\Models\KnowledgeBase\AiUsageLimit;
use App\Models\School;
use App\Services\KnowledgeBase\AiUsageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AiAnalyticsController extends Controller
{
    public function __construct(private AiUsageService $usageService) {}

    // =========================================================================
    // DASHBOARD
    // =========================================================================

    /**
     * Show the AI Analytics dashboard.
     */
    public function index()
    {
        $models = AiModel::ordered()->get();
        $schools = School::orderBy('name')->get(['id', 'name']);

        return view('superadmin.ai-analytics.index', compact('models', 'schools'));
    }

    /**
     * AJAX: Get dashboard statistics.
     */
    public function getDashboardStats(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $schoolId = $request->get('school_id');

        $stats = $this->usageService->getDashboardStats($startDate, $endDate, $schoolId);

        return response()->json([
            'success' => true,
            'data'    => $stats,
        ]);
    }

    /**
     * AJAX: Get daily trend data for charts.
     */
    public function getDailyTrend(Request $request): JsonResponse
    {
        $days = $request->get('days', 30);
        $schoolId = $request->get('school_id');

        $trend = $this->usageService->getDailyTrend($days, $schoolId);

        return response()->json([
            'success' => true,
            'data'    => $trend,
        ]);
    }

    /**
     * AJAX: Get usage breakdown by model.
     */
    public function getUsageByModel(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $data = $this->usageService->getUsageByModel($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * AJAX: Get usage breakdown by school (top schools).
     */
    public function getUsageBySchool(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $limit = $request->get('limit', 10);

        $data = $this->usageService->getUsageBySchool($startDate, $endDate, $limit);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * AJAX: Get detailed usage table data.
     */
    public function getUsageTable(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $schoolId = $request->get('school_id');
        $modelId = $request->get('model_id');
        $userType = $request->get('user_type');

        $query = AiUsageDaily::query()
            ->join('users', 'ai_usage_daily.user_id', '=', 'users.id')
            ->join('schools', 'ai_usage_daily.school_id', '=', 'schools.id')
            ->select([
                'ai_usage_daily.*',
                'users.name as user_name',
                'schools.name as school_name',
            ])
            ->dateRange($startDate, $endDate)
            ->orderByDesc('date');

        if ($schoolId) {
            $query->where('ai_usage_daily.school_id', $schoolId);
        }
        if ($modelId) {
            $query->where('ai_usage_daily.model_id', $modelId);
        }
        if ($userType) {
            $query->where('ai_usage_daily.user_type', $userType);
        }

        $data = $query->paginate($request->get('per_page', 25));

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // =========================================================================
    // MODEL MANAGEMENT
    // =========================================================================

    /**
     * AJAX: Get all AI models (for management).
     */
    public function getModels(): JsonResponse
    {
        $models = AiModel::ordered()->get();

        return response()->json([
            'success' => true,
            'data'    => $models,
        ]);
    }

    /**
     * AJAX: Update a model's settings.
     */
    public function updateModel(Request $request, int $id): JsonResponse
    {
        $model = AiModel::findOrFail($id);

        $validated = $request->validate([
            'display_name'       => 'sometimes|string|max:100',
            'description'        => 'sometimes|string|max:255',
            'input_price_per_1m' => 'sometimes|numeric|min:0',
            'output_price_per_1m'=> 'sometimes|numeric|min:0',
            'is_enabled'         => 'sometimes|boolean',
            'sort_order'         => 'sometimes|integer',
        ]);

        $model->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Model updated successfully.',
            'data'    => $model,
        ]);
    }

    /**
     * AJAX: Toggle model enabled/disabled.
     */
    public function toggleModel(int $id): JsonResponse
    {
        $model = AiModel::findOrFail($id);
        $model->is_enabled = !$model->is_enabled;
        $model->save();

        return response()->json([
            'success' => true,
            'message' => $model->is_enabled ? 'Model enabled.' : 'Model disabled.',
            'data'    => $model,
        ]);
    }

    // =========================================================================
    // USAGE LIMITS MANAGEMENT
    // =========================================================================

    /**
     * AJAX: Get all usage limits.
     */
    public function getLimits(Request $request): JsonResponse
    {
        $query = AiUsageLimit::query();

        if ($request->has('school_id')) {
            $query->where('school_id', $request->get('school_id'));
        }

        $limits = $query->with('school')->get();

        return response()->json([
            'success' => true,
            'data'    => $limits,
        ]);
    }

    /**
     * AJAX: Create or update a usage limit.
     */
    public function saveLimit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_id'          => 'nullable|exists:schools,id',
            'user_type'          => 'nullable|in:student,teacher,parent,admin',
            'model_id'           => 'nullable|string|exists:ai_models,model_id',
            'daily_token_limit'  => 'nullable|integer|min:0',
            'monthly_token_limit'=> 'nullable|integer|min:0',
            'daily_request_limit'=> 'nullable|integer|min:0',
            'is_enabled'         => 'boolean',
        ]);

        $limit = AiUsageLimit::updateOrCreate(
            [
                'school_id' => $validated['school_id'] ?? null,
                'user_type' => $validated['user_type'] ?? null,
                'model_id'  => $validated['model_id'] ?? null,
            ],
            [
                'daily_token_limit'   => $validated['daily_token_limit'] ?? null,
                'monthly_token_limit' => $validated['monthly_token_limit'] ?? null,
                'daily_request_limit' => $validated['daily_request_limit'] ?? null,
                'is_enabled'          => $validated['is_enabled'] ?? true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Limit saved successfully.',
            'data'    => $limit,
        ]);
    }

    /**
     * AJAX: Delete a usage limit.
     */
    public function deleteLimit(int $id): JsonResponse
    {
        $limit = AiUsageLimit::findOrFail($id);
        $limit->delete();

        return response()->json([
            'success' => true,
            'message' => 'Limit deleted.',
        ]);
    }

    // =========================================================================
    // EXPORTS
    // =========================================================================

    /**
     * Export usage data as CSV.
     */
    public function exportCsv(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());

        $data = AiUsageDaily::query()
            ->join('users', 'ai_usage_daily.user_id', '=', 'users.id')
            ->join('schools', 'ai_usage_daily.school_id', '=', 'schools.id')
            ->select([
                'ai_usage_daily.date',
                'schools.name as school_name',
                'users.name as user_name',
                'ai_usage_daily.user_type',
                'ai_usage_daily.portal',
                'ai_usage_daily.model_id',
                'ai_usage_daily.request_count',
                'ai_usage_daily.prompt_tokens',
                'ai_usage_daily.completion_tokens',
                'ai_usage_daily.total_tokens',
                'ai_usage_daily.cost_usd',
            ])
            ->dateRange($startDate, $endDate)
            ->orderBy('date')
            ->get();

        $filename = "ai_usage_{$startDate}_to_{$endDate}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'School', 'User', 'User Type', 'Portal', 'Model', 'Requests', 'Prompt Tokens', 'Completion Tokens', 'Total Tokens', 'Cost (USD)']);

            foreach ($data as $row) {
                fputcsv($file, [
                    $row->date,
                    $row->school_name,
                    $row->user_name,
                    $row->user_type,
                    $row->portal,
                    $row->model_id,
                    $row->request_count,
                    $row->prompt_tokens,
                    $row->completion_tokens,
                    $row->total_tokens,
                    $row->cost_usd,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}

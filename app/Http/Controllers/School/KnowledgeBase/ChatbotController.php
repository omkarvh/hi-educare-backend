<?php

namespace App\Http\Controllers\School\KnowledgeBase;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\AiModel;
use App\Models\KnowledgeBase\ChatbotConversation;
use App\Models\KnowledgeBase\ChatbotFeedback;
use App\Models\KnowledgeBase\ChatbotMessage;
use App\Models\Setting;
use App\Services\KnowledgeBase\AiUsageService;
use App\Services\KnowledgeBase\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatbotController extends Controller
{
    public function __construct(private ChatbotService $chatbotService) {}

    /**
     * Show the chatbot page with conversation history.
     */
    public function index()
    {
        $user     = Auth::user();
        $schoolId = $user->school_id;

        $conversations = ChatbotConversation::forSchool($schoolId)
            ->forUser($user->id)
            ->latest()
            ->limit(20)
            ->get();

        $aiMode        = Setting::where('key', 'ai_mode')->value('value') ?? 'local';
        $aiEnabled     = Setting::where('key', 'ai_enabled')->value('value');
        $chatbotName   = Setting::where('key', 'ai_chatbot_name')->value('value') ?: 'AI Assistant';
        $chatbotIcon   = Setting::where('key', 'ai_chatbot_icon')->value('value') ?: 'fas fa-robot';
        $chatbotLogo   = Setting::where('key', 'ai_chatbot_logo')->value('value') ?: '';

        $historyMessages = [];
        if (request()->query('conversation_id')) {
            $convId = request()->query('conversation_id');
            // Validate ownership
            $exists = ChatbotConversation::where('id', $convId)
                ->where('user_id', $user->id)
                ->exists();
            
            if ($exists) {
                $historyMessages = $this->chatbotService->getConversationHistory($convId);
            }
        }

        if (request()->query('widget')) {
            return view('school.knowledge-base.chatbot-widget', compact(
                'conversations', 'aiMode', 'aiEnabled', 'chatbotName', 'chatbotIcon', 'chatbotLogo', 'historyMessages'
            ));
        }

        return view('school.knowledge-base.chatbot', compact(
            'conversations', 'aiMode', 'aiEnabled', 'chatbotName', 'chatbotIcon', 'chatbotLogo'
        ));
    }

    /**
     * AJAX: Send a message and get AI response (paid mode).
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $message        = $request->json('message', '') ?: $request->input('message', '');
        $conversationId = $request->json('conversation_id') ?: $request->input('conversation_id');
        $model          = $request->json('model') ?: $request->input('model');

        if (empty($message)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please enter a message.',
            ], 422);
        }

        $user = Auth::user();

        try {
            // Use the correct service method
            // proxyToAi($content, $user, $schoolId, $conversationId, $portal, $modelId, $image)
            $response = $this->chatbotService->proxyToAi(
                $message,
                $user,
                $user->school_id,
                $conversationId,
                'school',
                $model,
                null // Image not supported in this simple endpoint for now, or add handling
            );

            return response()->json([
                'status'          => 'success',
                'reply'           => $response['reply'],
                'conversation_id' => $response['conversation_id'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Proxy request to AI service (Clean new endpoint for Gemini)
     */
    public function proxyToAi(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string',
            'image'   => 'nullable|file|mimes:jpeg,png,webp,jpg|max:5120', // Max 5MB
        ]);

        try {
            $imageFile = $request->file('image');

            $result = $this->chatbotService->proxyToAi(
                $request->input('message'),
                Auth::user(),
                Auth::user()->school_id,
                $request->input('conversation_id'),
                'school',
                $request->input('model_id'),
                $imageFile
            );

            return response()->json(['data' => $result]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * AJAX: Get conversation messages history.
     */
    public function getHistory(Request $request, int $conversationId): JsonResponse
    {
        $conversation = ChatbotConversation::findOrFail($conversationId);

        // Ensure the conversation belongs to the current user
        if ($conversation->user_id !== Auth::id()) {
            return response()->json(['error' => true, 'message' => 'Unauthorized'], 403);
        }

        $messages = $this->chatbotService->getConversationHistory($conversationId);

        return response()->json(['data' => $messages]);
    }

    /**
     * AJAX: Submit feedback for a message.
     */
    public function feedback(Request $request): JsonResponse
    {
        $request->validate([
            'message_id' => 'required|integer|exists:chatbot_messages,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string|max:500',
        ]);

        ChatbotFeedback::updateOrCreate(
            [
                'message_id' => $request->input('message_id'),
                'user_id'    => Auth::id(),
            ],
            [
                'rating'  => $request->input('rating'),
                'comment' => $request->input('comment'),
            ]
        );

        return response()->json(['success' => true]);
    }

    /**
     * AJAX: Start a new conversation.
     */
    public function newConversation(): JsonResponse
    {
        $user     = Auth::user();
        $schoolId = $user->school_id;

        // Close any active conversation first
        ChatbotConversation::forSchool($schoolId)
            ->forUser($user->id)
            ->active()
            ->update(['status' => 'closed']);

        $conversation = $this->chatbotService->getOrCreateConversation($user, $schoolId);

        return response()->json([
            'data' => [
                'conversation_id' => $conversation->id,
                'title'           => $conversation->title,
            ],
        ]);
    }

    // =========================================================================
    // AI USAGE & MODEL ENDPOINTS (for user-facing display)
    // =========================================================================

    /**
     * AJAX: Get user's token usage summary.
     * 
     * GET /school/knowledge-base/chatbot/my-usage
     */
    public function getMyUsage(): JsonResponse
    {
        $user     = Auth::user();
        $schoolId = $user->school_id;
        $userType = $this->getUserType($user);

        $usageService = new AiUsageService();
        $summary = $usageService->getUserUsageSummary($user->id, $schoolId, $userType);

        // Aggregate totals across all models for the simple usage widget
        $totalTokens = 0;
        $totalLimit  = 0;
        $hasValidLimit = false;

        // We want to show a representative limit. 
        // If all models share the same default limit, showing the sum (e.g. 30k for 3 models) might be wrong if the limit is "per account".
        // But AiUsageLimit logic is "per model" or "per user".
        // The service logic: getEffectiveLimit -> finds limit for (school, user, model) OR (school, user) OR (school) ...
        // If the limit is generic (no model_id), it applies to ALL models? 
        // Actually, AiUsageLimit table has `model_id` column. 
        // If `model_id` is null in DB, it means "all models"? 
        // The `getEffectiveLimit` method prioritizes specific model limits.

        foreach ($summary as $model) {
            $totalTokens += $model['used_tokens'];
            if ($model['daily_limit'] !== null) {
                // For display purposes, if we have multiple models, taking the max limit or the limit of the default model 
                // is better than summing them if they are just the *same* default limit applied to each.
                // Let's assume the highest limit is the effective "account cap" for the UI bar.
                $totalLimit = max($totalLimit, $model['daily_limit']);
                $hasValidLimit = true;
            }
        }

        $effectiveLimit = $hasValidLimit ? $totalLimit : null;
        $remaining = $effectiveLimit ? max(0, $effectiveLimit - $totalTokens) : null;

        return response()->json([
            'success' => true,
            'data'    => [
                'total_tokens_today' => $totalTokens,
                'daily_limit'        => $effectiveLimit,
                'remaining_tokens'   => $remaining,
                'is_unlimited'       => $effectiveLimit === null,
                'models'             => $summary,
                'date'               => now()->toDateString(),
            ],
        ]);
    }

    /**
     * AJAX: Get list of available AI models.
     * 
     * GET /school/knowledge-base/chatbot/available-models
     */
    public function getAvailableModels(): JsonResponse
    {
        // Dynamic model discovery for global compatibility
        $models = $this->chatbotService->listGeminiModels();

        // Fallback if API fails or returns no valid models
        if (empty($models)) {
            $models = [
                [
                    'model_id' => 'gemini-1.5-flash-001',
                    'name' => 'Gemini 1.5 Flash (Default)',
                    'description' => 'Fastest, good for most queries',
                    'is_free' => true,
                    'is_default' => true,
                ],
                [
                    'model_id' => 'gemini-1.5-pro-001',
                    'name' => 'Gemini 1.5 Pro',
                    'description' => 'Smarter, better reasoning',
                    'is_free' => false,
                    'is_default' => false,
                ],
            ];
        }

        return response()->json(['models' => $models]);
    }

    /**
     * Determine user type for analytics.
     */
    private function getUserType($user): string
    {
        if ($user->hasRole('admin') || $user->hasRole('school_admin')) {
            return 'admin';
        }
        if ($user->hasRole('teacher')) {
            return 'teacher';
        }
        if ($user->hasRole('parent')) {
            return 'parent';
        }
        return 'student';
    }
}

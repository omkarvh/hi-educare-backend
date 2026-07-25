<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\ChatbotConversation;
use App\Models\KnowledgeBase\ChatbotFeedback;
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
     * Resolve the current user — handles both Auth guard and session-based parent login.
     */
    private function resolveUser(): ?\App\Models\User
    {
        $user = Auth::user();

        if (!$user) {
            $activeStudentId = session('active_student_id');
            if ($activeStudentId) {
                $student = \App\Models\Student::find($activeStudentId);
                if ($student && $student->user_id) {
                    $user = \App\Models\User::find($student->user_id);
                }
                if (!$user && $student) {
                    $user = new \App\Models\User([
                        'name'      => $student->full_name,
                        'user_type' => 'parent',
                        'school_id' => $student->school_id,
                    ]);
                    $user->id = $student->user_id ?? 0;
                    $user->school_id = $student->school_id;
                }
            }
        }

        return $user;
    }

    /**
     * Show the chatbot page.
     */
    public function index(Request $request)
    {
        $user = $this->resolveUser();

        if (!$user || !$user->school_id) {
            return redirect()->route('login');
        }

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

        // If widget mode
        if ($request->get('widget') == 1) {
            $conversationId = $request->get('conversation_id');
            $historyMessages = [];
            if ($conversationId) {
                // Verify ownership
                $conv = ChatbotConversation::find($conversationId);
                if ($conv && $conv->user_id == $user->id) {
                    $historyMessages = $this->chatbotService->getConversationHistory($conversationId);
                }
            }

            return view('school.knowledge-base.chatbot-widget', compact(
                'conversations', 'historyMessages', 'aiMode', 'aiEnabled',
                'chatbotName', 'chatbotIcon', 'chatbotLogo'
            ))->with([
                'routeIndex' => route('parent.chatbot.index'),
                'routeSend'  => route('parent.chatbot.send'),
            ]);
        }

        return view('parent.chatbot', compact('conversations', 'aiMode', 'aiEnabled', 'chatbotName', 'chatbotIcon', 'chatbotLogo'));
    }

    /**
     * AJAX: Send a message and get AI response.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $message        = $request->json('message', '') ?: $request->input('message', '');
        $conversationId = $request->json('conversation_id') ?: $request->input('conversation_id');

        if (empty($message)) {
            return response()->json([
                'error'   => true,
                'message' => 'Please enter a message.',
            ], 422);
        }

        $user = $this->resolveUser();

        if (!$user || !$user->school_id) {
            return response()->json([
                'error'   => true,
                'message' => 'Session expired. Please login again.',
            ], 401);
        }

        $schoolId = $user->school_id;

        $aiEnabled = Setting::where('key', 'ai_enabled')->value('value');
        if ($aiEnabled !== 'true' && $aiEnabled !== '1') {
            return response()->json([
                'error'   => true,
                'message' => 'AI assistant is currently disabled.',
            ], 403);
        }

        $aiMode = Setting::where('key', 'ai_mode')->value('value') ?? 'local';

        if ($aiMode === 'local') {
            $conversation = $conversationId
                ? ChatbotConversation::findOrFail($conversationId)
                : $this->chatbotService->getOrCreateConversation($user, $schoolId, 'parent', 'parent');

            // Verify conversation belongs to this user and school
            if ($conversation->user_id !== $user->id || $conversation->school_id !== $schoolId) {
                return response()->json(['error' => true, 'message' => 'Unauthorized'], 403);
            }

            $this->chatbotService->addMessage($conversation->id, 'user', $message);

            return response()->json([
                'status'          => 'success',
                'mode'            => 'local',
                'conversation_id' => $conversation->id,
                'reply'           => 'Message saved. AI will respond client-side.',
            ]);
        }

        // Paid mode: proxy to Gemini/ChatGPT/Ollama
        try {
            $result = $this->chatbotService->proxyToAi(
                userMessage:    $message,
                user:           $user,
                schoolId:       $schoolId,
                conversationId: $conversationId,
                portal:         'parent',
                selectedModel:  $request->json('model_id') ?: $request->input('model_id'),
            );

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'reply'           => $result['reply'],
                    'conversation_id' => $result['conversation_id'],
                    'message_id'      => $result['message_id'] ?? null,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Get conversation messages history.
     */
    public function getHistory(Request $request, int $conversationId): JsonResponse
    {
        $user = $this->resolveUser();
        $conversation = ChatbotConversation::findOrFail($conversationId);

        // Verify ownership AND school scope
        if ($conversation->user_id !== ($user?->id ?? -1) || $conversation->school_id !== ($user?->school_id ?? -1)) {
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

        $user = $this->resolveUser();

        ChatbotFeedback::updateOrCreate(
            [
                'message_id' => $request->input('message_id'),
                'user_id'    => $user?->id ?? 0,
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
        $user = $this->resolveUser();

        if (!$user || !$user->school_id) {
            return response()->json(['error' => true, 'message' => 'Session expired.'], 401);
        }

        $schoolId = $user->school_id;

        // Close any active conversation first (strict school scope)
        ChatbotConversation::forSchool($schoolId)
            ->forUser($user->id)
            ->active()
            ->update(['status' => 'closed']);

        $conversation = $this->chatbotService->getOrCreateConversation($user, $schoolId, 'parent', 'parent');

        return response()->json([
            'data' => [
                'conversation_id' => $conversation->id,
                'title'           => $conversation->title,
            ],
        ]);
    }

    // =========================================================================
    // AI USAGE ENDPOINTS
    // =========================================================================

    /**
     * AJAX: Get user's token usage summary.
     */
    public function getMyUsage(): JsonResponse
    {
        $user = $this->resolveUser();
        if (!$user || !$user->school_id) {
            return response()->json(['error' => true, 'message' => 'Session expired.'], 401);
        }

        $usageService = new AiUsageService();
        $summary = $usageService->getUserUsageSummary($user->id, $user->school_id, 'parent');

        // Aggregate totals across all models for the simple usage widget
        $totalTokens = 0;
        $totalLimit  = 0;
        $hasLimit    = false;

        foreach ($summary as $model) {
            $totalTokens += $model['used_tokens'];
            if ($model['daily_limit']) {
                $totalLimit += $model['daily_limit'];
                $hasLimit = true;
            }
        }

        // Default limit based on user type from settings (was hardcoded 50000)
        if (!$hasLimit) {
            $defaultLimit = (int) (\App\Models\Setting::where('key', 'ai_default_limit_parent')->value('value') ?? 15000);
            $effectiveLimit = $defaultLimit > 0 ? $defaultLimit : null; // null = unlimited
        } else {
            $effectiveLimit = $totalLimit;
        }
        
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
     */
    public function getAvailableModels(): JsonResponse
    {
        $usageService = new AiUsageService();
        $models = $usageService->getEnabledModels();

        return response()->json([
            'success' => true,
            'data'    => $models->map(fn($m) => [
                'model_id'     => $m->model_id,
                'display_name' => $m->display_name,
                'description'  => $m->description,
                'provider'     => $m->provider,
            ])->values(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Services\KnowledgeBase\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ApiChatbotController extends Controller
{
    protected $chatbotService;

    public function __construct(ChatbotService $chatbotService)
    {
        $this->chatbotService = $chatbotService;
    }

    /**
     * Send a message to the AI Chatbot.
     */
    public function send(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string',
            'image' => 'nullable|image|max:5120', // 5MB max
            'conversation_id' => 'nullable|integer|exists:kb_chatbot_conversations,id',
            'model' => 'nullable|string',
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Staff/Admin logic: The user is the staff member themselves.
        $schoolId = $user->school_id;

        try {
            $response = $this->chatbotService->proxyToAi(
                $request->message ?? '',
                $user,
                $schoolId,
                $request->conversation_id,
                'staff', // Portal Context
                $request->model,
                $request->file('image')
            );

            return response()->json($response);

        } catch (\Exception $e) {
            Log::error('Chatbot API Error (Staff)', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Something went wrong. Please try again.'], 500);
        }
    }

    /**
     * Get conversation history.
     */
    public function history(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|integer|exists:kb_chatbot_conversations,id',
        ]);

        $user = Auth::user();
        
        // Security Check: Ensure conversation belongs to this user
        $conversation = \App\Models\KnowledgeBase\ChatbotConversation::where('id', $request->conversation_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$conversation) {
            return response()->json(['error' => 'Conversation not found or access denied.'], 403);
        }

        $history = $this->chatbotService->getConversationHistory($request->conversation_id);

        return response()->json([
            'status' => 'success',
            'data' => $history,
        ]);
    }

    /**
     * List all conversations for the user.
     */
    public function list(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $conversations = \App\Models\KnowledgeBase\ChatbotConversation::where('user_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->select('id', 'title', 'created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $conversations,
        ]);
    }

    /**
     * Get Chatbot Configuration (Name, Logo, Enabled Status).
     */
    public function config(Request $request)
    {
        $settings = \App\Models\Setting::whereIn('key', [
            'ai_chatbot_name', 
            'ai_chatbot_icon',
            'ai_chatbot_logo', 
            'ai_enabled'
        ])->pluck('value', 'key');

        return response()->json([
            'status' => 'success',
            'data' => [
                'name' => $settings['ai_chatbot_name'] ?? 'AI Assistant',
                'icon' => $settings['ai_chatbot_icon'] ?? 'fas fa-robot',
                'logo' => $settings['ai_chatbot_logo'] ?? null,
                'enabled' => filter_var($settings['ai_enabled'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
            ]
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\Parent;

use App\Http\Controllers\Controller;
use App\Services\KnowledgeBase\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ApiChatbotController extends Controller
{
    protected $chatbotService;

    public function __construct(ChatbotService $chatbotService)
    {
        $this->chatbotService = $chatbotService;
    }

    /**
     * Send a message to the AI and get a response.
     */
    public function send(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string',
            'image' => 'nullable|image|max:5120', // 5MB max
            'conversation_id' => 'nullable|integer|exists:kb_chatbot_conversations,id',
            'model' => 'nullable|string',
            'student_id' => 'nullable|integer|exists:students,id',
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        // Parent App Context: School ID is usually attached to the user or request
        // Assuming the parent is logged in and belongs to a school.
        // In this system, parents might have multiple students across schools, 
        // but typically the API token is scoped or we get school_id from headers/user.
        // For now, I'll attempt to get school_id from the student record or request.
        
        $schoolId = $request->school_id ?? $user->school_id;
        
        // Fallback: Try to find a student record for this parent to get school_id
        if (!$schoolId) {
             $student = \App\Models\Student::where('user_id', $user->id)->first();
             $schoolId = $student ? $student->school_id : null;
        }

        if (!$schoolId) {
            return response()->json(['status' => 'error', 'message' => 'School context not found.'], 400);
        }

        // Temporarily inject the student_id into the request so ChatbotService can fetch it natively
        if ($request->has('student_id')) {
            $request->merge(['student_id' => $request->student_id]);
        }

        try {
            $response = $this->chatbotService->proxyToAi(
                $request->message ?? '',
                $user,
                (int) $schoolId,
                $request->conversation_id,
                'parent', // Portal context
                $request->model,
                $request->file('image')
            );

            return response()->json([
                'status' => 'success',
                'reply' => $response['reply'],
                'conversation_id' => $response['conversation_id'],
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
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

        // Auth check for conversation ownership
        $conversation = \App\Models\KnowledgeBase\ChatbotConversation::find($request->conversation_id);
        if ($conversation->user_id !== Auth::id()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized access to history.'], 403);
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

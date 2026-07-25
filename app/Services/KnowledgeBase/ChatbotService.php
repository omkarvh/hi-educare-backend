<?php

namespace App\Services\KnowledgeBase;

use App\Models\KnowledgeBase\ChatbotConversation;
use App\Models\KnowledgeBase\ChatbotMessage;
use App\Models\KnowledgeBase\AiUsageDaily;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\StudentAttendance;
use App\Models\FeeDeposit;
use App\Models\AcademicSession;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Services\KnowledgeBase\AiUsageService;

class ChatbotService
{
    /**
     * Get or create a conversation logic.
     * Uses latest active conversation or creates a new one.
     */
    public function getOrCreateConversation(User $user, int $schoolId, string $userType, string $portal = 'school', string $modelId = 'gemini-1.5-flash-001')
    {
        // NOTE: the table has a `status` enum('active','closed') — there is no
        // is_active column (querying it 500'd the chatbot for app users).
        $conversation = ChatbotConversation::where('user_id', $user->id)
            ->where('school_id', $schoolId)
            ->active()
            ->latest()
            ->first();

        if (!$conversation) {
            return $this->createConversation($user, $schoolId, $userType, $portal, $modelId);
        }

        return $conversation;
    }

    /**
     * Create a NEW conversation explicitly.
     */
    public function createConversation(User $user, int $schoolId, string $userType, string $portal, string $modelId)
    {
        return ChatbotConversation::create([
            'user_id'      => $user->id,
            'school_id'    => $schoolId,
            'title'        => 'New Conversation',
            'status'       => 'active',
            'context_type' => $portal . ':' . $userType,
            'model_id'     => $modelId,
        ]);
    }

    /**
     * Retrieve conversation history for context or display.
     */
    public function getConversationHistory(int $conversationId, int $limit = 50): array
    {
        return ChatbotMessage::where('conversation_id', $conversationId)
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get()
            ->map(fn ($m) => [
                'id'        => $m->id,
                'role'      => $m->role,
                'content'   => $m->content,
                'sources'   => $m->sources,
                'timestamp' => $m->created_at->toIso8601String(),
            ])
            ->toArray();
    }

    /**
     * Main entry point to Proxy User Request to AI.
     */
    public function proxyToAi(
        string $userMessage,
        User   $user,
        int    $schoolId,
        ?int   $conversationId = null,
        string $portal = 'school',
        ?string $selectedModel = null,
        ?UploadedFile $imageFile = null,
    ): array {
        $startTime = microtime(true);

        // Determine user type
        $userType = $this->getUserType($user);

        // Get AI Settings
        $aiMode = $this->getSetting('ai_mode', 'gemini');
        $apiKey = $this->getSetting('ai_api_key', '');
        
        // =====================================================================
        // Intent Engine Mode (Zero-AI) — handle entirely via database queries
        // =====================================================================
        if ($aiMode === 'intent') {
            return $this->processIntentRequest($userMessage, $user, $schoolId, $portal, $conversationId);
        }

        $modelId = $selectedModel;
        if (!$modelId) {
            $modelId = $aiMode === 'ollama' ? $this->getSetting('ai_ollama_model', 'llama3.2') : $this->getSetting('ai_model', 'gemini-1.5-flash-001');
        }

        if ($aiMode !== 'ollama' && empty($apiKey)) {
            throw new \RuntimeException('AI API key is not configured.');
        }

        // Smart Model Resolution (simplified restoration)
        if ($aiMode === 'gemini') {
            $availableModels = $this->listGeminiModels();
            $validModelIds = array_column($availableModels, 'model_id');
            if (!in_array($modelId, $validModelIds) && !empty($availableModels)) {
                $modelId = $availableModels[0]['model_id'];
            }
        }

        // Check Usage Limits
        $usageService = new AiUsageService();
        if (!$usageService->isWithinLimits($user->id, $schoolId, $userType, $modelId)) {
            return [
                'reply' => 'Usage limit exceeded. Please try again later.',
                'conversation_id' => $conversationId,
                'limit_exceeded' => true
            ];
        }

        // Resolve Conversation: If ID is null, Force NEW Conversation (Fix for "Stuck" history)
        if ($conversationId) {
            $conversation = ChatbotConversation::findOrFail($conversationId);
        } else {
            $conversation = $this->createConversation($user, $schoolId, $userType, $portal, $modelId);
        }

        // Update model if changed
        if ($conversation->model_id !== $modelId) {
            $conversation->update(['model_id' => $modelId]);
        }

        // Auto-Generate Title from first user message
        if ($conversation->title === 'New Conversation' && !empty($userMessage)) {
            $title = mb_substr(trim($userMessage), 0, 40);
            if (mb_strlen($userMessage) > 40) {
                $title .= '...';
            }
            $conversation->update(['title' => $title]);
        }

        // Save User Message
        $this->addMessage($conversation->id, 'user', $userMessage);

        // Fetch History
        $contextLimit = (int) $this->getSetting('ai_context_messages', '10');
        $history = $this->getConversationHistory($conversation->id, $contextLimit);

        // Build Prompt
        $systemPrompt = $this->buildSystemPrompt($user, $schoolId, $portal);

        // Prepare Image
        $imageData = null;
        if ($imageFile) {
            $imageData = [
                'mime_type' => $imageFile->getMimeType(),
                'data'      => base64_encode(file_get_contents($imageFile->getRealPath()))
            ];
        }

        try {
            // Process Request
            if ($aiMode === 'ollama') {
                $aiResponse = $this->processOllamaRequest(
                    $userMessage,
                    $history,
                    $user,
                    $schoolId,
                    $portal,
                    $modelId,
                    $systemPrompt,
                    $imageData
                );
            } else {
                $aiResponse = $this->processGeminiRequest(
                    $userMessage,
                    $history,
                    $user,
                    $schoolId,
                    $portal,
                    $modelId,
                    $systemPrompt,
                    $imageData
                );
            }
        } catch (\Exception $e) {
            Log::error("AI Proxy Error: " . $e->getMessage());
            return [
                'reply' => 'Error processing request.',
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage()
            ];
        }

        // Save AI Response
        $this->addMessage(
            $conversation->id,
            'assistant',
            $aiResponse['text'] ?? 'Error generating response.',
            $aiResponse['sources'] ?? null,
            $aiResponse['total_tokens'] ?? 0,
            (int) ((microtime(true) - $startTime) * 1000),
            $aiResponse['prompt_tokens'] ?? 0,
            $aiResponse['completion_tokens'] ?? 0,
            $aiResponse['model_id'] ?? $modelId
        );

        // Log Usage
        if (isset($aiResponse['total_tokens'])) {
            $this->logDailyUsage($user, $schoolId, $userType, $portal, $aiResponse, $startTime);
        }

        return [
            'reply' => $aiResponse['text'] ?? 'Error fetching response from AI server. Please check your configurations or AI engine availability.',
            'conversation_id' => $conversation->id,
            'response_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
        ];
    }

    /**
     * Process a request through the Intent Engine (zero-AI mode).
     *
     * Handles conversation management, message persistence, and optional
     * fallback to AI when the intent engine cannot classify the query.
     */
    private function processIntentRequest(
        string $userMessage,
        User $user,
        int $schoolId,
        string $portal,
        ?int $conversationId,
    ): array {
        $startTime = microtime(true);
        $userType = $this->getUserType($user);

        // Resolve or create conversation
        if ($conversationId) {
            $conversation = ChatbotConversation::findOrFail($conversationId);
        } else {
            $conversation = $this->createConversation($user, $schoolId, $userType, $portal, 'intent-engine');
        }

        // Auto-title from first message
        if ($conversation->title === 'New Conversation' && !empty($userMessage)) {
            $title = mb_substr(trim($userMessage), 0, 40);
            if (mb_strlen($userMessage) > 40) {
                $title .= '...';
            }
            $conversation->update(['title' => $title]);
        }

        // Save user message
        $this->addMessage($conversation->id, 'user', $userMessage);

        // Run through Intent Engine
        /** @var \App\Services\IntentEngine\IntentEngineService $engine */
        $engine = app(\App\Services\IntentEngine\IntentEngineService::class);
        $result = $engine->handle($userMessage, $user, $schoolId, $portal);

        // If engine returned 'fallback' mode and AI fallback is enabled, escalate
        if ($result['mode'] === 'fallback' && $this->getSetting('ai_intent_fallback', 'false') === 'true') {
            $fallbackMode = $this->getSetting('ai_intent_fallback_mode', 'gemini');
            $apiKey = $this->getSetting('ai_api_key', '');

            if (!empty($apiKey) && in_array($fallbackMode, ['gemini', 'chatgpt', 'ollama'], true)) {
                // Delegate to existing AI processing
                $systemPrompt = $this->buildSystemPrompt($user, $schoolId, $portal);
                $history = $this->getConversationHistory($conversation->id, 10);

                try {
                    if ($fallbackMode === 'ollama') {
                        $modelId = $this->getSetting('ai_ollama_model', 'llama3.2');
                        $aiResponse = $this->processOllamaRequest(
                            $userMessage, $history, $user, $schoolId, $portal,
                            $modelId, $systemPrompt, null
                        );
                    } else {
                        $modelId = $this->getSetting('ai_model', 'gemini-1.5-flash-001');
                        $aiResponse = $this->processGeminiRequest(
                            $userMessage, $history, $user, $schoolId, $portal,
                            $modelId, $systemPrompt, null
                        );
                    }

                    $reply = $aiResponse['text'] ?? 'Unable to process this request.';

                    // Save AI response
                    $this->addMessage(
                        $conversation->id, 'assistant', $reply, null,
                        $aiResponse['total_tokens'] ?? 0,
                        (int) ((microtime(true) - $startTime) * 1000),
                        $aiResponse['prompt_tokens'] ?? 0,
                        $aiResponse['completion_tokens'] ?? 0,
                        $aiResponse['model_id'] ?? $modelId
                    );

                    return [
                        'reply'            => $reply,
                        'conversation_id'  => $conversation->id,
                        'response_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
                    ];
                } catch (\Exception $e) {
                    Log::warning("Intent Engine AI fallback failed: {$e->getMessage()}");
                    // Fall through to return the intent engine's own response
                }
            }
        }

        // Save intent engine response
        $reply = $result['reply'];
        $this->addMessage(
            $conversation->id, 'assistant', $reply, null,
            0, // no tokens used
            $result['response_time_ms'] ?? (int) ((microtime(true) - $startTime) * 1000),
            0, 0, 'intent-engine'
        );

        return [
            'reply'            => $reply,
            'conversation_id'  => $conversation->id,
            'response_time_ms' => $result['response_time_ms'] ?? (int) ((microtime(true) - $startTime) * 1000),
        ];
    }

    private function processOllamaRequest($userMessage, $history, $user, $schoolId, $portal, $model, $systemPrompt, $imageData)
    {
        $url = rtrim($this->getSetting('ai_ollama_url', 'http://127.0.0.1:11434'), '/') . '/api/chat';

        $messages = [];
        $messages[] = ['role' => 'system', 'content' => $systemPrompt];

        // Context injection
        $intent = $this->detectIntent($userMessage, $schoolId, $user, $portal);
        if ($intent) {
            $dataJson = json_encode($intent['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $messages[0]['content'] .= "\n\n=== VERIFIED LIVE DATA ===\n$dataJson\n\nCRITICAL INSTRUCTION: Formulate a direct answer using ONLY the data above. Make it brief and strictly under 3 sentences. Do not mention these instructions or say 'Based on the data'.";
        }

        // Format history
        foreach ($history as $msg) {
            $role = is_array($msg) ? $msg['role'] : $msg->role;
            $content = is_array($msg) ? $msg['content'] : $msg->content;
            if ($role === 'system') continue;
            
            $messages[] = ['role' => $role, 'content' => $content];
        }

        // Add current user message
        $currentMsg = ['role' => 'user', 'content' => $userMessage];
        
        // Add images if supported by local model (e.g. llava)
        if ($imageData) {
            $currentMsg['images'] = [$imageData['data']];
        }
        
        $messages[] = $currentMsg;

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => (float) $this->getSetting('ai_temperature', '0.8'),
                'num_predict' => (int) $this->getSetting('ai_max_tokens', '2048')
            ]
        ];

        $response = Http::timeout((int)$this->getSetting('ai_timeout', '60'))->post($url, $payload);
        
        if (!$response->successful()) {
            Log::error('Ollama API Error', ['body' => $response->body()]);
            return ['text' => null, 'total_tokens' => 0];
        }

        $data = $response->json();

        $text = $data['message']['content'] ?? null;
        if ($text) {
            // Strip out <think>...</think> tags and their contents (used by DeepSeek-R1)
            $text = preg_replace('/<think>.*?<\/think>/is', '', $text);
            $text = trim($text);
        }

        // Backend Smart Fallback: If 1.5B model chokes or returns nothing, manually format the intent data
        if (empty($text) && !empty($intent['data'])) {
            $text = "Here is the summary you requested:\n";
            foreach ($intent['data'] as $key => $val) {
                if (!is_array($val)) {
                    $keyName = ucwords(str_replace('_', ' ', $key));
                    $text .= "- **{$keyName}**: {$val}\n";
                }
            }
        } elseif (empty($text)) {
            $text = "I'm sorry, my engine is currently unable to process your request. Please try again or ask something specific.";
        }
        
        return [
            'text' => $text,
            'prompt_tokens' => $data['prompt_eval_count'] ?? 0,
            'completion_tokens' => $data['eval_count'] ?? 0,
            'total_tokens' => ($data['prompt_eval_count'] ?? 0) + ($data['eval_count'] ?? 0),
            'model_id' => $data['model'] ?? $model
        ];
    }

    private function processGeminiRequest($userMessage, $history, $user, $schoolId, $portal, $model, $systemPrompt, $imageData)
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->getSetting('ai_api_key', '')}";

        // Intent Detection
        $intent = $this->detectIntent($userMessage, $schoolId, $user, $portal);
        if ($intent) {
            $contents = $this->buildContents($history, $userMessage, $imageData);
            return $this->geminiWithContext($url, $systemPrompt, $contents, $intent['function'], $intent['data'], $model);
        }

        // Plain Chat
        $contents = $this->buildContents($history, $userMessage, $imageData);
        return $this->geminiPlainChat($url, $systemPrompt, $contents, $model);
    }



    private function buildContents($history, $userMessage, $imageData): array
    {
        $contents = [];
        $lastRole = null;

        foreach ($history as $msg) {
            $role = is_array($msg) ? $msg['role'] : $msg->role;
            $content = is_array($msg) ? $msg['content'] : $msg->content;
            if ($role === 'system') continue;

            $currentRole = ($role === 'assistant') ? 'model' : 'user';

            if ($currentRole === $lastRole && !empty($contents)) {
                $lastIndex = count($contents) - 1;
                $contents[$lastIndex]['parts'][0]['text'] .= "\n\n" . $content;
            } else {
                $contents[] = [
                    'role'  => $currentRole,
                    'parts' => [['text' => $content]],
                ];
                $lastRole = $currentRole;
            }
        }

        // Add current message
        $parts = [['text' => $userMessage]];
        if ($imageData) {
            $parts[] = ['inline_data' => ['mime_type' => $imageData['mime_type'], 'data' => $imageData['data']]];
        }
        $contents[] = ['role' => 'user', 'parts' => $parts];

        return $contents;
    }

    private function geminiWithContext($url, $systemPrompt, $contents, $functionName, $data, $model)
    {
        $dataJson = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $contextMsg = "\n\n[CONTEXT DATA]:\n$dataJson\n\n(Use this data to answer.)";
        
        $lastIdx = count($contents) - 1;
        $contents[$lastIdx]['parts'][0]['text'] .= $contextMsg;

        return $this->callGeminiApi($url, $systemPrompt, $contents, $model);
    }

    private function geminiPlainChat($url, $systemPrompt, $contents, $model)
    {
        return $this->callGeminiApi($url, $systemPrompt, $contents, $model);
    }

    private function callGeminiApi($url, $systemPrompt, $contents, $modelId): array
    {
        $payload = [
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => $contents,
            'tools' => [
                ['google_search' => new \stdClass()]
            ],
            'generationConfig' => [
                'temperature' => (float) $this->getSetting('ai_temperature', '0.9'),
                'maxOutputTokens' => (int) $this->getSetting('ai_max_tokens', '8192'),
            ]
        ];

        $response = Http::timeout(30)->post($url, $payload);
        
        if (!$response->successful()) {
            Log::error('Gemini API Error', ['body' => $response->body()]);
            return ['text' => null, 'total_tokens' => 0];
        }

        $data = $response->json();
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        
        // Tokens
        $usage = $data['usageMetadata'] ?? [];

        return [
            'text' => $text,
            'prompt_tokens' => $usage['promptTokenCount'] ?? 0,
            'completion_tokens' => $usage['candidatesTokenCount'] ?? 0,
            'total_tokens' => $usage['totalTokenCount'] ?? 0,
            'model_id' => $modelId
        ];
    }

    // --- Helpers ---

    public function addMessage($convId, $role, $content, $sources=null, $tokens=0, $time=0, $pt=0, $ct=0, $mid=null)
    {
        return ChatbotMessage::create([
            'conversation_id' => $convId,
            'role' => $role,
            'content' => $content,
            'sources' => $sources,
            'tokens_used' => $tokens,
            'response_time_ms' => $time,
            'meta_data' => ['model' => $mid, 'prompt_tokens' => $pt, 'completion_tokens' => $ct]
        ]);
    }

    private function logDailyUsage($user, $schoolId, $userType, $portal, $response, $start)
    {
        // Simple logging implementation
        $daily = AiUsageDaily::firstOrNew([
            'user_id' => $user->id,
            'school_id' => $schoolId,
            'date' => Carbon::today(),
            'model_id' => $response['model_id'] ?? 'unknown'
        ]);
        $daily->request_count = ($daily->request_count ?? 0) + 1;
        $daily->total_tokens = ($daily->total_tokens ?? 0) + ($response['total_tokens'] ?? 0);
        $daily->save();
    }

    private function getSetting($key, $default='') 
    {
        return Setting::where('key', $key)->value('value') ?? $default;
    }

    private function getUserType(User $user): string
    {
        if ($user->hasRole('admin') || $user->hasRole('school_admin')) return 'admin';
        if ($user->hasRole('teacher')) return 'teacher';
        if ($user->hasRole('parent')) return 'parent';
        return 'student';
    }

    public function listGeminiModels(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('gemini_available_models_v2', now()->addDay(), function () {
            $apiKey = $this->getSetting('ai_api_key');
            if (!$apiKey) return [];

            try {
                $response = Http::get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");

                if (!$response->successful()) {
                    Log::error('Failed to list Gemini models', ['status' => $response->status(), 'body' => $response->body()]);
                    // Fallback to known working models if list fails
                    return [
                         ['model_id' => 'gemini-1.5-flash-001', 'name' => 'Gemini 1.5 Flash', 'is_default' => true],
                         ['model_id' => 'gemini-1.0-pro', 'name' => 'Gemini 1.0 Pro', 'is_default' => false],
                    ];
                }

                $data = $response->json();
                $models = [];

                if (!empty($data['models'])) {
                    foreach ($data['models'] as $model) {
                        if (isset($model['supportedGenerationMethods']) && in_array('generateContent', $model['supportedGenerationMethods'])) {
                            
                            $id = str_replace('models/', '', $model['name']);
                            
                            if (str_contains($id, 'flash')) {
                                $models[] = [
                                    'model_id' => $id,
                                    'name' => $model['displayName'] ?? 'Gemini Flash',
                                    'description' => $model['description'] ?? '',
                                    'is_default' => str_contains($id, '1.5'),
                                ];
                            } elseif (str_contains($id, 'pro')) {
                                $models[] = [
                                    'model_id' => $id,
                                    'name' => $model['displayName'] ?? 'Gemini Pro',
                                    'description' => $model['description'] ?? '',
                                    'is_default' => false,
                                ];
                            }
                        }
                    }
                }
                
                usort($models, fn($a, $b) => $b['is_default'] <=> $a['is_default']);

                return $models;

            } catch (\Exception $e) {
                Log::error('Gemini listModels exception', ['message' => $e->getMessage()]);
                return [];
            }
        });
    }

    // =========================================================================
    // INTENT DETECTION & DATA FETCHING
    // =========================================================================

    private function detectIntent(string $msg, int $schoolId, $user, $portal): ?array
    {
        $msg = strtolower($msg);
        $school = \App\Models\School::find($schoolId);

        // 1. Attendance
        // Allow simple "attendance" or "present/absent" queries
        if (preg_match('/\b(attendance|present|absent|late|leave)\b/i', $msg)) {
            return [
                'function' => 'get_attendance_today',
                'data'     => $this->dataAttendanceToday($school, $user, $portal),
            ];
        }

        // 2. Fees
        // Allow simple "fee" or "payment" queries
        if (preg_match('/\b(fee|fees|dues|collection|payment|paid)\b/i', $msg)) {
            return [
                'function' => 'get_fee_summary',
                'data'     => $this->dataFeeSummary($school, $user, $portal),
            ];
        }

        // 3. Student Stats
        if (preg_match('/\b(student|students)\b/i', $msg) && preg_match('/\b(count|total|new|stats|enrollment)\b/i', $msg)) {
            return [
                'function' => 'get_student_stats',
                'data'     => $this->dataStudentStats($school, $user, $portal),
            ];
        }

        // 4. School Info
        if (preg_match('/\b(school|institute)\b/i', $msg) && preg_match('/\b(info|address|contact|email|phone)\b/i', $msg)) {
            return [
                'function' => 'get_school_info',
                'data'     => $this->dataSchoolInfo($school),
            ];
        }

        // 5. Calendar Events
        if (preg_match('/\b(event|events|calendar|holiday|holidays|schedule)\b/i', $msg)) {
            return [
                'function' => 'get_calendar_events',
                'data'     => $this->dataCalendarEvents($school, $portal),
            ];
        }

        // 6. Notices / Announcements
        if (preg_match('/\b(notice|notices|announcement|circular|news)\b/i', $msg)) {
            return [
                'function' => 'get_school_notices',
                'data'     => $this->dataSchoolNotices($school, $user, $portal),
            ];
        }

        // 7. Knowledge Base Search (Fallback for "how to", "policy", etc.)
        $helpWords = '/\b(how to|how do|steps|guide|help|where is|procedure|policy|rule)\b/i';
        if (preg_match($helpWords, $msg)) {
            return [
                'function' => 'searchKnowledgeBase',
                'data'     => $this->dataKbSearch($school, $msg, $portal),
            ];
        }

        return null;
    }

    // --- Data Fetchers ---

    private function dataCalendarEvents($school, $portal): array
    {
        $start = Carbon::today();
        $end = Carbon::today()->addDays(30);

        $events = \App\Models\Event::where('school_id', $school->id)
            ->whereBetween('start_date', [$start, $end])
            ->orderBy('start_date', 'asc')
            ->limit(5)
            ->get(['title', 'start_date', 'end_date', 'description']);

        if ($events->isEmpty()) {
            return ['status' => 'No upcoming events found for the next 30 days.'];
        }

        return $events->map(fn($e) => [
            'title' => $e->title,
            'date' => $e->start_date->format('d M Y') . ($e->end_date ? ' - ' . $e->end_date->format('d M Y') : ''),
            'description' => $e->description,
        ])->toArray();
    }

    private function dataSchoolNotices($school, $user, $portal): array
    {
        $query = \App\Models\Notice::where('school_id', $school->id)
            ->where('published_at', '<=', Carbon::now())
            ->orderBy('published_at', 'desc')
            ->limit(5);

        // Simple filtering based on portal/role
        if ($portal === 'parent') {
             // Fetch notices for 'all', 'student', 'parent'
             // Note: Real implementation might check student's class/section
             $query->whereIn('recipient_type', ['all', 'student', 'parent']);
        } elseif ($portal === 'school') {
            // Staff sees 'all', 'staff'
            $query->whereIn('recipient_type', ['all', 'staff']);
        }

        $notices = $query->get(['title', 'content', 'published_at']);

        if ($notices->isEmpty()) {
            return ['status' => 'No recent notices found.'];
        }

        return $notices->map(fn($n) => [
            'title' => $n->title,
            'date' => $n->published_at ? $n->published_at->format('d M Y') : 'N/A',
            'preview' => \Illuminate\Support\Str::limit(strip_tags($n->content), 100),
        ])->toArray();
    }

    // --- Data Fetchers ---

    private function dataAttendanceToday($school, $user, $portal): array
    {
        $today = Carbon::today();
        
        // Parent/Student specific Data
        if ($portal === 'parent') {
             $activeStudentId = request('student_id') ?? session('active_student_id');
             $student = $activeStudentId 
                 ? \App\Models\Student::find($activeStudentId) 
                 : \App\Models\Student::where('user_id', $user->id)->first();
             
             if (!$student) return ['error' => 'Student record not found. Please select an active child profile.'];

             $attendance = StudentAttendance::where('student_id', $student->id)
                ->whereDate('attendance_date', $today)
                ->first();

             return [
                'date' => $today->format('d M Y'),
                'student_name' => $student->full_name,
                'status' => $attendance ? $attendance->status : 'Not Marked / Holiday',
                'remark' => $attendance->remark ?? '',
             ];
        }
        
        // School Admin (School-wide stats)
        $total   = StudentAttendance::where('school_id', $school->id)->whereDate('attendance_date', $today)->distinct('student_id')->count();
        $present = StudentAttendance::where('school_id', $school->id)->whereDate('attendance_date', $today)->where('status', 'Present')->count();
        $absent  = StudentAttendance::where('school_id', $school->id)->whereDate('attendance_date', $today)->where('status', 'Absent')->count();
        $late    = StudentAttendance::where('school_id', $school->id)->whereDate('attendance_date', $today)->where('status', 'Late')->count();

        return [
            'date'       => $today->format('d M Y'),
            'total_students_marked' => $total,
            'present'    => $present,
            'absent'     => $absent,
            'late'       => $late,
            'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 1) . '%' : '0%',
        ];
    }

    private function dataFeeSummary($school, $user, $portal): array
    {
        $today = Carbon::today();
        
        if ($portal === 'parent') {
             $activeStudentId = request('student_id') ?? session('active_student_id');
             $student = $activeStudentId 
                 ? \App\Models\Student::find($activeStudentId) 
                 : \App\Models\Student::where('user_id', $user->id)->first();
                 
             if (!$student) return ['error' => 'Student not found. Please select an active child profile.'];

             // 1. Calculate Total Pending Dues (Real Data)
             $totalDue = $student->studentFees()->sum('due_amount');

             // 2. Get Last Payment (Correct Relationship)
             $lastPayment = FeeDeposit::whereHas('studentFee', function($q) use ($student) {
                 $q->where('student_id', $student->id);
             })->latest('payment_date')->first();
             
             return [
                'student_name' => $student->full_name,
                'total_due_amount' => $school->currency_symbol . number_format($totalDue, 2),
                'status' => $totalDue > 0 ? 'Pending Dues' : 'All Clear',
                'last_payment_date' => $lastPayment ? Carbon::parse($lastPayment->payment_date)->format('d M Y') : 'No history',
                'last_payment_amount' => $lastPayment ? $school->currency_symbol . number_format($lastPayment->amount, 2) : '0',
                'currency' => school_currency_symbol($school),
                'note' => 'This is the total pending balance across all fee groups.'
             ];
        }

        $monthStart = Carbon::now()->startOfMonth();
        
        $collectedToday = FeeDeposit::where('school_id', $school->id)->whereDate('payment_date', $today)->sum('amount');
        $collectedMonth = FeeDeposit::where('school_id', $school->id)->where('payment_date', '>=', $monthStart)->sum('amount');
        
        return [
            'currency' => school_currency_symbol($school),
            'collected_today' => $collectedToday,
            'collected_this_month' => $collectedMonth,
            'note' => 'Pending dues calculation requires full report generation.'
        ];
    }

    private function dataStudentStats($school, $user, $portal): array
    {
        if ($portal === 'parent') {
            return ['info' => 'Student stats are only available for school administrators.'];
        }
        
        $currentSession = AcademicSession::where('school_id', $school->id)->where('is_current', true)->first();
        $count = $currentSession ? $currentSession->students()->count() : 0;
        return [
             'total_students_enrolled' => $count, 
             'academic_session' => $currentSession?->name ?? 'N/A'
        ];
    }

    private function dataSchoolInfo($school): array
    {
        return [
            'name' => $school->name,
            'address' => $school->address,
            'email' => $school->email,
            'phone' => $school->phone
        ];
    }

    private function dataKbSearch($school, $query, string $portal = 'school'): array
    {
         // Search Title OR Content
         $articles = KbArticle::where('school_id', $school->id)
            ->where('status', 'published')
            ->where(function($q) use ($query) {
                $q->where('title', 'LIKE', "%{$query}%")
                  ->orWhere('content', 'LIKE', "%{$query}%");
            })
            ->limit(3)
            ->get(['id', 'title', 'slug', 'content']);

         if ($articles->isEmpty()) {
             return ['status' => 'No relevant articles found.'];
         }

         return $articles->map(fn($a) => [
             'title' => $a->title,
             'link' => $this->kbArticleLink($a, $portal),
             'content_snippet' => \Illuminate\Support\Str::limit(strip_tags($a->content), 300)
         ])->toArray();
    }

    /**
     * Resolve a knowledge-base article link for the caller's portal.
     * Both show routes bind KbArticle by id. Guarded with try/catch so a
     * missing or renamed route can never take the chatbot response down.
     */
    private function kbArticleLink($article, string $portal): ?string
    {
        try {
            return match ($portal) {
                'parent' => route('parent.knowledge-base.show', $article->id),
                default  => route('school.knowledge-base.articles.show', $article->id),
            };
        } catch (\Throwable $e) {
            return null;
        }
    }

    // --- Context Builders ---

    private function buildSystemPrompt($user, $schoolId, $portal) {
        $school = \App\Models\School::find($schoolId);
        $role = "You are an AI assistant for {$school->name}. Today is " . Carbon::now()->format('l, d F Y') . ".";
        
        if ($portal === 'parent') {
            $context = $this->buildParentPortalContext($user, $school);
            return $role . "\n" . $context;
        }
        return $role . "\n" . $this->buildSchoolAdminContext($user, $school);
    }

    private function buildParentPortalContext($user, $school) {
        return "You are an AI assistant for {$school->name}'s Parent/Student Portal. 
        Your User: {$user->name} (Parent/Student).
        
        CRITICAL INSTRUCTIONS:
        1. Priority: Answer questions related to THIS student's data (Attendance, Fees, Exams).
        2. Secondary: You MAY use your knowledge or the 'googleSearch' tool to answer general educational questions, homework help, or school-related queries.
        3. If you receive a function result with 'total_due_amount', TRUST THAT AMOUNT.
        3. If 'total_due_amount' is 0 or 'All Clear', clearly state that no fees are pending. DO NOT invent due dates or amounts.
        4. Do NOT output Python code, SQL, or 'tool_code'. Answer only in natural language.
        5. If data is missing or you are unsure, ask the user to check the specific section in the portal instead of guessing.
        6. Be polite, concise, and helpful.";
    }

    private function buildSchoolAdminContext($user, $school) {
        $userRole = $user->getRoleNames()->first() ?? 'Staff';
        return "You are an AI assistant for {$school->name}'s Administration.
        Your User: {$user->name} (Role: {$userRole}).
        
        CRITICAL INSTRUCTIONS:
        1. Priority: Assist with school management, student stats, fee collection, and attendance.
        2. Secondary: You MAY use your knowledge on educational best practices, lesson planning, or the 'googleSearch' tool for external information.
        3. Do NOT output Python code or 'tool_code'. Answer in natural language.
        4. Be professional, data-driven, and helpful.";
    }
}

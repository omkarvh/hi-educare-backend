<?php

namespace App\Services\KnowledgeBase\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * OpenAI ChatGPT Provider.
 * 
 * Supports: gpt-4o, gpt-4o-mini, gpt-4-turbo, gpt-3.5-turbo
 */
class OpenAiProvider extends AbstractAiProvider
{
    private const API_URL = 'https://api.openai.com/v1/chat/completions';

    /**
     * {@inheritdoc}
     */
    public function getProviderName(): string
    {
        return 'openai';
    }

    /**
     * {@inheritdoc}
     */
    public function getDisplayName(): string
    {
        return '🟢 OpenAI ChatGPT';
    }

    /**
     * {@inheritdoc}
     */
    public function validateConfig(string $apiKey): bool
    {
        return !empty($apiKey) && str_starts_with($apiKey, 'sk-');
    }

    /**
     * {@inheritdoc}
     */
    public function chat(
        string $apiKey,
        string $modelId,
        string $systemPrompt,
        array $history,
        string $userMessage,
        array $config = []
    ): array {
        // Build messages array
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($history as $msg) {
            if ($msg->role === 'system') continue;
            $messages[] = [
                'role'    => $msg->role === 'assistant' ? 'assistant' : 'user',
                'content' => $msg->content,
            ];
        }

        $messages[] = [
            'role'    => 'user',
            'content' => $userMessage,
        ];

        try {
            $timeout = $this->getTimeout($config);
            
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->post(self::API_URL, [
                    'model'       => $modelId,
                    'messages'    => $messages,
                    'temperature' => $this->getTemperature($config),
                    'max_tokens'  => $this->getMaxTokens($config),
                ]);

            if (!$response->successful()) {
                $body = $response->json();
                $errorMsg = $body['error']['message'] ?? $response->body();
                Log::error('OpenAI API error', [
                    'status' => $response->status(),
                    'error'  => $errorMsg,
                    'model'  => $modelId,
                ]);
                return $this->errorResponse($modelId);
            }

            $data = $response->json();
            $text = $data['choices'][0]['message']['content'] ?? null;

            // Extract token counts from usage
            $usage = $data['usage'] ?? [];
            $promptTokens = $usage['prompt_tokens'] ?? 0;
            $completionTokens = $usage['completion_tokens'] ?? 0;

            if (!$text) {
                Log::warning('OpenAI returned empty response', ['data' => $data]);
            }

            return [
                'text'              => $text,
                'prompt_tokens'     => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens'      => $promptTokens + $completionTokens,
                'model_id'          => $modelId,
            ];

        } catch (\Exception $e) {
            Log::error('OpenAI API exception', [
                'message' => $e->getMessage(),
                'model'   => $modelId,
            ]);
            return $this->errorResponse($modelId);
        }
    }
}

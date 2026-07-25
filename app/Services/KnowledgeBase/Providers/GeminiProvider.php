<?php

namespace App\Services\KnowledgeBase\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Gemini AI Provider.
 * 
 * Supports: gemini-1.5-flash, gemini-1.5-pro, gemini-2.0-flash
 */
class GeminiProvider extends AbstractAiProvider
{
    private const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    /**
     * {@inheritdoc}
     */
    public function getProviderName(): string
    {
        return 'gemini';
    }

    /**
     * {@inheritdoc}
     */
    public function getDisplayName(): string
    {
        return '🔵 Google Gemini';
    }

    /**
     * {@inheritdoc}
     */
    public function validateConfig(string $apiKey): bool
    {
        return !empty($apiKey) && strlen($apiKey) > 20;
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
        $url = self::API_BASE_URL . $modelId . ':generateContent?key=' . $apiKey;

        // Build conversation contents
        $contents = [];
        foreach ($history as $msg) {
            if ($msg->role === 'system') continue;
            $contents[] = [
                'role'  => $msg->role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $msg->content]],
            ];
        }
        $contents[] = [
            'role'  => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        // Build payload with configurable parameters
        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'tools' => [
                [
                    'googleSearch' => (object) [],
                ],
            ],
            'generationConfig' => [
                'temperature'     => $this->getTemperature($config),
                'topP'            => $config['top_p'] ?? 0.95,
                'topK'            => $config['top_k'] ?? 40,
                'maxOutputTokens' => $this->getMaxTokens($config),
            ],
        ];

        try {
            $timeout = $this->getTimeout($config);
            $response = Http::timeout($timeout)->post($url, $payload);

            if (!$response->successful()) {
                $body = $response->json();
                $errorMsg = $body['error']['message'] ?? $response->body();
                Log::error('Gemini API error', [
                    'status' => $response->status(),
                    'error'  => $errorMsg,
                    'model'  => $modelId,
                ]);
                return $this->errorResponse($modelId);
            }

            $data = $response->json();
            $candidate = $data['candidates'][0] ?? [];
            $text = $candidate['content']['parts'][0]['text'] ?? null;

            // Extract Sources/Grounding
            $sources = [];
            $groundingMetadata = $candidate['groundingMetadata'] ?? [];
            if (!empty($groundingMetadata['groundingChunks'])) {
                foreach ($groundingMetadata['groundingChunks'] as $chunk) {
                    if (isset($chunk['web'])) {
                        $sources[] = [
                            'title' => $chunk['web']['title'] ?? 'Web Source',
                            'url'   => $chunk['web']['uri'] ?? '#',
                        ];
                    }
                }
            }

            // Extract token counts from usageMetadata
            $usage = $data['usageMetadata'] ?? [];
            $promptTokens = $usage['promptTokenCount'] ?? 0;
            $completionTokens = $usage['candidatesTokenCount'] ?? 0;

            if (!$text) {
                Log::warning('Gemini returned empty response', ['data' => $data]);
            }

            return [
                'text'              => $text,
                'sources'           => $sources,
                'prompt_tokens'     => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens'      => $promptTokens + $completionTokens,
                'model_id'          => $modelId,
            ];

        } catch (\Exception $e) {
            Log::error('Gemini API exception', [
                'message' => $e->getMessage(),
                'model'   => $modelId,
            ]);
            return $this->errorResponse($modelId);
        }
    }
}

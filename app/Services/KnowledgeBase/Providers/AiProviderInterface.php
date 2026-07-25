<?php

namespace App\Services\KnowledgeBase\Providers;

/**
 * Interface for AI providers.
 * 
 * Implement this interface to add new AI providers (Claude, Mistral, etc.)
 * without modifying the core ChatbotService.
 */
interface AiProviderInterface
{
    /**
     * Send a chat request to the AI provider.
     *
     * @param string $apiKey      The API key for authentication
     * @param string $modelId     The model identifier (e.g., 'gemini-1.5-flash', 'gpt-4o')
     * @param string $systemPrompt The system instructions
     * @param array  $history     Previous conversation messages
     * @param string $userMessage The current user message
     * @param array  $config      Optional config overrides (temperature, max_tokens, etc.)
     * 
     * @return array{
     *     text: string|null,
     *     prompt_tokens: int,
     *     completion_tokens: int,
     *     total_tokens: int,
     *     model_id: string
     * }
     */
    public function chat(
        string $apiKey,
        string $modelId,
        string $systemPrompt,
        array $history,
        string $userMessage,
        array $config = []
    ): array;

    /**
     * Get the provider identifier (e.g., 'gemini', 'openai', 'anthropic').
     */
    public function getProviderName(): string;

    /**
     * Get the display name for the UI.
     */
    public function getDisplayName(): string;

    /**
     * Validate that the provider is properly configured.
     */
    public function validateConfig(string $apiKey): bool;

    /**
     * Get default configuration values for this provider.
     */
    public function getDefaultConfig(): array;
}

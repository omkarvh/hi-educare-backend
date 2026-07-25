<?php

namespace App\Services\KnowledgeBase\Providers;

use App\Models\Setting;

/**
 * Abstract base class for AI providers.
 * 
 * Provides common functionality like config loading and error handling.
 */
abstract class AbstractAiProvider implements AiProviderInterface
{
    /**
     * Get a setting value from the database.
     */
    protected function getSetting(string $key, string $default = ''): string
    {
        return Setting::where('key', $key)->value('value') ?? $default;
    }

    /**
     * Get the configured temperature.
     */
    protected function getTemperature(array $config): float
    {
        return (float) ($config['temperature'] ?? $this->getSetting('ai_temperature', '0.9'));
    }

    /**
     * Get the configured max tokens.
     */
    protected function getMaxTokens(array $config): int
    {
        return (int) ($config['max_tokens'] ?? $this->getSetting('ai_max_tokens', '8192'));
    }

    /**
     * Get the configured timeout in seconds.
     */
    protected function getTimeout(array $config): int
    {
        return (int) ($config['timeout'] ?? $this->getSetting('ai_timeout', '30'));
    }

    /**
     * Format error response consistently.
     */
    protected function errorResponse(string $modelId): array
    {
        return [
            'text'              => null,
            'prompt_tokens'     => 0,
            'completion_tokens' => 0,
            'total_tokens'      => 0,
            'model_id'          => $modelId,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getDefaultConfig(): array
    {
        return [
            'temperature' => 0.9,
            'max_tokens'  => 8192,
            'timeout'     => 30,
        ];
    }
}

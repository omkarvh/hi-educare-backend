<?php

namespace App\Services\KnowledgeBase\Providers;

use InvalidArgumentException;

/**
 * Factory for creating AI provider instances.
 * 
 * Easily extensible - just add new providers to the $providers array
 * or register them dynamically.
 */
class AiProviderFactory
{
    /**
     * Registered provider classes.
     * 
     * To add a new provider:
     * 1. Create a class implementing AiProviderInterface
     * 2. Add it to this array with the provider name as key
     */
    private static array $providers = [
        'gemini'  => GeminiProvider::class,
        'openai'  => OpenAiProvider::class,
        'chatgpt' => OpenAiProvider::class, // Alias for backward compatibility
    ];

    /**
     * Create a provider instance by name.
     *
     * @param string $provider Provider name (e.g., 'gemini', 'openai')
     * @return AiProviderInterface
     * @throws InvalidArgumentException If provider is not registered
     */
    public static function make(string $provider): AiProviderInterface
    {
        $provider = strtolower($provider);

        if (!isset(self::$providers[$provider])) {
            throw new InvalidArgumentException(
                "Unknown AI provider: '{$provider}'. Available: " . implode(', ', array_keys(self::$providers))
            );
        }

        $class = self::$providers[$provider];
        return new $class();
    }

    /**
     * Register a new provider at runtime.
     *
     * @param string $name Provider name
     * @param string $class Fully qualified class name
     */
    public static function register(string $name, string $class): void
    {
        if (!is_subclass_of($class, AiProviderInterface::class)) {
            throw new InvalidArgumentException(
                "Provider class must implement AiProviderInterface: {$class}"
            );
        }

        self::$providers[strtolower($name)] = $class;
    }

    /**
     * Get all registered provider names.
     *
     * @return array<string, string> Provider name => display name
     */
    public static function getAvailableProviders(): array
    {
        $result = [];
        foreach (self::$providers as $name => $class) {
            // Skip aliases (chatgpt -> openai)
            if ($name === 'chatgpt') continue;
            
            $instance = new $class();
            $result[$name] = $instance->getDisplayName();
        }
        return $result;
    }

    /**
     * Check if a provider is registered.
     */
    public static function has(string $provider): bool
    {
        return isset(self::$providers[strtolower($provider)]);
    }
}

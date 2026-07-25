<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

use App\Services\IntentEngine\Contracts\IntentHandlerInterface;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\Finder\Finder;

/**
 * Plugin registry for intent handlers.
 *
 * Supports two registration modes:
 *  1. Auto-discovery: scans the Handlers directory and registers all concrete
 *     classes implementing IntentHandlerInterface.
 *  2. Manual registration: call register() for custom/third-party handlers.
 */
class IntentRegistry
{
    /**
     * Registered handler instances, keyed by intent name.
     *
     * @var array<string, IntentHandlerInterface>
     */
    private array $handlers = [];

    /**
     * Auto-discover and register all handler classes in the Handlers directory.
     */
    public function discover(): void
    {
        $handlersPath = app_path('Services/IntentEngine/Handlers');

        if (!is_dir($handlersPath)) {
            return;
        }

        $finder = new Finder();
        $finder->files()->in($handlersPath)->name('*Handler.php')->sortByName();

        foreach ($finder as $file) {
            $className = $this->resolveClassName($file->getPathname());

            if ($className === null) {
                continue;
            }

            try {
                if (!class_exists($className)) {
                    continue;
                }

                $reflection = new \ReflectionClass($className);

                if ($reflection->isAbstract() || $reflection->isInterface()) {
                    continue;
                }

                if (!$reflection->implementsInterface(IntentHandlerInterface::class)) {
                    continue;
                }

                /** @var IntentHandlerInterface $instance */
                $instance = new $className();
                $this->handlers[$instance->name()] = $instance;
            } catch (\Throwable $e) {
                Log::warning("IntentRegistry: Failed to register {$className}: {$e->getMessage()}");
            }
        }
    }

    /**
     * Manually register a handler.
     */
    public function register(string $intentName, IntentHandlerInterface $handler): void
    {
        $this->handlers[$intentName] = $handler;
    }

    /**
     * Register a handler by class name (lazy instantiation).
     *
     * @param string $intentName  Intent name key
     * @param class-string<IntentHandlerInterface> $handlerClass Fully qualified class name
     */
    public function registerClass(string $intentName, string $handlerClass): void
    {
        if (!is_subclass_of($handlerClass, IntentHandlerInterface::class)) {
            throw new InvalidArgumentException(
                "Handler class must implement IntentHandlerInterface: {$handlerClass}"
            );
        }

        $this->handlers[$intentName] = new $handlerClass();
    }

    /**
     * Resolve a handler by intent name.
     *
     * @throws InvalidArgumentException If intent is not registered
     */
    public function resolve(string $intentName): IntentHandlerInterface
    {
        if (!isset($this->handlers[$intentName])) {
            throw new InvalidArgumentException(
                "Unknown intent: '{$intentName}'. Registered: " . implode(', ', array_keys($this->handlers))
            );
        }

        return $this->handlers[$intentName];
    }

    /**
     * Check if an intent is registered.
     */
    public function has(string $intentName): bool
    {
        return isset($this->handlers[$intentName]);
    }

    /**
     * Get all registered handler instances.
     *
     * @return array<IntentHandlerInterface>
     */
    public function all(): array
    {
        return array_values($this->handlers);
    }

    /**
     * Get all registered intent names.
     *
     * @return array<string>
     */
    public function names(): array
    {
        return array_keys($this->handlers);
    }

    /**
     * Get a grouped summary of all intents for display.
     *
     * @return array<string, array<array{name: string, description: string}>>
     */
    public function getGroupedIntents(): array
    {
        $grouped = [];

        foreach ($this->handlers as $handler) {
            $domain = $handler->domain();
            $grouped[$domain][] = [
                'name'        => $handler->name(),
                'description' => $handler->description(),
                'priority'    => $handler->priority(),
            ];
        }

        return $grouped;
    }

    /**
     * Get count of registered handlers.
     */
    public function count(): int
    {
        return count($this->handlers);
    }

    // =========================================================================
    // Internal
    // =========================================================================

    /**
     * Resolve the fully qualified class name from a file path.
     */
    private function resolveClassName(string $filePath): ?string
    {
        // Convert file path to namespace
        // e.g. .../app/Services/IntentEngine/Handlers/Attendance/AttendanceSummaryHandler.php
        //   → App\Services\IntentEngine\Handlers\Attendance\AttendanceSummaryHandler
        $appPath = app_path();
        $relativePath = str_replace([$appPath, '\\'], ['', '/'], $filePath);
        $relativePath = ltrim($relativePath, '/');
        $relativePath = str_replace('/', '\\', $relativePath);
        $relativePath = str_replace('.php', '', $relativePath);

        $className = 'App\\' . $relativePath;

        return class_exists($className) ? $className : null;
    }
}

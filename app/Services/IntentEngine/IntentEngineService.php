<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Main orchestrator for the Intent Engine pipeline.
 *
 * Pipeline:
 *   User Message → ParameterExtractor → IntentClassifier → Handler(s) → ResponseFormatter
 *
 * This service is registered as a singleton and injected into ChatbotService
 * when ai_mode = 'intent'.
 */
class IntentEngineService
{
    public function __construct(
        private readonly ParameterExtractor $parameterExtractor,
        private readonly IntentClassifier $intentClassifier,
        private readonly IntentRegistry $registry,
        private readonly ResponseFormatter $responseFormatter,
    ) {}

    /**
     * Process a user message through the full intent engine pipeline.
     *
     * @param string $message  The raw user message
     * @param User   $user     Authenticated user
     * @param int    $schoolId Current school scope
     * @param string $portal   'school' | 'parent' | 'teacher'
     *
     * @return array{reply: string, mode: string, intents_matched: array<string>, response_time_ms: int, conversation_id: int|null}
     */
    public function handle(string $message, User $user, int $schoolId, string $portal): array
    {
        $startTime = microtime(true);

        try {
            // Step 1: Extract parameters
            $params = $this->parameterExtractor->extract($message, $schoolId);

            // Step 2: Classify intent(s)
            $allHandlers = $this->registry->all();
            $matchedIntents = $this->intentClassifier->classify($message, $params, $allHandlers);

            // Step 3: No match → return "I can help with…"
            if (empty($matchedIntents)) {
                $groupedIntents = $this->registry->getGroupedIntents();

                return [
                    'reply'            => $this->responseFormatter->buildUnknownIntentResponse($groupedIntents),
                    'mode'             => 'fallback',
                    'intents_matched'  => [],
                    'response_time_ms' => $this->elapsed($startTime),
                    'conversation_id'  => null,
                ];
            }

            // Step 4: Execute each matched handler
            $results = [];
            foreach ($matchedIntents as $intent) {
                try {
                    $results[] = $intent['handler']->execute($params, $user, $schoolId, $portal);
                } catch (\Throwable $e) {
                    Log::error("IntentEngine: Handler {$intent['name']} failed", [
                        'error'     => $e->getMessage(),
                        'file'      => $e->getFile() . ':' . $e->getLine(),
                        'school_id' => $schoolId,
                        'message'   => $message,
                    ]);

                    // Never surface the raw exception text to the asker — a
                    // parent typing "exam mark" was being shown internal class
                    // and method names straight out of a PHP error.
                    $results[] = ['error' => "Sorry, I couldn't pull that up right now. Please try again in a moment."];
                }
            }

            // Step 5: Format combined results
            $response = $this->responseFormatter->format($matchedIntents, $results, $params);
            $response['response_time_ms'] = $this->elapsed($startTime);
            $response['conversation_id'] = null; // filled by ChatbotService

            return $response;
        } catch (\Throwable $e) {
            Log::error('IntentEngine: Pipeline error', [
                'error'     => $e->getMessage(),
                'school_id' => $schoolId,
                'message'   => $message,
            ]);

            return [
                'reply'            => "⚠️ Something went wrong processing your query. Please try again or rephrase your question.",
                'mode'             => 'error',
                'intents_matched'  => [],
                'response_time_ms' => $this->elapsed($startTime),
                'conversation_id'  => null,
            ];
        }
    }

    /**
     * Quick check: can the intent engine handle this message?
     * Used by ChatbotService to decide whether to use intent mode or fallback.
     */
    public function canHandle(string $message, int $schoolId): bool
    {
        $params = $this->parameterExtractor->extract($message, $schoolId);

        return $this->intentClassifier->hasMatch($message, $params, $this->registry->all());
    }

    /**
     * Get the registry (for registration of custom handlers).
     */
    public function getRegistry(): IntentRegistry
    {
        return $this->registry;
    }

    /**
     * Get a list of all supported intent descriptions, grouped by domain.
     *
     * @return array<string, array<array{name: string, description: string}>>
     */
    public function getSupportedIntents(): array
    {
        return $this->registry->getGroupedIntents();
    }

    /**
     * Calculate elapsed time in milliseconds.
     */
    private function elapsed(float $startTime): int
    {
        return (int) ((microtime(true) - $startTime) * 1000);
    }
}

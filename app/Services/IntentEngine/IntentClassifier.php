<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

use App\Services\IntentEngine\Contracts\IntentHandlerInterface;

/**
 * Multi-keyword intent classifier.
 *
 * Given a user message and extracted parameters, determines which intent
 * handler(s) should process the request. Supports compound queries that
 * trigger multiple intents (e.g. "compare attendance AND show lowest 5").
 */
class IntentClassifier
{
    /**
     * Classify the user message against all registered handlers.
     *
     * Returns an ordered array of matched intents (highest priority first).
     * For compound queries, multiple intents may match.
     *
     * @param string                    $message  Raw user message (lowercase)
     * @param ExtractedParams           $params   Extracted parameters
     * @param array<IntentHandlerInterface> $handlers All registered handlers
     *
     * @return array<int, array{name: string, handler: IntentHandlerInterface, score: int}>
     */
    public function classify(string $message, ExtractedParams $params, array $handlers): array
    {
        $message = mb_strtolower($message);
        $matches = [];

        foreach ($handlers as $handler) {
            $score = $this->scoreHandler($handler, $message, $params);

            if ($score > 0) {
                $matches[] = [
                    'name'    => $handler->name(),
                    'handler' => $handler,
                    'score'   => $score,
                ];
            }
        }

        // Sort by score (desc), then by priority (desc)
        usort($matches, function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            return $b['handler']->priority() <=> $a['handler']->priority();
        });

        // De-duplicate by domain: if multiple handlers from the same domain match,
        // keep only the highest-scoring one (prevents e.g. both attendance.summary
        // and attendance.compare firing for the same query).
        $byDomain = [];
        $result = [];

        foreach ($matches as $match) {
            $domain = $match['handler']->domain();

            if (!isset($byDomain[$domain])) {
                $byDomain[$domain] = true;
                $result[] = $match;
            }
        }

        // For compound queries, allow at most 3 intents
        return array_slice($result, 0, 3);
    }

    /**
     * Quick check: does any handler match this message?
     */
    public function hasMatch(string $message, ExtractedParams $params, array $handlers): bool
    {
        $message = mb_strtolower($message);

        foreach ($handlers as $handler) {
            if ($this->scoreHandler($handler, $message, $params) > 0) {
                return true;
            }
        }

        return false;
    }

    // =========================================================================
    // Scoring Logic
    // =========================================================================

    /**
     * Score how well a handler matches the given message.
     * Returns 0 if no match, higher scores = better match.
     *
     * Scoring system:
     *  - Each primary keyword match: +10 points
     *  - Each required context keyword match: +15 points (bonus for specificity)
     *  - Parameter context bonus: +5 per relevant parameter type
     *  - Comparison context: +10 if handler supports comparisons and params indicate comparison
     *
     * If requiredContext is non-empty and NONE match, score drops to 0.
     */
    private function scoreHandler(IntentHandlerInterface $handler, string $message, ExtractedParams $params): int
    {
        $score = 0;
        $primaryHits = 0;

        // 1. Check primary keywords
        foreach ($handler->keywords() as $keyword) {
            if ($this->keywordMatches($keyword, $message)) {
                $score += 10;
                $primaryHits++;
            }
        }

        // Must match at least one primary keyword
        if ($primaryHits === 0) {
            return 0;
        }

        // 2. Check required context keywords
        $requiredContext = $handler->requiredContext();

        if (!empty($requiredContext)) {
            $contextHits = 0;

            foreach ($requiredContext as $contextKeyword) {
                if ($this->keywordMatches($contextKeyword, $message)) {
                    $score += 15;
                    $contextHits++;
                }
            }

            // If required context is defined but NONE match, reject this handler
            if ($contextHits === 0) {
                return 0;
            }
        }

        // 3. Parameter context bonuses
        $handlerDomain = $handler->domain();

        if ($params->hasClasses() && in_array($handlerDomain, ['attendance', 'fees', 'students', 'exams'], true)) {
            $score += 5;
        }

        if ($params->hasStudents() && in_array($handlerDomain, ['attendance', 'fees', 'students', 'exams'], true)) {
            if (str_contains($handler->name(), 'student')) {
                $score += 50;
            } else {
                $score += 5;
            }
        } elseif (!$params->hasStudents() && str_contains($handler->name(), 'student')) {
            $score -= 100;
        }

        if ($params->hasSubjects() && $handlerDomain === 'exams') {
            $score += 5;
        }

        if ($params->isComparison && $params->hasClasses() && count($params->classes) >= 2) {
            $score += 10;
        }

        if ($params->hasLimit()) {
            $score += 3;
        }

        // 4. Priority weight (small contribution to break ties)
        $score += (int) ($handler->priority() / 10);

        return $score;
    }

    /**
     * Check if a keyword (word or regex pattern) matches the message.
     */
    private function keywordMatches(string $keyword, string $message): bool
    {
        // If the keyword looks like a regex (contains special chars), use it as-is
        if (str_contains($keyword, '(') || str_contains($keyword, '|') || str_contains($keyword, '\\')) {
            return (bool) preg_match('/' . $keyword . '/i', $message);
        }

        // Otherwise, do a word-boundary match
        $escaped = preg_quote($keyword, '/');

        return (bool) preg_match('/\b' . $escaped . '\b/i', $message);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

/**
 * Transforms raw query results into natural-language markdown responses.
 *
 * Each intent handler provides its own formatResponse() method. This class
 * acts as the final combiner — merging multiple intent results into one
 * coherent response, adding greeting/footer text, and handling empty states.
 */
class ResponseFormatter
{
    /**
     * Format one or more intent results into a single response string.
     *
     * @param array<int, array{name: string, handler: \App\Services\IntentEngine\Contracts\IntentHandlerInterface, score: int}> $intents
     * @param array<int, array<string, mixed>> $results  Raw results from each handler
     * @param ExtractedParams                  $params   The extracted parameters
     *
     * @return array{reply: string, mode: string, intents_matched: array<string>}
     */
    public function format(array $intents, array $results, ExtractedParams $params): array
    {
        $sections = [];

        foreach ($results as $i => $result) {
            if (!isset($intents[$i])) {
                continue;
            }

            $handler = $intents[$i]['handler'];

            try {
                $formatted = $handler->formatResponse($result, $params);

                if (!empty($formatted)) {
                    $sections[] = $formatted;
                }
            } catch (\Throwable $e) {
                $sections[] = "⚠️ Error processing **{$handler->name()}**: {$e->getMessage()}";
            }
        }

        if (empty($sections)) {
            return [
                'reply'           => $this->buildEmptyResponse(),
                'mode'            => 'intent',
                'intents_matched' => [],
            ];
        }

        $reply = implode("\n\n---\n\n", $sections);

        return [
            'reply'           => $reply,
            'mode'            => 'intent',
            'intents_matched' => array_map(fn(array $i) => $i['name'], $intents),
        ];
    }

    /**
     * Build the "I can help with…" response for unknown intents.
     *
     * @param array<string, array<array{name: string, description: string}>> $groupedIntents
     */
    public function buildUnknownIntentResponse(array $groupedIntents): string
    {
        $lines = [
            "🤔 I'm not sure I understood that query. Here's what I can help you with:\n",
        ];

        $domainEmojis = [
            'attendance' => '📋',
            'fees'       => '💰',
            'students'   => '🎓',
            'exams'      => '📝',
            'staff'      => '👨‍🏫',
            'general'    => '🏫',
            'transport'  => '🚌',
            'library'    => '📚',
        ];

        foreach ($groupedIntents as $domain => $intents) {
            $emoji = $domainEmojis[$domain] ?? '📌';
            $domainLabel = ucfirst($domain);
            $lines[] = "**{$emoji} {$domainLabel}**";

            foreach ($intents as $intent) {
                $lines[] = "  • {$intent['description']}";
            }

            $lines[] = '';
        }

        $lines[] = "💡 **Tip:** Try asking specific questions like:";
        $lines[] = "  • _\"Today's attendance\"_";
        $lines[] = "  • _\"How much fee collected this month?\"_";
        $lines[] = "  • _\"Top 5 students in class 10\"_";
        $lines[] = "  • _\"Fee defaulters in class 8\"_";

        return implode("\n", $lines);
    }

    /**
     * Build a response when all matched intents returned empty data.
     */
    private function buildEmptyResponse(): string
    {
        return "📭 No data found for your query. This could mean:\n"
            . "- No records exist for the specified criteria\n"
            . "- The date range has no data\n"
            . "- The class/student name wasn't recognized\n\n"
            . "💡 Try rephrasing or being more specific (e.g. _\"attendance for class 5 today\"_).";
    }
}

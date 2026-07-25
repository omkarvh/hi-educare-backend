<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Contracts;

use App\Models\User;
use App\Services\IntentEngine\ExtractedParams;

/**
 * Contract for all intent handlers.
 *
 * Each handler is a self-contained unit that can:
 *  1. Declare what keywords trigger it
 *  2. Execute the relevant database query
 *  3. Format the results into natural language
 *
 * Handlers are auto-discovered by IntentRegistry — drop a new class
 * implementing this interface into the Handlers directory and it works.
 */
interface IntentHandlerInterface
{
    /**
     * Unique dot-notated intent name, e.g. 'attendance.summary'.
     */
    public function name(): string;

    /**
     * Human-readable description shown in "I can help with…" responses.
     */
    public function description(): string;

    /**
     * Domain group: 'attendance', 'fees', 'students', 'exams', etc.
     */
    public function domain(): string;

    /**
     * Primary keywords that trigger this intent.
     * Each entry can be a single word or a regex pattern.
     *
     * @return array<int, string>
     */
    public function keywords(): array;

    /**
     * Optional secondary keywords that must ALSO be present for this intent.
     * Empty array means primary keywords alone are sufficient.
     *
     * @return array<int, string>
     */
    public function requiredContext(): array;

    /**
     * Priority when multiple intents match the same message.
     * Higher number = checked first.  Range: 0–100.
     */
    public function priority(): int;

    /**
     * Execute the database query and return raw associative results.
     *
     * @param ExtractedParams $params  Extracted parameters from the message
     * @param User            $user    The authenticated user
     * @param int             $schoolId Current school scope
     * @param string          $portal  'school' | 'parent' | 'teacher'
     *
     * @return array<string, mixed> Raw query results
     */
    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array;

    /**
     * Format raw results into a natural-language markdown string.
     *
     * @param array<string, mixed> $data   Raw results from execute()
     * @param ExtractedParams      $params The extracted parameters (for context)
     *
     * @return string Formatted markdown response
     */
    public function formatResponse(array $data, ExtractedParams $params): string;
}

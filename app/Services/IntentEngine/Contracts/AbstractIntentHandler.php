<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Contracts;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\User;
use App\Services\IntentEngine\ExtractedParams;

/**
 * Base class for intent handlers — provides shared helper methods.
 *
 * Extend this class instead of implementing IntentHandlerInterface directly
 * to get access to common utilities (formatting, school lookup, access control).
 */
abstract class AbstractIntentHandler implements IntentHandlerInterface
{
    // =========================================================================
    // Defaults — override in subclasses as needed
    // =========================================================================

    public function requiredContext(): array
    {
        return [];
    }

    public function priority(): int
    {
        return 50;
    }

    // =========================================================================
    // School & Session Helpers
    // =========================================================================

    protected function getSchool(int $schoolId): School
    {
        return School::findOrFail($schoolId);
    }

    protected function getCurrentSession(int $schoolId): ?AcademicSession
    {
        return AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->first();
    }

    // =========================================================================
    // Access Control
    // =========================================================================

    /**
     * Resolve the student ID(s) a parent user is allowed to see.
     *
     * Security: an explicitly selected `student_id` (from request or session)
     * is honoured ONLY if it belongs to this parent's own children. The set of
     * legitimate children mirrors HandlesStudentSession — linked by guardian/
     * parent email or the student's own user account — and is the same gate
     * SwitchChildController enforces. A forged `student_id` for another family's
     * child is ignored, falling back to this parent's own children.
     *
     * @return array<int> Student IDs accessible by this parent
     */
    protected function resolveParentStudentIds(User $user, int $schoolId): array
    {
        // The students this parent/student is actually allowed to see.
        // Prefer the session list populated at login; recompute if absent.
        $allowedIds = array_map('intval', (array) session('children_ids', []));

        if (empty($allowedIds)) {
            $allowedIds = \App\Models\Student::where('school_id', $schoolId)
                ->where(function ($q) use ($user) {
                    $q->where('guardian_email', $user->email)
                        ->orWhere('parent_email', $user->email)
                        ->orWhere('user_id', $user->id);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->toArray();
        }

        if (empty($allowedIds)) {
            return [];
        }

        // Honour an explicitly selected child only if it is one of theirs.
        $requestedId = request('student_id') ?? session('active_student_id');

        if ($requestedId !== null && in_array((int) $requestedId, $allowedIds, true)) {
            return [(int) $requestedId];
        }

        // Otherwise default to this parent's own children.
        return $allowedIds;
    }

    /**
     * Check if the current portal is a parent portal.
     */
    protected function isParentPortal(string $portal): bool
    {
        return $portal === 'parent';
    }

    // =========================================================================
    // Number Formatting
    // =========================================================================

    protected function formatNumber(float|int $value): string
    {
        return number_format((float) $value, 0);
    }

    protected function formatDecimal(float|int $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals);
    }

    protected function formatPercentage(float|int $value): string
    {
        return number_format((float) $value, 1) . '%';
    }

    protected function formatCurrency(float|int $value, School $school): string
    {
        $symbol = $school->currency_symbol ?? '₹';

        return $symbol . number_format((float) $value, 2);
    }

    // =========================================================================
    // Markdown Output Helpers
    // =========================================================================

    /**
     * Build a markdown table from headers and rows.
     *
     * @param array<string>        $headers Column headers
     * @param array<array<string>> $rows    Rows of values (same order as headers)
     */
    protected function buildMarkdownTable(array $headers, array $rows): string
    {
        if (empty($rows)) {
            return '_No data available._';
        }

        $lines = [];

        // Header row
        $lines[] = '| ' . implode(' | ', $headers) . ' |';

        // Separator
        $separators = array_map(fn() => '---', $headers);
        $lines[] = '| ' . implode(' | ', $separators) . ' |';

        // Data rows
        foreach ($rows as $row) {
            $lines[] = '| ' . implode(' | ', $row) . ' |';
        }

        return implode("\n", $lines);
    }

    /**
     * Build a numbered/ranked list.
     *
     * @param array<string> $items  List items (already formatted strings)
     * @param string        $emoji  Emoji prefix for the section header
     * @param string        $title  Section title
     */
    protected function buildRankedList(array $items, string $emoji = '📊', string $title = ''): string
    {
        if (empty($items)) {
            return '_No data available._';
        }

        $lines = [];
        if ($title !== '') {
            $lines[] = "{$emoji} **{$title}:**";
        }

        foreach ($items as $i => $item) {
            $rank = $i + 1;
            $lines[] = "{$rank}. {$item}";
        }

        return implode("\n", $lines);
    }

    /**
     * Build a simple key-value summary block.
     *
     * @param array<string, string|int|float> $data Key-value pairs
     * @param string                          $emoji Section emoji
     * @param string                          $title Section title
     */
    protected function buildSummaryBlock(array $data, string $emoji = '📋', string $title = ''): string
    {
        $lines = [];
        if ($title !== '') {
            $lines[] = "{$emoji} **{$title}**\n";
        }

        foreach ($data as $key => $value) {
            $label = ucwords(str_replace('_', ' ', $key));
            $lines[] = "- **{$label}:** {$value}";
        }

        return implode("\n", $lines);
    }

    /**
     * Build a comparison block (2 columns side by side).
     *
     * @param string                          $labelA Name of first column
     * @param string                          $labelB Name of second column
     * @param array<string, array{mixed, mixed}> $metrics Key → [valueA, valueB]
     */
    protected function buildComparisonTable(string $labelA, string $labelB, array $metrics): string
    {
        $headers = ['Metric', $labelA, $labelB];
        $rows = [];

        foreach ($metrics as $metric => $values) {
            $rows[] = [
                ucwords(str_replace('_', ' ', $metric)),
                (string) $values[0],
                (string) $values[1],
            ];
        }

        return $this->buildMarkdownTable($headers, $rows);
    }
}

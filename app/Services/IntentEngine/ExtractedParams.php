<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

/**
 * Data Transfer Object carrying all parameters extracted from the user's message.
 * Flows through the entire IntentEngine pipeline.
 */
final class ExtractedParams
{
    /**
     * Matched school classes.
     *
     * @var array<int, array{id: int, name: string}>
     */
    public array $classes = [];

    /**
     * Matched sections.
     *
     * @var array<int, array{id: int, name: string}>
     */
    public array $sections = [];

    /**
     * Matched students (fuzzy name search).
     *
     * @var array<int, array{id: int, name: string}>
     */
    public array $students = [];

    /**
     * Matched subjects.
     *
     * @var array<int, array{id: int, name: string}>
     */
    public array $subjects = [];

    /**
     * Matched staff members.
     *
     * @var array<int, array{id: int, name: string}>
     */
    public array $staff = [];

    /**
     * Parsed date range from temporal keywords.
     */
    public ?DateRange $dateRange = null;

    /**
     * Numeric limit extracted (e.g. "top 5" → 5).
     */
    public ?int $limit = null;

    /**
     * Sort direction: 'asc' for lowest/worst, 'desc' for highest/best.
     */
    public string $sortDirection = 'desc';

    /**
     * Whether the query is a comparison between 2+ entities.
     */
    public bool $isComparison = false;

    /**
     * The original raw user message.
     */
    public string $rawMessage = '';

    // =========================================================================
    // Convenience Accessors
    // =========================================================================

    public function hasClasses(): bool
    {
        return count($this->classes) > 0;
    }

    public function hasStudents(): bool
    {
        return count($this->students) > 0;
    }

    public function hasSubjects(): bool
    {
        return count($this->subjects) > 0;
    }

    public function hasStaff(): bool
    {
        return count($this->staff) > 0;
    }

    public function hasDateRange(): bool
    {
        return $this->dateRange !== null;
    }

    public function hasLimit(): bool
    {
        return $this->limit !== null && $this->limit > 0;
    }

    /**
     * Get the effective limit with a sensible default.
     */
    public function getEffectiveLimit(int $default = 10): int
    {
        return $this->limit ?? $default;
    }

    /**
     * Get the effective date range, falling back to today if none specified.
     */
    public function getEffectiveDateRange(): DateRange
    {
        return $this->dateRange ?? DateRange::today();
    }

    /**
     * Get class IDs as a flat array.
     *
     * @return array<int>
     */
    public function classIds(): array
    {
        return array_column($this->classes, 'id');
    }

    /**
     * Get student IDs as a flat array.
     *
     * @return array<int>
     */
    public function studentIds(): array
    {
        return array_column($this->students, 'id');
    }

    /**
     * Get subject IDs as a flat array.
     *
     * @return array<int>
     */
    public function subjectIds(): array
    {
        return array_column($this->subjects, 'id');
    }
}

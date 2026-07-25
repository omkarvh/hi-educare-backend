<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Extracts structured parameters from a raw user message.
 *
 * Uses a combination of regex patterns and database lookups to identify:
 *  - Class names, section names
 *  - Student names, staff names
 *  - Subject names
 *  - Date ranges (today, this week, last month, specific months, etc.)
 *  - Numeric limits (top 5, lowest 10)
 *  - Sort direction (top/highest vs lowest/worst)
 *  - Comparison intent (compare, vs, versus)
 */
class ParameterExtractor
{
    /**
     * Extract all parameters from the given message.
     */
    public function extract(string $message, int $schoolId): ExtractedParams
    {
        $params = new ExtractedParams();
        $params->rawMessage = $message;
        $lower = mb_strtolower($message);

        // Order matters: simpler extractions first, then DB lookups
        $params->dateRange = $this->extractDateRange($lower);
        $params->limit = $this->extractLimit($lower);
        $params->sortDirection = $this->extractSortDirection($lower);
        $params->isComparison = $this->detectComparison($lower);
        $params->classes = $this->extractClassNames($lower, $schoolId);
        $params->sections = $this->extractSectionNames($lower, $schoolId);
        // Name extraction works on the ORIGINAL message (real casing preserved)
        $params->students = $this->extractStudentNames($message, $schoolId);
        $params->subjects = $this->extractSubjectNames($lower, $schoolId);
        $params->staff = $this->extractStaffNames($message, $schoolId);

        return $params;
    }

    // =========================================================================
    // Date Range Extraction
    // =========================================================================

    private function extractDateRange(string $message): ?DateRange
    {
        // "today" / "aaj" (Hindi)
        if (preg_match('/\b(today|aaj)\b/i', $message)) {
            return DateRange::today();
        }

        // "yesterday" / "kal"
        if (preg_match('/\b(yesterday|kal)\b/i', $message)) {
            $date = Carbon::yesterday();

            return new DateRange($date->startOfDay(), $date->copy()->endOfDay(), 'Yesterday');
        }

        // "this week" / "is hafte"
        if (preg_match('/\b(this\s+week|is\s+hafte|current\s+week)\b/i', $message)) {
            return DateRange::thisWeek();
        }

        // "last week" / "pichle hafte"
        if (preg_match('/\b(last\s+week|pichle?\s+hafte?)\b/i', $message)) {
            $start = Carbon::now()->subWeek()->startOfWeek();
            $end = Carbon::now()->subWeek()->endOfWeek();

            return new DateRange($start, $end, 'Last Week');
        }

        // "this month" / "is mahine"
        if (preg_match('/\b(this\s+month|is\s+mahine?|current\s+month)\b/i', $message)) {
            return DateRange::thisMonth();
        }

        // "last month" / "pichle mahine"
        if (preg_match('/\b(last\s+month|pichle?\s+mahine?|previous\s+month)\b/i', $message)) {
            return DateRange::lastMonth();
        }

        // "last N days"
        if (preg_match('/\blast\s+(\d{1,3})\s+days?\b/i', $message, $m)) {
            return DateRange::lastNDays((int) $m[1]);
        }

        // "this year" / "is saal"
        if (preg_match('/\b(this\s+year|is\s+saal|current\s+year)\b/i', $message)) {
            return DateRange::thisYear();
        }

        // Named month: "january", "february 2025", "june"
        if (preg_match('/\b(january|february|march|april|may|june|july|august|september|october|november|december)(?:\s+(\d{4}))?\b/i', $message, $m)) {
            $monthName = ucfirst($m[1]);
            $year = isset($m[2]) ? (int) $m[2] : Carbon::now()->year;

            try {
                $date = Carbon::createFromFormat('F Y', "{$monthName} {$year}");
                $start = $date->copy()->startOfMonth();
                $end = $date->copy()->endOfMonth();

                return new DateRange($start, $end, "{$monthName} {$year}");
            } catch (\Exception) {
                // Ignore parsing failures
            }
        }

        // Specific date: "5 june", "05/06/2025", "2025-06-05"
        if (preg_match('/\b(\d{1,2})\s+(january|february|march|april|may|june|july|august|september|october|november|december)(?:\s+(\d{4}))?\b/i', $message, $m)) {
            $day = (int) $m[1];
            $monthName = ucfirst($m[2]);
            $year = isset($m[3]) ? (int) $m[3] : Carbon::now()->year;

            try {
                $date = Carbon::createFromFormat('j F Y', "{$day} {$monthName} {$year}");

                return new DateRange($date->startOfDay(), $date->copy()->endOfDay(), $date->format('d M Y'));
            } catch (\Exception) {
                // Ignore
            }
        }

        return null;
    }

    // =========================================================================
    // Numeric Limit Extraction
    // =========================================================================

    private function extractLimit(string $message): ?int
    {
        // "top 5", "lowest 10", "first 3", "last 5", "show 20"
        if (preg_match('/\b(?:top|lowest|bottom|first|last|show|list|best|worst)\s+(\d{1,3})\b/i', $message, $m)) {
            $limit = (int) $m[1];

            return ($limit > 0 && $limit <= 100) ? $limit : null;
        }

        // "5 students", "10 defaulters", "3 toppers"
        if (preg_match('/\b(\d{1,3})\s+(?:students?|teachers?|staff|defaulters?|toppers?|performers?|absentees?)\b/i', $message, $m)) {
            $limit = (int) $m[1];

            return ($limit > 0 && $limit <= 100) ? $limit : null;
        }

        return null;
    }

    // =========================================================================
    // Sort Direction
    // =========================================================================

    private function extractSortDirection(string $message): string
    {
        // Ascending triggers (lowest first)
        if (preg_match('/\b(lowest|worst|bottom|least|minimum|failing|poor|weak)\b/i', $message)) {
            return 'asc';
        }

        // Default is descending (highest first)
        return 'desc';
    }

    // =========================================================================
    // Comparison Detection
    // =========================================================================

    private function detectComparison(string $message): bool
    {
        return (bool) preg_match('/\b(compare|comparison|vs\.?|versus|between|difference|differ)\b/i', $message);
    }

    // =========================================================================
    // Entity Extraction (DB-backed)
    // =========================================================================

    /**
     * Extract class names by matching against the school_classes table.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractClassNames(string $message, int $schoolId): array
    {
        $classes = SchoolClass::where('school_id', $schoolId)
            ->pluck('name', 'id');

        $matched = [];

        $romanToArabic = [
            'I' => '1', 'II' => '2', 'III' => '3', 'IV' => '4',
            'V' => '5', 'VI' => '6', 'VII' => '7', 'VIII' => '8',
            'IX' => '9', 'X' => '10', 'XI' => '11', 'XII' => '12'
        ];
        $arabicToRoman = array_flip($romanToArabic);

        foreach ($classes as $id => $name) {
            // Build flexible patterns: "class 1A", "1A", "Class I", "class-1", etc.
            $escapedName = preg_quote($name, '/');

            // Try exact class name match
            if (preg_match('/\b' . $escapedName . '\b/i', $message)) {
                $matched[] = ['id' => $id, 'name' => $name];
                continue;
            }

            // Try "class X" pattern where X is the name
            $shortName = trim(preg_replace('/^class\s*/i', '', $name));
            $escapedShort = preg_quote($shortName, '/');

            if ($escapedShort !== '') {
                // Regular short match
                if (preg_match('/\bclass\s*' . $escapedShort . '\b/i', $message)) {
                    $matched[] = ['id' => $id, 'name' => $name];
                    continue;
                }

                // Check alias (Roman -> Arabic or Arabic -> Roman)
                $alias = null;
                $upperShort = strtoupper($shortName);
                if (isset($romanToArabic[$upperShort])) {
                    $alias = $romanToArabic[$upperShort];
                } elseif (isset($arabicToRoman[$upperShort])) {
                    $alias = $arabicToRoman[$upperShort];
                }

                if ($alias !== null) {
                    $escapedAlias = preg_quote($alias, '/');
                    if (preg_match('/\bclass\s*' . $escapedAlias . '\b/i', $message)) {
                        $matched[] = ['id' => $id, 'name' => $name];
                        continue;
                    }
                }
            }
        }

        return $matched;
    }

    /**
     * Extract section names from the message.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractSectionNames(string $message, int $schoolId): array
    {
        $sections = Section::whereHas('schoolClass', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->pluck('name', 'id');

        $matched = [];

        foreach ($sections as $id => $name) {
            $escaped = preg_quote($name, '/');

            if (preg_match('/\bsection\s+' . $escaped . '\b/i', $message)) {
                $matched[] = ['id' => $id, 'name' => $name];
            }
        }

        return $matched;
    }

    /**
     * Fuzzy-match student names against the database.
     *
     * Candidate names are pulled from possessives ("Rahul's") and from text
     * following trigger words ("student/of/for/about/named/is/show/find/get").
     * Matching is case-insensitive so it works on typical lowercase input, and
     * candidates made up entirely of domain stop-words (e.g. "attendance today")
     * are discarded before any database lookup.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractStudentNames(string $message, int $schoolId): array
    {
        $namePatterns = [];

        // Possessive: "rahul's", "Priya's"
        if (preg_match_all("/\b([\p{L}]+(?:\s+[\p{L}]+)?)'s\b/iu", $message, $m)) {
            $namePatterns = array_merge($namePatterns, $m[1]);
        }

        // After trigger keywords: "student rahul kumar", "of amit", "is atharv"
        if (preg_match_all('/\b(?:student|of|for|about|named?|is|show|find|get)\s+([\p{L}]+(?:\s+[\p{L}]+)?)\b/iu', $message, $m)) {
            $namePatterns = array_merge($namePatterns, $m[1]);
        }

        if (empty($namePatterns)) {
            return [];
        }

        $matched = [];

        foreach ($namePatterns as $nameQuery) {
            $nameQuery = trim($nameQuery);
            if (Str::length($nameQuery) < 3 || $this->isStopPhrase($nameQuery)) {
                continue;
            }

            $students = Student::where('school_id', $schoolId)
                ->where('status', 'active')
                ->where(function ($q) use ($nameQuery) {
                    $q->where('first_name', 'LIKE', "%{$nameQuery}%")
                        ->orWhere('last_name', 'LIKE', "%{$nameQuery}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$nameQuery}%"]);
                })
                ->limit(3)
                ->get(['id', 'first_name', 'last_name']);

            foreach ($students as $s) {
                $matched[] = ['id' => $s->id, 'name' => trim("{$s->first_name} {$s->last_name}")];
            }
        }

        // De-duplicate by id
        $unique = [];
        $seenIds = [];
        foreach ($matched as $item) {
            if (!in_array($item['id'], $seenIds, true)) {
                $unique[] = $item;
                $seenIds[] = $item['id'];
            }
        }

        return $unique;
    }

    /**
     * Match subject names against the database.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractSubjectNames(string $message, int $schoolId): array
    {
        $subjects = Subject::where('school_id', $schoolId)
            ->pluck('name', 'id');

        $matched = [];

        foreach ($subjects as $id => $name) {
            $escaped = preg_quote(mb_strtolower($name), '/');

            if (preg_match('/\b' . $escaped . '\b/i', $message)) {
                $matched[] = ['id' => $id, 'name' => $name];
            }
        }

        return $matched;
    }

    /**
     * Match staff member names.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractStaffNames(string $message, int $schoolId): array
    {
        // Look for "Mr./Mrs./Ms./Dr. Name" patterns
        if (!preg_match_all('/\b(?:mr\.?|mrs\.?|ms\.?|dr\.?|sir|madam)\s+([\p{L}]+(?:\s+[\p{L}]+)?)\b/iu', $message, $matches)) {
            return [];
        }

        $matched = [];

        foreach ($matches[1] as $nameQuery) {
            $nameQuery = trim($nameQuery);
            if (Str::length($nameQuery) < 3 || $this->isStopPhrase($nameQuery)) {
                continue;
            }

            $staffMembers = Staff::where('school_id', $schoolId)
                ->where(function ($q) use ($nameQuery) {
                    $q->where('first_name', 'LIKE', "%{$nameQuery}%")
                        ->orWhere('last_name', 'LIKE', "%{$nameQuery}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$nameQuery}%"]);
                })
                ->limit(3)
                ->get(['id', 'first_name', 'last_name']);

            foreach ($staffMembers as $s) {
                $matched[] = ['id' => $s->id, 'name' => trim("{$s->first_name} {$s->last_name}")];
            }
        }

        return $matched;
    }

    /**
     * Domain words that should never be treated as a person's name, even when
     * they follow a trigger keyword (e.g. "show attendance", "for class").
     */
    private const NAME_STOPWORDS = [
        'attendance', 'present', 'absent', 'late', 'leave', 'hajri', 'haazri',
        'fee', 'fees', 'due', 'dues', 'payment', 'payments', 'paid', 'pending',
        'outstanding', 'collection', 'collected', 'defaulter', 'defaulters',
        'student', 'students', 'teacher', 'teachers', 'staff', 'parent', 'parents',
        'class', 'classes', 'section', 'sections', 'subject', 'subjects',
        'exam', 'exams', 'result', 'results', 'mark', 'marks', 'score', 'scores',
        'topper', 'toppers', 'rank', 'ranking', 'admission', 'admissions',
        'today', 'yesterday', 'tomorrow', 'week', 'month', 'year', 'day', 'days',
        'holiday', 'holidays', 'event', 'events', 'calendar', 'notice', 'notices',
        'announcement', 'announcements', 'library', 'book', 'books', 'transport',
        'route', 'routes', 'bus', 'top', 'lowest', 'bottom', 'highest', 'best',
        'worst', 'total', 'all', 'school', 'summary', 'report', 'reports',
        'name', 'status', 'detail', 'details', 'list', 'this', 'last', 'next',
        'the', 'me', 'my', 'his', 'her', 'their', 'who', 'what', 'when', 'where',
        'how', 'many', 'much', 'number', 'count', 'stats', 'info', 'information',
    ];

    /**
     * True if every word in the candidate phrase is a domain stop-word, meaning
     * it is not a real person's name and should not trigger a DB lookup.
     */
    private function isStopPhrase(string $phrase): bool
    {
        $words = preg_split('/\s+/', mb_strtolower(trim($phrase))) ?: [];

        foreach ($words as $word) {
            if ($word !== '' && !in_array($word, self::NAME_STOPWORDS, true)) {
                return false; // at least one word could be a real name
            }
        }

        return true; // all words are stop-words → not a name
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FaceVector;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FaceMatchService
{
    /**
     * Euclidean distance threshold for a positive match.
     * Lower = stricter. 0.6 is the standard for face-api.js 128-d vectors.
     * Recommended range: 0.45 (very strict) to 0.65 (lenient).
     */
    private const MATCH_THRESHOLD = 0.6;

    /**
     * Maximum number of face login attempts per IP per minute.
     */
    private const RATE_LIMIT_PER_MINUTE = 10;

    /**
     * Find the best matching user for a given face vector within a school.
     *
     * @param array<int, float> $probeVector The 128-d face descriptor from the client
     * @param int $schoolId School to search within
     * @return array{user_id: int, distance: float, confidence: float}|null
     */
    public function findMatch(array $probeVector, int $schoolId): ?array
    {
        $enrolledVectors = FaceVector::active()
            ->forSchool($schoolId)
            ->select(['id', 'user_id', 'vector'])
            ->get();

        if ($enrolledVectors->isEmpty()) {
            return null;
        }

        $bestMatch = null;
        $bestDistance = PHP_FLOAT_MAX;

        foreach ($enrolledVectors as $enrolled) {
            /** @var array<int, float> $storedVector */
            $storedVector = $enrolled->vector;

            if (!is_array($storedVector) || count($storedVector) !== count($probeVector)) {
                Log::warning('FaceMatch: Vector dimension mismatch', [
                    'face_vector_id' => $enrolled->id,
                    'expected'       => count($probeVector),
                    'got'            => is_array($storedVector) ? count($storedVector) : 'non-array',
                ]);
                continue;
            }

            $distance = $this->euclideanDistance($probeVector, $storedVector);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestMatch = $enrolled;
            }
        }

        if ($bestMatch !== null && $bestDistance < self::MATCH_THRESHOLD) {
            return [
                'user_id'    => $bestMatch->user_id,
                'distance'   => round($bestDistance, 4),
                'confidence' => round(1 - $bestDistance, 4),
            ];
        }

        return null;
    }

    /**
     * Find the top-K closest enrolled faces to a probe vector within a school.
     *
     * Unlike findMatch() (which returns a single hard 1:1 answer for face-login),
     * this returns a ranked candidate list for human-in-the-loop identification:
     * every candidate carries its distance/confidence and an `is_match` flag
     * indicating whether it clears the MATCH_THRESHOLD. The caller shows the list
     * and lets a person confirm — it must never auto-act on the top hit.
     *
     * @param array<int, float> $probeVector The 128-d face descriptor from the client
     * @param int $schoolId School to search within
     * @param int $topK Maximum candidates to return
     * @return list<array{user_id: int, distance: float, confidence: float, is_match: bool}>
     */
    public function findMatches(array $probeVector, int $schoolId, int $topK = 5): array
    {
        $enrolledVectors = FaceVector::active()
            ->forSchool($schoolId)
            ->select(['id', 'user_id', 'vector'])
            ->get();

        $scored = [];

        foreach ($enrolledVectors as $enrolled) {
            /** @var array<int, float> $storedVector */
            $storedVector = $enrolled->vector;

            if (!is_array($storedVector) || count($storedVector) !== count($probeVector)) {
                continue;
            }

            $distance = $this->euclideanDistance($probeVector, $storedVector);

            $scored[] = [
                'user_id'    => (int) $enrolled->user_id,
                'distance'   => round($distance, 4),
                'confidence' => round(max(0.0, 1 - $distance), 4),
                'is_match'   => $distance < self::MATCH_THRESHOLD,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $a['distance'] <=> $b['distance']);

        return array_slice($scored, 0, max(1, $topK));
    }

    /**
     * Find the best match across ALL schools (fallback when no school_code provided).
     * Searches active parent/student users only to limit scope.
     *
     * @param array<int, float> $probeVector
     * @return array{user_id: int, school_id: int, distance: float, confidence: float}|null
     */
    public function findMatchGlobal(array $probeVector): ?array
    {
        $enrolledVectors = FaceVector::active()
            ->select(['id', 'user_id', 'school_id', 'vector'])
            ->whereHas('user', function ($query) {
                $query->whereIn('user_type', ['parent', 'student']);
            })
            ->get();

        if ($enrolledVectors->isEmpty()) {
            return null;
        }

        $bestMatch = null;
        $bestDistance = PHP_FLOAT_MAX;

        foreach ($enrolledVectors as $enrolled) {
            /** @var array<int, float> $storedVector */
            $storedVector = $enrolled->vector;

            if (!is_array($storedVector) || count($storedVector) !== count($probeVector)) {
                continue;
            }

            $distance = $this->euclideanDistance($probeVector, $storedVector);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestMatch = $enrolled;
            }
        }

        if ($bestMatch !== null && $bestDistance < self::MATCH_THRESHOLD) {
            return [
                'user_id'    => $bestMatch->user_id,
                'school_id'  => $bestMatch->school_id,
                'distance'   => round($bestDistance, 4),
                'confidence' => round(1 - $bestDistance, 4),
            ];
        }

        return null;
    }

    /**
     * Check rate limit for face login attempts.
     *
     * @param string $ip Client IP address
     * @return bool True if rate limit exceeded
     */
    public function isRateLimited(string $ip): bool
    {
        $key = "face_login_attempts:{$ip}";
        $attempts = (int) Cache::get($key, 0);

        if ($attempts >= self::RATE_LIMIT_PER_MINUTE) {
            return true;
        }

        Cache::put($key, $attempts + 1, now()->addMinute());

        return false;
    }

    /**
     * Validate that the probe vector has the correct format.
     *
     * @param mixed $vector
     * @return array{valid: bool, error?: string}
     */
    public function validateVector(mixed $vector): array
    {
        if (!is_array($vector)) {
            return ['valid' => false, 'error' => 'Face vector must be an array.'];
        }

        if (count($vector) !== 128) {
            return ['valid' => false, 'error' => 'Face vector must have exactly 128 dimensions. Got ' . count($vector) . '.'];
        }

        foreach ($vector as $i => $value) {
            if (!is_numeric($value)) {
                return ['valid' => false, 'error' => "Face vector element at index {$i} is not numeric."];
            }
        }

        return ['valid' => true];
    }

    /**
     * Euclidean distance between two N-dimensional vectors.
     *
     * Performance: ~50μs per comparison.
     * 10,000 comparisons ≈ 500ms on shared hosting.
     *
     * @param array<int, float> $a
     * @param array<int, float> $b
     * @return float
     */
    private function euclideanDistance(array $a, array $b): float
    {
        $sum = 0.0;
        $len = min(count($a), count($b));

        for ($i = 0; $i < $len; $i++) {
            $diff = (float) $a[$i] - (float) $b[$i];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }
}

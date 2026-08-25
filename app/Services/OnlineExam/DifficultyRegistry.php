<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\School;
use Illuminate\Support\Facades\Auth;

/**
 * The single source of truth for the difficulty band set.
 *
 * Difficulty is not a label in this module — it drives paper blueprints, the
 * auto-marks weight, the adaptive practice ladder and the per-band result
 * breakdown. All of that has to survive a school deciding it wants five bands
 * instead of three, so the band set is data (config + a per-school override in
 * `schools.online_exam_config`), never a PHP enum or a hard-coded array.
 *
 * Rule: no code outside this class may write the strings 'easy' / 'medium' /
 * 'hard'. Ask for `keys()`, `default()`, `ordinal()`, `weight()`, `next()`.
 */
class DifficultyRegistry
{
    /** @var array<int, array<string, array<string, mixed>>> memoized per school id */
    private array $cache = [];

    /**
     * The resolved band set for a school, ordered by ordinal.
     *
     * @return array<string, array<string, mixed>>
     */
    public function levels(?int $schoolId = null): array
    {
        $schoolId ??= Auth::user()?->school_id;
        $key = (int) ($schoolId ?? 0);

        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $levels = (array) config('online_exam.difficulty_levels', []);

        if ($schoolId) {
            $override = $this->schoolOverride($schoolId);
            if ($override !== []) {
                // A school that defines its own set REPLACES the default rather
                // than merging into it — merging a 5-band set over a 3-band one
                // leaves orphan bands nothing can reach.
                $levels = $override;
            }
        }

        $levels = array_filter($levels, static fn ($l) => is_array($l) && isset($l['ordinal']));
        uasort($levels, static fn ($a, $b) => $a['ordinal'] <=> $b['ordinal']);

        return $this->cache[$key] = $levels;
    }

    /** @return array<int, string> */
    public function keys(?int $schoolId = null): array
    {
        return array_keys($this->levels($schoolId));
    }

    public function has(?string $key, ?int $schoolId = null): bool
    {
        return $key !== null && array_key_exists($key, $this->levels($schoolId));
    }

    /**
     * The band a question falls back to when none is set — the middle rung, so
     * the adaptive ladder has room to move in both directions from the start.
     */
    public function default(?int $schoolId = null): string
    {
        $keys = $this->keys($schoolId);

        if ($keys === []) {
            return 'medium';
        }

        return $keys[intdiv(count($keys) - 1, 2)];
    }

    /** Coerce any incoming value to a band that actually exists. */
    public function normalize(?string $key, ?int $schoolId = null): string
    {
        return $this->has($key, $schoolId) ? $key : $this->default($schoolId);
    }

    public function label(?string $key, ?int $schoolId = null): string
    {
        $key = $this->normalize($key, $schoolId);

        return (string) ($this->levels($schoolId)[$key]['label'] ?? ucfirst($key));
    }

    public function ordinal(?string $key, ?int $schoolId = null): int
    {
        $key = $this->normalize($key, $schoolId);

        return (int) ($this->levels($schoolId)[$key]['ordinal'] ?? 1);
    }

    /** The multiplier applied to base marks when marks_mode = auto. */
    public function weight(?string $key, ?int $schoolId = null): float
    {
        $key = $this->normalize($key, $schoolId);

        return (float) ($this->levels($schoolId)[$key]['weight'] ?? 1.0);
    }

    public function color(?string $key, ?int $schoolId = null): string
    {
        $key = $this->normalize($key, $schoolId);

        return (string) ($this->levels($schoolId)[$key]['color'] ?? 'slate');
    }

    /**
     * One rung up the ladder, or the same band when already at the top.
     * Used by AdaptivePracticeService (P4).
     */
    public function next(?string $key, ?int $schoolId = null): string
    {
        return $this->step($key, 1, $schoolId);
    }

    /** One rung down the ladder, or the same band when already at the bottom. */
    public function previous(?string $key, ?int $schoolId = null): string
    {
        return $this->step($key, -1, $schoolId);
    }

    private function step(?string $key, int $delta, ?int $schoolId): string
    {
        $keys = $this->keys($schoolId);
        $index = array_search($this->normalize($key, $schoolId), $keys, true);

        if ($index === false) {
            return $this->default($schoolId);
        }

        $target = min(count($keys) - 1, max(0, $index + $delta));

        return $keys[$target];
    }

    /**
     * Options for a <select>, in ladder order.
     *
     * @return array<string, string>
     */
    public function options(?int $schoolId = null): array
    {
        $out = [];
        foreach ($this->levels($schoolId) as $key => $level) {
            $out[$key] = (string) ($level['label'] ?? ucfirst($key));
        }

        return $out;
    }

    /** Drop the memo — call after a school edits its band set. */
    public function forget(?int $schoolId = null): void
    {
        if ($schoolId === null) {
            $this->cache = [];

            return;
        }

        unset($this->cache[(int) $schoolId]);
    }

    /** @return array<string, array<string, mixed>> */
    private function schoolOverride(int $schoolId): array
    {
        // withoutGlobalScopes: this may be called from a queued job or a
        // superadmin context where the SchoolScope would hide the row.
        $config = School::withoutGlobalScopes()
            ->whereKey($schoolId)
            ->value('online_exam_config');

        if (is_string($config)) {
            $config = json_decode($config, true);
        }

        $levels = is_array($config) ? ($config['difficulty_levels'] ?? []) : [];

        return is_array($levels) ? $levels : [];
    }
}

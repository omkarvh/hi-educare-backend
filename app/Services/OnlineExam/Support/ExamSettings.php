<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Support;

use App\Models\OnlineExam;

/**
 * Typed reader over `online_exams.settings`.
 *
 * The settings live in one JSON column rather than twenty columns because none
 * of them are ever queried across rows — they are only ever read for the paper
 * in hand. That is cheap and flexible, but it means every caller would
 * otherwise be writing `($exam->settings ?? [])['shuffle_options'] ?? false`
 * and inventing its own default. This class is where those defaults live, once.
 */
final class ExamSettings
{
    /** @param array<string, mixed> $values */
    private function __construct(private readonly array $values)
    {
    }

    public static function for(OnlineExam $exam): self
    {
        return new self(is_array($exam->settings) ? $exam->settings : []);
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        return new self($values);
    }

    // ── delivery ────────────────────────────────────────────────────────────

    public function shuffleQuestions(): bool
    {
        return $this->bool('shuffle_questions', false);
    }

    public function shuffleOptions(): bool
    {
        return $this->bool('shuffle_options', false);
    }

    /** 'free' lets a student move between sections; 'locked' does not. */
    public function sectionNavigation(): string
    {
        return $this->string('section_navigation', 'free');
    }

    public function sectionNavigationLocked(): bool
    {
        return $this->sectionNavigation() === 'locked';
    }

    public function questionListView(): bool
    {
        return $this->bool('question_list_view', true);
    }

    public function disableFinishButton(): bool
    {
        return $this->bool('disable_finish_button', false);
    }

    // ── attempts ────────────────────────────────────────────────────────────

    public function restrictAttempts(): bool
    {
        return $this->bool('restrict_attempts', true);
    }

    public function maxAttempts(): ?int
    {
        if (!$this->restrictAttempts()) {
            return null;
        }

        $value = $this->values['max_attempts'] ?? config('online_exam.attempts.default_max_attempts', 1);

        return $value === null ? null : max(1, (int) $value);
    }

    // ── marking ─────────────────────────────────────────────────────────────

    /**
     * 'auto' derives each question's marks from its difficulty weight;
     * 'manual' uses the marks stored on the question or the paper row.
     */
    public function marksMode(): string
    {
        return $this->string('marks_mode', 'manual');
    }

    public function marksAuto(): bool
    {
        return $this->marksMode() === 'auto';
    }

    /** The multiplicand for auto marks: base × the band's weight. */
    public function baseMarks(): float
    {
        return max(0.0, (float) ($this->values['base_marks'] ?? 1));
    }

    public function durationMode(): string
    {
        return $this->string('duration_mode', 'manual');
    }

    public function negativeMarking(): bool
    {
        return $this->bool('negative_marking', false);
    }

    public function negativeRatio(): float
    {
        return (float) ($this->values['negative_ratio']
            ?? config('online_exam.grading.negative_ratio', 0.25));
    }

    public function partialCredit(): bool
    {
        return $this->bool('partial_credit', (bool) config('online_exam.grading.mcq_multi_partial', true));
    }

    public function sectionCutoffEnabled(): bool
    {
        return $this->bool('section_cutoff_enabled', false);
    }

    // ── results ─────────────────────────────────────────────────────────────

    public function hideSolutions(): bool
    {
        return $this->bool('hide_solutions', false);
    }

    public function showLeaderboard(): bool
    {
        return $this->bool('show_leaderboard', false);
    }

    /** immediate | after_close | manual | scheduled */
    public function showResultMode(): string
    {
        return $this->string('show_result_mode', 'immediate');
    }

    /**
     * The moment results become visible under `scheduled` mode. Null when not
     * configured (the resolver then treats a scheduled paper as not-yet-released).
     */
    public function resultReleaseAt(): ?\Illuminate\Support\Carbon
    {
        $raw = $this->values['result_release_at'] ?? null;

        if (empty($raw)) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse((string) $raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Operational flag for `manual` mode: the teacher pressed "Publish results".
     * Lives in settings but is preserved across settings saves by the builder.
     */
    public function resultsManuallyReleased(): bool
    {
        return $this->bool('results_released', false);
    }

    public function allowReview(): bool
    {
        return $this->bool('allow_review', true);
    }

    public function showDifficultyToStudent(): bool
    {
        // Off by default in exams: telling a student a question is Hard before
        // they read it measurably changes whether they attempt it. Practice
        // mode turns it on.
        return $this->bool('show_difficulty', false);
    }

    // ── practice ────────────────────────────────────────────────────────────

    public function practiceInstantFeedback(): bool
    {
        return $this->bool('practice_instant_feedback', true);
    }

    public function practiceAdaptive(): bool
    {
        return $this->bool('practice_adaptive', false);
    }

    // ── integrity (P6) ──────────────────────────────────────────────────────

    public function proctorFullscreen(): bool
    {
        return $this->bool('proctor_fullscreen', false);
    }

    public function proctorMaxViolations(): ?int
    {
        $value = $this->values['proctor_max_violations'] ?? null;

        return $value === null ? null : max(1, (int) $value);
    }

    // ── raw access ──────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    private function bool(string $key, bool $default): bool
    {
        if (!array_key_exists($key, $this->values)) {
            return $default;
        }

        $value = $this->values[$key];

        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function string(string $key, string $default): string
    {
        $value = $this->values[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : $default;
    }
}

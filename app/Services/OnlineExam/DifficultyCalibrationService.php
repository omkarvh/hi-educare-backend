<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\QuestionBank;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Calibration — the difficulty tag is a hypothesis, attempt data is the evidence
 * (§3.4e).
 *
 * After enough students have sat a paper, every question carries three measured
 * numbers alongside the teacher's guess:
 *
 *   observed_difficulty   the classical p-value — the fraction of graded answers
 *                         that were correct. 1.0 = everyone got it (easy),
 *                         0.0 = nobody did (hard).
 *   discrimination_index  top-27% correct-rate minus bottom-27% correct-rate.
 *                         A question everyone gets right discriminates at 0; a
 *                         NEGATIVE value means strong students got it wrong more
 *                         often than weak ones, which nearly always means a wrong
 *                         answer key or an ambiguous stem — the single most useful
 *                         signal this whole feature produces.
 *   calibration_state     insufficient_data | aligned | easier_than_tagged |
 *                         harder_than_tagged | suspect.
 *
 * Two deliberate rules:
 *  - It is ADVISORY. The state and a suggested band are surfaced in the bank; a
 *    teacher accepts with one click (acceptSuggestion, which re-tags and is
 *    audited via the model's Auditable trait). Silently re-tagging would destroy
 *    trust in the number.
 *  - The band maths is driven off each band's POSITION in the school's ordered
 *    ladder, never a hard-coded easy/medium/hard, so a 5-band school calibrates
 *    correctly with no code change.
 *
 * "Correct" is dichotomous here (is_correct === true) — classical item analysis
 * scores an item right or wrong, so a part-credit multi-answer counts as wrong
 * for the p-value. Pending-review answers (is_correct still null) are excluded
 * from both the numerator and the denominator; they are not yet evidence.
 */
class DifficultyCalibrationService
{
    public function __construct(
        private readonly DifficultyRegistry $difficulty,
    ) {
    }

    private function minAttempts(): int
    {
        return max(1, (int) config('online_exam.calibration.min_attempts', 30));
    }

    private function bandTolerance(): float
    {
        return (float) config('online_exam.calibration.band_tolerance', 0.15);
    }

    private function suspectDiscrimination(): float
    {
        return (float) config('online_exam.calibration.suspect_discrimination', 0.0);
    }

    /**
     * Recompute calibration for every question on a paper from its graded
     * attempts. Returns the number of questions updated.
     *
     * Reads the answer table once and groups in memory rather than issuing a
     * query per question, so this stays a single pass over the sitting whether
     * it is called from the regrade button or a scheduled batch.
     */
    public function recalibrateExam(OnlineExam $exam): int
    {
        $attempts = $exam->attempts()->graded()->get(['id', 'score']);

        if ($attempts->isEmpty()) {
            return 0;
        }

        $attemptIds = $attempts->pluck('id')->all();
        [$topIds, $bottomIds] = $this->extremeGroups($attempts);

        // One read of the graded answers for the whole sitting.
        $byQuestion = OnlineExamAnswer::query()
            ->whereIn('online_exam_attempt_id', $attemptIds)
            ->whereNotNull('is_correct')
            ->get(['online_exam_attempt_id', 'question_bank_id', 'is_correct'])
            ->groupBy('question_bank_id');

        $questionIds = $exam->examQuestions()->pluck('question_bank_id')->unique();

        $updated = 0;

        foreach (QuestionBank::whereIn('id', $questionIds)->get() as $question) {
            $answers = $byQuestion->get($question->id, collect());

            $this->applyMetrics($question, $answers, $topIds, $bottomIds);
            $updated++;
        }

        return $updated;
    }

    /**
     * The metrics for a single question given the answers to it. Public so a
     * test — or a future per-question recompute — can drive one question without
     * a whole exam.
     *
     * @param Collection<int, OnlineExamAnswer> $answers  graded answers to this question
     * @param array<int, int> $topIds     attempt ids in the strong group
     * @param array<int, int> $bottomIds  attempt ids in the weak group
     */
    public function applyMetrics(QuestionBank $question, Collection $answers, array $topIds, array $bottomIds): void
    {
        $graded = $answers->count();

        $pValue = $graded > 0
            ? round($answers->where('is_correct', true)->count() / $graded, 4)
            : null;

        $discrimination = $this->discrimination($answers, $topIds, $bottomIds);
        $state = $this->stateFor($question, $graded, $pValue, $discrimination);

        // Written quietly and excluded from the audit trail (see QuestionBank
        // $auditExclude): recalibration churns these columns on every sitting and
        // would otherwise bury the meaningful edits — a teacher accepting a
        // re-tag, which IS audited because it changes `difficulty`.
        $question->forceFill([
            'observed_difficulty'  => $pValue,
            'discrimination_index' => $discrimination,
            'calibration_state'    => $state,
            'calibrated_at'        => Carbon::now(),
        ])->saveQuietly();
    }

    /**
     * Top / bottom 27% of attempts by total score. The classic Kelley split:
     * wide enough to be stable, narrow enough to actually separate the extremes.
     *
     * @param Collection<int, OnlineExamAttempt> $attempts
     * @return array{0: array<int, int>, 1: array<int, int>}
     */
    private function extremeGroups(Collection $attempts): array
    {
        $sorted = $attempts->sortByDesc(fn (OnlineExamAttempt $a) => (float) $a->score)->values();
        $n = $sorted->count();
        $size = max(1, (int) floor($n * 0.27));

        $top = $sorted->take($size)->pluck('id')->all();
        $bottom = $sorted->reverse()->take($size)->pluck('id')->all();

        return [$top, $bottom];
    }

    /**
     * top-group correct-rate − bottom-group correct-rate, in [-1, 1].
     * Null when either group answered this question zero times.
     *
     * @param Collection<int, OnlineExamAnswer> $answers
     * @param array<int, int> $topIds
     * @param array<int, int> $bottomIds
     */
    private function discrimination(Collection $answers, array $topIds, array $bottomIds): ?float
    {
        $rate = function (array $ids) use ($answers): ?float {
            $group = $answers->whereIn('online_exam_attempt_id', $ids);

            if ($group->isEmpty()) {
                return null;
            }

            return $group->where('is_correct', true)->count() / $group->count();
        };

        $top = $rate($topIds);
        $bottom = $rate($bottomIds);

        if ($top === null || $bottom === null) {
            return null;
        }

        return round($top - $bottom, 4);
    }

    /**
     * Classify the tag against the evidence.
     */
    private function stateFor(QuestionBank $question, int $graded, ?float $pValue, ?float $discrimination): string
    {
        if ($graded < $this->minAttempts() || $pValue === null) {
            return 'insufficient_data';
        }

        // NEGATIVE discrimination outranks any p-value verdict: a question strong
        // students miss more than weak ones is a suspected bad key, not merely a
        // mis-tagged one. Strictly below the threshold — an item everyone gets
        // right sits at exactly 0 discrimination by nature (a ceiling effect),
        // and that is easy, not suspect.
        if ($discrimination !== null && $discrimination < $this->suspectDiscrimination()) {
            return 'suspect';
        }

        [$low, $high] = $this->bandRange($question->difficulty, $question->school_id);
        $tol = $this->bandTolerance();

        if ($pValue > $high + $tol) {
            return 'easier_than_tagged';
        }

        if ($pValue < $low - $tol) {
            return 'harder_than_tagged';
        }

        return 'aligned';
    }

    /**
     * The expected p-value range for a band, from its rung on the ladder.
     * The easiest band sits at the top of the [0,1] range (most get it right),
     * the hardest at the bottom. Purely positional, so it holds for any band set.
     *
     * @return array{0: float, 1: float}
     */
    private function bandRange(?string $band, ?int $schoolId): array
    {
        $keys = $this->difficulty->keys($schoolId);
        $n = count($keys);

        if ($n === 0) {
            return [0.0, 1.0];
        }

        $index = array_search($this->difficulty->normalize($band, $schoolId), $keys, true);
        $index = $index === false ? 0 : $index;

        return [($n - $index - 1) / $n, ($n - $index) / $n];
    }

    /**
     * The band the observed p-value actually lands in — what the bank shows as
     * "suggests Easy". Null when there is not yet a p-value.
     */
    public function suggestedBand(QuestionBank $question, ?int $schoolId = null): ?string
    {
        if ($question->observed_difficulty === null) {
            return null;
        }

        $schoolId ??= $question->school_id;
        $keys = $this->difficulty->keys($schoolId);
        $n = count($keys);

        if ($n === 0) {
            return null;
        }

        $p = (float) $question->observed_difficulty;
        $index = $n - 1 - (int) floor($p * $n);
        $index = max(0, min($n - 1, $index));

        return $keys[$index];
    }

    /**
     * Accept the suggested re-tag: move the question's difficulty to the band
     * its data supports and mark it aligned. A normal save (not saveQuietly) so
     * the difficulty change lands in the audit trail — this is a human decision,
     * unlike the metric churn.
     *
     * Returns the band it was retagged to, or null when there was nothing to
     * accept (no suggestion, or already on that band).
     */
    public function acceptSuggestion(QuestionBank $question): ?string
    {
        $suggested = $this->suggestedBand($question);

        if ($suggested === null || $suggested === $question->difficulty) {
            return null;
        }

        $question->difficulty = $suggested;
        $question->calibration_state = 'aligned';
        $question->save();

        return $suggested;
    }

    /**
     * The paper's calibration digest — "4 questions behaved nothing like their
     * tag" — one row per question that is off its tag or suspect, worst first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function digestForExam(OnlineExam $exam): array
    {
        $questionIds = $exam->examQuestions()->pluck('question_bank_id')->unique();

        $flagged = QuestionBank::whereIn('id', $questionIds)
            ->whereIn('calibration_state', ['suspect', 'easier_than_tagged', 'harder_than_tagged'])
            ->get();

        // suspect first (a probable bad key), then the mis-tagged ones.
        $order = ['suspect' => 0, 'harder_than_tagged' => 1, 'easier_than_tagged' => 2];

        return $flagged
            ->sortBy(fn (QuestionBank $q) => $order[$q->calibration_state] ?? 9)
            ->map(fn (QuestionBank $q) => [
                'id'             => $q->id,
                'question'       => \Illuminate\Support\Str::limit(strip_tags((string) $q->question), 90),
                'state'          => $q->calibration_state,
                'tagged'         => $this->difficulty->label($q->difficulty, $q->school_id),
                'tagged_key'     => $q->difficulty,
                'suggested'      => ($s = $this->suggestedBand($q)) ? $this->difficulty->label($s, $q->school_id) : null,
                'suggested_key'  => $s ?? null,
                'p_value'        => $q->observed_difficulty !== null ? (float) $q->observed_difficulty : null,
                'discrimination' => $q->discrimination_index !== null ? (float) $q->discrimination_index : null,
            ])
            ->values()
            ->all();
    }

    /**
     * Counts per calibration state across a paper — the headline the digest
     * summarises ("aligned 12 · off-tag 3 · suspect 1").
     *
     * @return array<string, int>
     */
    public function summaryForExam(OnlineExam $exam): array
    {
        $questionIds = $exam->examQuestions()->pluck('question_bank_id')->unique();

        return QuestionBank::whereIn('id', $questionIds)
            ->selectRaw('COALESCE(calibration_state, ?) as state, COUNT(*) as c', ['insufficient_data'])
            ->groupBy('state')
            ->pluck('c', 'state')
            ->map(fn ($c) => (int) $c)
            ->all();
    }
}

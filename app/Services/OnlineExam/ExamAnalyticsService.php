<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use Illuminate\Support\Collection;

/**
 * Teacher-facing analytics for a paper (§6.4): item analysis, distractor spread,
 * the topic × band heatmap, and the leaderboard.
 *
 * This does NOT recompute calibration — that is DifficultyCalibrationService's
 * job and its verdicts are already stored on the question. This reads those and
 * adds the per-attempt-population views a single result screen can't show:
 * which wrong option attracted whom, where a class collapses by topic and band,
 * and who is on top.
 *
 * Every method loads the sitting's answers once and aggregates in memory, so a
 * report over a 50-question paper is a couple of queries, not one per question.
 */
class ExamAnalyticsService
{
    public function __construct(
        private readonly DifficultyRegistry $difficulty,
        private readonly QuestionTypeRegistry $types,
    ) {
    }

    /**
     * One row per question on the paper: how the cohort did on it, plus its
     * stored calibration and — for choice questions — the distractor spread.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function itemAnalysis(OnlineExam $exam): Collection
    {
        $byQuestion = $this->answersByQuestion($exam);
        // Ancestors loaded so fullName() can render the whole path — item
        // analysis names one question at a time, where a bare "Introduction"
        // says nothing about which chapter it came from.
        $rows = $exam->examQuestions()->with(['question.topic.parent.parent'])->orderBy('position')->get();

        return $rows
            ->filter(fn ($row) => $row->question !== null)
            ->map(function ($row) use ($byQuestion) {
                /** @var QuestionBank $q */
                $q = $row->question;
                $answers = $byQuestion->get($q->id, collect());
                $graded = $answers->whereNotNull('is_correct');
                $attempts = $graded->count();
                $correct = $graded->where('is_correct', true)->count();

                return [
                    'id'             => $q->id,
                    'question'       => \Illuminate\Support\Str::limit(strip_tags((string) $q->question), 80),
                    'type'           => $this->types->has($q->question_type) ? $this->types->get($q->question_type)->label() : $q->question_type,
                    'topic'          => $q->topic?->fullName() ?? '—',
                    'tagged'         => $this->difficulty->label($q->difficulty, $q->school_id),
                    'attempts'       => $attempts,
                    'correct'        => $correct,
                    'correct_pct'    => $attempts > 0 ? round($correct / $attempts * 100, 1) : null,
                    'p_value'        => $q->observed_difficulty !== null ? (float) $q->observed_difficulty : null,
                    'discrimination' => $q->discrimination_index !== null ? (float) $q->discrimination_index : null,
                    'state'          => $q->calibration_state,
                    'distractors'    => $this->distractors($q, $answers),
                ];
            })
            ->values();
    }

    /**
     * Which option each student picked, for a choice question — the diagnostic
     * that separates "hard question" from "attractive wrong answer" (and, when
     * the correct option is the least chosen, a probable miskey).
     *
     * @param Collection<int, OnlineExamAnswer> $answers
     * @return array<int, array{label: string, count: int, is_correct: bool}>
     */
    private function distractors(QuestionBank $question, Collection $answers): array
    {
        $choices = $question->content['choices'] ?? null;

        // Not a single-choice question, or a legacy row with no typed content.
        if (!is_array($choices) || $choices === []) {
            return [];
        }

        $correctId = $question->answer_key['choice'] ?? $question->correct_answer;

        $picked = $answers
            ->map(fn (OnlineExamAnswer $a) => $a->submitted_answer ?? ($a->response['choice'] ?? null))
            ->filter()
            ->countBy();

        $out = [];

        foreach ($choices as $choice) {
            $id = $choice['id'] ?? null;

            if ($id === null) {
                continue;
            }

            $out[] = [
                'label'      => \Illuminate\Support\Str::limit(strip_tags((string) ($choice['html'] ?? $id)), 40),
                'count'      => (int) ($picked[$id] ?? 0),
                'is_correct' => (string) $id === (string) $correctId,
            ];
        }

        return $out;
    }

    /**
     * The class's performance by topic (rows) and difficulty band (columns) —
     * where a cohort collapses, not just that it did.
     *
     * @return array{bands: array<string, string>, rows: array<string, array<string, array{correct: int, total: int, percent: float|null}>>}
     */
    public function topicBandHeatmap(OnlineExam $exam): array
    {
        $byQuestion = $this->answersByQuestion($exam);
        // `topic.parent` for the roll-up: sub-topics report under their topic,
        // so a paper tagged finely still gives rows with enough answers behind
        // them to read. It also disambiguates the row label — two sub-topics
        // called "Introduction" under different chapters would otherwise key
        // the same grid row and silently add their answers together.
        $rows = $exam->examQuestions()->with(['question.topic.parent.parent'])->get();

        $bandKeys = $this->difficulty->keys($exam->school_id);
        $bandLabels = [];
        foreach ($bandKeys as $b) {
            $bandLabels[$b] = $this->difficulty->label($b, $exam->school_id);
        }

        $grid = [];

        foreach ($rows as $row) {
            $q = $row->question;
            if (!$q) {
                continue;
            }

            $topic = $this->reportingTopicLabel($q->topic);
            $band = $this->difficulty->normalize($q->difficulty, $q->school_id);

            $answers = $byQuestion->get($q->id, collect())->whereNotNull('is_correct');

            $grid[$topic] ??= [];
            foreach ($bandKeys as $b) {
                $grid[$topic][$b] ??= ['correct' => 0, 'total' => 0, 'percent' => null];
            }

            $grid[$topic][$band]['correct'] += $answers->where('is_correct', true)->count();
            $grid[$topic][$band]['total'] += $answers->count();
        }

        foreach ($grid as $topic => $cols) {
            foreach ($cols as $band => $cell) {
                $grid[$topic][$band]['percent'] = $cell['total'] > 0
                    ? round($cell['correct'] / $cell['total'] * 100, 1)
                    : null;
            }
        }

        ksort($grid);

        return ['bands' => $bandLabels, 'rows' => $grid];
    }

    /**
     * The heatmap row a question belongs in: its topic, with a sub-topic rolled
     * up into its parent, qualified by the chapter so the row is unambiguous.
     *
     * Needs `parent` loaded — see the eager load in topicBandHeatmap().
     */
    private function reportingTopicLabel(?QuestionTopic $topic): string
    {
        if (!$topic) {
            return 'Untagged';
        }

        // A sub-topic reports as its parent topic.
        $reporting = $topic->rollupId() === (int) $topic->id ? $topic : $topic->parent;

        if (!$reporting) {
            return $topic->name;
        }

        return $reporting->parent
            ? $reporting->parent->name . ' › ' . $reporting->name
            : $reporting->name;
    }

    /**
     * Ranked attempts: score descending, time taken ascending as the tie-break —
     * the same order ExamResultPresenter ranks a single attempt by.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function leaderboard(OnlineExam $exam, int $limit = 20): Collection
    {
        return $exam->attempts()
            ->graded()
            ->with('student')
            ->get()
            ->sortBy(fn (OnlineExamAttempt $a) => sprintf('%012.2f|%08d', 999999 - (float) $a->score, $a->timeTakenSeconds()))
            ->values()
            ->take($limit)
            ->map(fn (OnlineExamAttempt $a, int $i) => [
                'rank'       => $i + 1,
                'student'    => $a->student->full_name ?? '—',
                'admission'  => $a->student->admission_no ?? '—',
                'score'      => (float) $a->score,
                'max_score'  => (float) ($a->max_score ?? $exam->total_marks),
                'percentage' => (float) ($a->percentage ?? 0),
                'time'       => $a->timeTakenSeconds(),
            ])
            ->values();
    }

    /**
     * Rows for a results CSV export: header first, then one row per graded
     * attempt in rank order.
     *
     * @return array<int, array<int, string|float|int>>
     */
    public function resultsCsvRows(OnlineExam $exam): array
    {
        $out = [['Rank', 'Admission No', 'Student', 'Score', 'Out of', 'Percentage', 'Time (s)']];

        foreach ($this->leaderboard($exam, PHP_INT_MAX) as $r) {
            $out[] = [
                $r['rank'], $r['admission'], $r['student'],
                $r['score'], $r['max_score'], $r['percentage'], $r['time'],
            ];
        }

        return $out;
    }

    /**
     * All graded answers for a paper, grouped by question — the single read the
     * per-question aggregations share.
     *
     * @return Collection<int, Collection<int, OnlineExamAnswer>>
     */
    private function answersByQuestion(OnlineExam $exam): Collection
    {
        $attemptIds = $exam->attempts()->graded()->pluck('id');

        if ($attemptIds->isEmpty()) {
            return collect();
        }

        return OnlineExamAnswer::query()
            ->whereIn('online_exam_attempt_id', $attemptIds)
            ->get(['online_exam_attempt_id', 'question_bank_id', 'is_correct', 'submitted_answer', 'response'])
            ->groupBy('question_bank_id');
    }
}

<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExamAttempt;
use App\Models\QuestionBank;
use Illuminate\Support\Collection;

/**
 * Builds the result of one attempt: score, rank, accuracy and the per-question
 * breakdown.
 *
 * This was written three times — Parent\OnlineExamController::result(),
 * Api\V1\Parent\OnlineExamController::showResult() and
 * School\Exam\OnlineExamController::showStudentResult() — with the school copy
 * going so far as to render the *parent's* Blade view. Collapsing them means
 * the per-band breakdown that P3 adds appears on every surface at once.
 *
 * The ranking bug those copies shared is fixed here: they sorted by score
 * descending and then re-sorted the whole collection by time ascending, so the
 * second sort discarded the first and rank was effectively "fastest wins",
 * regardless of score.
 */
class ExamResultPresenter
{
    public function __construct(
        private readonly QuestionTypeRegistry $types,
        private readonly ExamGradingService $grading,
        private readonly DifficultyRegistry $difficulty,
        private readonly ExamAssemblyService $assembly,
    ) {
    }

    /**
     * View data for the Blade result screens.
     *
     * Keys match what parent/online_exam/result.blade.php already reads, so the
     * existing template renders unchanged.
     *
     * @return array<string, mixed>
     */
    public function forAttempt(OnlineExamAttempt $attempt): array
    {
        $attempt->loadMissing(['exam', 'answers.question']);

        $settings = $attempt->exam->examSettings();
        $stats = $this->stats($attempt);
        [$rank, $totalRanked] = $this->rank($attempt);

        // Attach each answer's per-type review payload (student answer vs correct,
        // for every type — not just MCQ), so the review screen can render match,
        // ordering, blanks and the rest instead of a blank options list.
        $analysis = $stats['analysis']->map(function (array $item) {
            $question = $item['question'];
            $item['review'] = $this->types->for($question)->reviewPayload($question, $item['response']);

            return $item;
        });

        return [
            'attempt'             => $attempt,
            'questionAnalysis'    => $analysis,
            'allowReview'         => $settings->allowReview(),
            'hideSolutions'       => $settings->hideSolutions(),
            'totalQuestions'      => $stats['total_questions'],
            'attemptedCount'      => $stats['attempted'],
            'accuracy'            => $stats['accuracy'],
            'timeTaken'           => $attempt->attempt_ended_at
                ? $attempt->attempt_ended_at->diff($attempt->attempt_started_at)
                : null,
            'chartData'           => [
                'correct'    => $stats['correct'],
                'incorrect'  => $stats['incorrect'],
                'unanswered' => $stats['unanswered'],
            ],
            'rank'                => $rank,
            'totalRankedStudents' => $totalRanked,
            'bandBreakdown'       => $stats['bands'],
        ];
    }

    /**
     * The API shape. Same numbers, serializable, with the answer key included
     * per question — safe here because an attempt must be finished to reach
     * this method.
     *
     * @return array<string, mixed>
     */
    public function toArray(OnlineExamAttempt $attempt): array
    {
        $attempt->loadMissing(['exam', 'answers.question']);

        $exam = $attempt->exam;
        $stats = $this->stats($attempt);
        [$rank, $totalRanked] = $this->rank($attempt);

        $hideSolutions = $exam->examSettings()->hideSolutions();

        $analysis = $stats['analysis']->map(function (array $item) use ($hideSolutions) {
            /** @var QuestionBank $question */
            $question = $item['question'];
            $type = $this->types->for($question);

            $row = [
                'question_id'          => $question->id,
                'question_text'        => $question->question,
                'question_type'        => $question->question_type,
                'difficulty'           => $question->difficulty,
                'status'               => $item['status'],
                'marks_awarded'        => $item['marks_awarded'],
                'marks'                => $item['marks'],
                // Legacy keys the shipped Flutter build still reads.
                'options'              => $item['options'],
                'correct_answer_key'   => $item['correct_answer_key'],
                'submitted_answer_key' => $item['submitted_answer_key'],
            ];

            if (!$hideSolutions) {
                $row['review'] = $type->reviewPayload($question, $item['response']);
            }

            return $row;
        })->values();

        return [
            'exam_title'            => $exam->title,
            // Identity of the paper this result belongs to, so a client can
            // offer another go on a practice set without a second lookup.
            'online_exam_id'        => $exam->id,
            'exam_type'             => $exam->type ?? 'exam',
            'attempt_number'        => (int) $attempt->attempt_number,
            'score'                 => (float) $attempt->score,
            'max_score'             => (float) ($attempt->max_score ?? $exam->total_marks),
            'total_marks'           => (float) ($attempt->max_score ?? $exam->total_marks),
            'passing_marks'         => (float) $exam->passing_marks,
            'percentage'            => (float) ($attempt->percentage ?? 0),
            'status'                => $this->passLabel($attempt),
            'result_status'         => $attempt->result_status,
            'awaits_review'         => $attempt->awaitsReview(),
            'rank'                  => $rank,
            'total_ranked_students' => $totalRanked,
            'accuracy'              => $stats['accuracy'],
            'total_questions'       => $stats['total_questions'],
            'attempted_count'       => $stats['attempted'],
            'correct_count'         => $stats['correct'],
            'incorrect_count'       => $stats['incorrect'],
            'unanswered_count'      => $stats['unanswered'],
            'time_taken_seconds'    => $attempt->timeTakenSeconds(),
            'band_breakdown'        => $stats['bands'],
            'question_analysis'     => $analysis,
        ];
    }

    /**
     * @return array{analysis: Collection<int, array<string, mixed>>, total_questions: int,
     *               attempted: int, correct: int, incorrect: int, unanswered: int,
     *               accuracy: float, bands: array<string, array<string, mixed>>}
     */
    private function stats(OnlineExamAttempt $attempt): array
    {
        // The rows this attempt was SERVED. On a randomised paper the whole
        // paper is a superset, and reporting against it would show the student
        // questions they never saw — counted as unanswered, tanking their
        // accuracy and their totals.
        $rows = $this->grading->rowsForAttempt($attempt);
        $answers = $attempt->answers->keyBy('question_bank_id');

        $correct = 0;
        $incorrect = 0;
        $unanswered = 0;
        $bands = [];

        $analysis = $rows
            ->filter(fn ($row) => $row->question !== null)
            ->map(function ($row) use ($attempt, $answers, &$correct, &$incorrect, &$unanswered, &$bands) {
                /** @var QuestionBank $question */
                $question = $row->question;
                $answer = $answers->get($question->id);

                $status = 'unanswered';

                if ($answer && $answer->response !== null) {
                    if ($answer->review_status === 'pending') {
                        $status = 'pending_review';
                    } elseif ($answer->is_correct === true) {
                        $status = 'correct';
                    } elseif (($answer->marks_awarded ?? 0) > 0) {
                        $status = 'partial';
                    } else {
                        $status = 'incorrect';
                    }
                }

                match ($status) {
                    'correct'          => $correct++,
                    'incorrect'        => $incorrect++,
                    'partial'          => $correct++,
                    'pending_review'   => null,
                    default            => $unanswered++,
                };

                // Per-band tally — the line that tells a parent what KIND of
                // weak a score represents.
                $band = $this->difficulty->normalize($question->difficulty, $question->school_id);
                $bands[$band] ??= ['label' => $this->difficulty->label($band, $question->school_id), 'correct' => 0, 'total' => 0];
                $bands[$band]['total']++;
                if ($status === 'correct' || $status === 'partial') {
                    $bands[$band]['correct']++;
                }

                return [
                    'question'             => $question,
                    'response'             => $answer?->response,
                    'status'               => $status,
                    // Through the assembler, so the result screen shows the same
                    // per-question marks the grader used (override → section
                    // rate → difficulty weight → the bank).
                    'marks'                => $this->assembly->marksFor($attempt->exam, $row, $question),
                    'marks_awarded'        => (float) ($answer->marks_awarded ?? 0),
                    // Legacy keys the existing Blade template reads directly.
                    'options'              => $question->options ?? [],
                    'correct_answer_key'   => $question->answer_key['choice'] ?? $question->correct_answer,
                    'submitted_answer_key' => $answer->submitted_answer ?? null,
                ];
            })
            ->values();

        $totalQuestions = $analysis->count();
        $attempted = $correct + $incorrect;

        return [
            'analysis'        => $analysis,
            'total_questions' => $totalQuestions,
            'attempted'       => $attempted,
            'correct'         => $correct,
            'incorrect'       => $incorrect,
            'unanswered'      => $unanswered,
            'accuracy'        => $attempted > 0 ? round($correct / $attempted * 100, 2) : 0.0,
            'bands'           => $bands,
        ];
    }

    /**
     * Rank within the paper: score descending, time taken ascending as the
     * tie-break.
     *
     * @return array{0: int, 1: int}
     */
    private function rank(OnlineExamAttempt $attempt): array
    {
        $all = OnlineExamAttempt::where('online_exam_id', $attempt->online_exam_id)
            ->graded()
            ->get()
            // A single sortBy with a composite key — the old code chained
            // sortByDesc('score')->sortBy('time') , where the second sort threw
            // the first away and ranked purely on speed.
            ->sortBy(fn (OnlineExamAttempt $a) => sprintf(
                '%012.2f|%08d',
                999999 - (float) $a->score,
                $a->timeTakenSeconds()
            ))
            ->values();

        $index = $all->search(fn (OnlineExamAttempt $a) => $a->id === $attempt->id);

        return [$index === false ? 0 : $index + 1, $all->count()];
    }

    private function passLabel(OnlineExamAttempt $attempt): string
    {
        if ($attempt->awaitsReview()) {
            return 'Pending Review';
        }

        return $attempt->result_status === 'pass' ? 'Pass' : 'Fail';
    }
}

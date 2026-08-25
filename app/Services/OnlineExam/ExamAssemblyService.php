<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamQuestion;
use App\Models\OnlineExamSection;
use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\ExamSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Decides which questions a given attempt actually sees, and in what order.
 *
 * The one non-obvious rule, and the reason this is a service rather than three
 * lines in the controller:
 *
 *   WHEN A SECTION PICKS A RANDOM SUBSET, THE PICK HAPPENS WITHIN EACH
 *   DIFFICULTY BAND — NEVER ACROSS THE WHOLE POOL.
 *
 * Picking 20 of 60 at random gives one student 3 hard questions and another 11.
 * Those two students then get compared on the same leaderboard, and the
 * complaint is unanswerable because it is a real unfairness. Bucketing by band
 * makes every variant's difficulty profile identical by construction; only the
 * specific questions differ.
 *
 * Everything is derived from the attempt's stored `seed`, so a refresh
 * reproduces the same paper.
 */
class ExamAssemblyService
{
    public function __construct(
        private readonly DifficultyRegistry $difficulty,
    ) {
    }

    /**
     * The paper rows an attempt should be served, in order.
     *
     * @param Collection<int, OnlineExamQuestion> $allRows every row on the paper
     * @return Collection<int, OnlineExamQuestion>
     */
    public function assemble(OnlineExam $exam, Collection $allRows, ?string $seed): Collection
    {
        $settings = $exam->examSettings();
        $sections = $exam->sections()->get();

        if ($sections->isEmpty()) {
            // A paper with no section rows at all (only possible if the backfill
            // has not run). Treat the whole paper as one unsectioned pool.
            return $this->orderQuestions($allRows, $settings, $seed);
        }

        $bySection = $allRows->groupBy('online_exam_section_id');

        $out = collect();

        foreach ($sections as $section) {
            $pool = $bySection->get($section->id, collect());

            $picked = $this->pickForSection($section, $pool, $seed);

            $out = $out->concat($this->orderQuestions($picked, $settings, $seed));
        }

        // Rows whose section was deleted still belong to the paper — appending
        // them is better than silently dropping a question a student expected.
        $orphans = $bySection->get(null, collect());

        return $out->concat($this->orderQuestions($orphans, $settings, $seed))->values();
    }

    /**
     * Choose this section's questions from its pool.
     *
     * @param Collection<int, OnlineExamQuestion> $pool
     * @return Collection<int, OnlineExamQuestion>
     */
    public function pickForSection(OnlineExamSection $section, Collection $pool, ?string $seed): Collection
    {
        if ($pool->isEmpty() || !$section->isRandomised()) {
            return $pool;
        }

        $blueprint = $section->difficulty_blueprint;

        if (!empty($blueprint)) {
            return $this->pickByBlueprint($section, $pool, $blueprint, $seed);
        }

        // A flat pick_count with no blueprint. Still deterministic per attempt.
        return $this->seededShuffle($pool, $seed, 'sec' . $section->id)
            ->take((int) $section->pick_count)
            ->values();
    }

    /**
     * Bucket the pool by difficulty and take the blueprint's count from each.
     *
     * @param array<string, mixed> $blueprint
     * @param Collection<int, OnlineExamQuestion> $pool
     * @return Collection<int, OnlineExamQuestion>
     */
    private function pickByBlueprint(
        OnlineExamSection $section,
        Collection $pool,
        array $blueprint,
        ?string $seed
    ): Collection {
        $buckets = $pool->groupBy(fn (OnlineExamQuestion $row) => $this->bandOf($row));

        $picked = collect();

        foreach ($blueprint as $band => $count) {
            $count = (int) $count;

            if ($count <= 0) {
                continue;
            }

            $bucket = $buckets->get($band, collect());

            // Short bucket: take everything available rather than failing the
            // attempt. shortfallFor() is what surfaces this to the author in
            // the builder, BEFORE a student ever sits the paper.
            $picked = $picked->concat(
                $this->seededShuffle($bucket, $seed, 'sec' . $section->id . ':' . $band)
                    ->take($count)
            );
        }

        return $picked->values();
    }

    /**
     * What a section's blueprint asks for versus what its pool can supply.
     *
     * This is the number the builder shows as "Algebra has only 3 Hard
     * questions tagged; 2 short" — the first time a difficulty tag has a
     * visible consequence, and therefore the first reason anyone maintains it.
     *
     * @return array<string, array{requested: int, available: int, short: int, label: string}>
     */
    public function shortfallFor(OnlineExamSection $section, ?Collection $pool = null): array
    {
        $blueprint = $section->difficulty_blueprint;

        if (empty($blueprint)) {
            return [];
        }

        $pool ??= $section->examQuestions()->with('question')->get();
        $buckets = $pool->groupBy(fn (OnlineExamQuestion $row) => $this->bandOf($row));

        $out = [];

        foreach ($blueprint as $band => $count) {
            $count = (int) $count;

            if ($count <= 0) {
                continue;
            }

            $available = $buckets->get($band, collect())->count();

            $out[$band] = [
                'label'     => $this->difficulty->label($band, $section->school_id),
                'requested' => $count,
                'available' => $available,
                'short'     => max(0, $count - $available),
            ];
        }

        return $out;
    }

    /**
     * Choose bank questions to auto-fill a section at AUTHORING time.
     *
     * Distinct from pickForSection(), which chooses paper rows per ATTEMPT: this
     * runs once in the builder and returns `question_banks.id`s to attach.
     * Randomness here is ordinary shuffle() — there is no attempt seed to be
     * deterministic against, and re-running should legitimately offer a fresh mix.
     *
     * Two modes, blueprint first:
     *   - a non-empty `$blueprint` ({"easy":10,"hard":5}) takes N from each band,
     *     so the section fills to its configured difficulty profile;
     *   - otherwise a flat `$count` off the (already filtered) pool.
     *
     * @param  Collection<int, QuestionBank> $candidates already filtered + de-duped
     * @param  array<string, int>|null       $blueprint
     * @return array<int, int>               question_banks ids
     */
    public function autoPickBankIds(
        Collection $candidates,
        ?array $blueprint,
        ?int $count,
        int $schoolId
    ): array {
        if (!empty($blueprint)) {
            $buckets = $candidates->groupBy(
                fn (QuestionBank $q) => $this->difficulty->normalize($q->difficulty, $q->school_id ?? $schoolId)
            );

            $picked = collect();

            foreach ($blueprint as $band => $n) {
                $n = (int) $n;

                if ($n <= 0) {
                    continue;
                }

                $picked = $picked->concat(
                    $buckets->get($band, collect())->shuffle()->take($n)
                );
            }

            return $picked->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $count = max(0, (int) $count);

        return $candidates->shuffle()->take($count)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * The difficulty mix of a whole paper — what the builder's balance meter
     * renders.
     *
     * @param Collection<int, OnlineExamQuestion> $rows
     * @return array<string, array{label: string, count: int, percent: float}>
     */
    public function balanceOf(Collection $rows, ?int $schoolId = null): array
    {
        $total = $rows->count();

        if ($total === 0) {
            return [];
        }

        $out = [];

        foreach ($this->difficulty->keys($schoolId) as $band) {
            $count = $rows->filter(fn (OnlineExamQuestion $row) => $this->bandOf($row) === $band)->count();

            $out[$band] = [
                'label'   => $this->difficulty->label($band, $schoolId),
                'count'   => $count,
                'percent' => round($count / $total * 100, 1),
            ];
        }

        return $out;
    }

    /**
     * How many of this paper's questions students have already drilled in
     * practice — the leak pointing the other way.
     *
     * PracticePoolService stops a live paper's questions reaching self-practice.
     * Nothing stops the reverse: a teacher assembling a paper from questions
     * this cohort has practised twenty times with the solution shown. That does
     * not leak a paper, but it does inflate the marks, and silently — the
     * teacher has no way to see it from the question list.
     *
     * ADVISORY ONLY. It reports; it never drops or reorders a question. Same
     * convention as calibration: the module suggests, the teacher decides.
     *
     * The count is of distinct students with practice history on the question,
     * not cohort-scoped — bank questions are class-tagged, so in practice those
     * students are the cohort, and the alternative is a join through enrolment
     * that would make this figure depend on roster semantics it has no reason
     * to care about.
     *
     * @param  Collection<int, OnlineExamQuestion> $rows
     * @return array{exposed: int, total: int, threshold: int, questions: array<int, array{question_bank_id: int, students: int}>}
     */
    public function practiceExposureOf(Collection $rows, int $threshold = 5): array
    {
        $questionIds = $rows->pluck('question_bank_id')->filter()->unique()->values();

        $empty = [
            'exposed'   => 0,
            'total'     => $questionIds->count(),
            'threshold' => $threshold,
            'questions' => [],
        ];

        if ($questionIds->isEmpty()) {
            return $empty;
        }

        $counts = DB::table('online_exam_practice_progress')
            ->whereIn('question_bank_id', $questionIds->all())
            ->where('seen_count', '>', 0)
            ->groupBy('question_bank_id')
            ->select('question_bank_id', DB::raw('COUNT(DISTINCT student_id) as students'))
            ->having('students', '>=', $threshold)
            ->get();

        return [
            'exposed'   => $counts->count(),
            'total'     => $questionIds->count(),
            'threshold' => $threshold,
            'questions' => $counts->map(fn ($row) => [
                'question_bank_id' => (int) $row->question_bank_id,
                'students'         => (int) $row->students,
            ])->all(),
        ];
    }

    /**
     * Marks for one question on this paper.
     *
     * With marks_mode = auto this DERIVES marks from the question's difficulty
     * weight (base × weight), which is what turns the difficulty tag from
     * bookkeeping into something the author has a reason to get right. Explicit
     * per-paper and per-section overrides still win.
     */
    public function marksFor(
        OnlineExam $exam,
        OnlineExamQuestion $row,
        ?QuestionBank $question = null,
        ?OnlineExamSection $section = null
    ): float {
        $question ??= $row->question;

        // 1. An explicit per-paper override is always the last word.
        if ($row->marks !== null) {
            return (float) $row->marks;
        }

        // 2. A section-wide "every question here is worth N".
        $section ??= $row->section;
        if ($section && $section->marks_per_question !== null) {
            return (float) $section->marks_per_question;
        }

        // 3. Derived from difficulty, when the paper asks for it.
        $settings = $exam->examSettings();
        if ($settings->marksAuto() && $question) {
            return round(
                $settings->baseMarks() * $this->difficulty->weight($question->difficulty, $question->school_id),
                2
            );
        }

        // 4. Whatever the bank says.
        return (float) ($question->marks ?? 0);
    }

    /**
     * Total marks for a paper, honouring every override above. Used for the
     * builder's live total and for the attempt's max_score snapshot.
     *
     * @param Collection<int, OnlineExamQuestion> $rows
     */
    public function totalMarks(OnlineExam $exam, Collection $rows): float
    {
        return round(
            $rows->sum(fn (OnlineExamQuestion $row) => $this->marksFor($exam, $row)),
            2
        );
    }

    // ── ordering ────────────────────────────────────────────────────────────

    /**
     * @param Collection<int, OnlineExamQuestion> $rows
     * @return Collection<int, OnlineExamQuestion>
     */
    private function orderQuestions(Collection $rows, ExamSettings $settings, ?string $seed): Collection
    {
        if (!$settings->shuffleQuestions() || $seed === null || $seed === '') {
            return $rows->sortBy('position')->values();
        }

        return $this->seededShuffle($rows, $seed, 'order');
    }

    /**
     * Deterministic shuffle: the same (seed, salt, row) always yields the same
     * order, so a mid-exam refresh leaves the paper exactly as the student left
     * it. Hash-ordering rather than shuffle() keeps this from touching global
     * RNG state, which the same request also uses for tokens.
     *
     * @param Collection<int, OnlineExamQuestion> $rows
     * @return Collection<int, OnlineExamQuestion>
     */
    private function seededShuffle(Collection $rows, ?string $seed, string $salt): Collection
    {
        if ($seed === null || $seed === '') {
            return $rows->values();
        }

        return $rows
            ->sortBy(fn (OnlineExamQuestion $row) => md5($seed . ':' . $salt . ':' . $row->id))
            ->values();
    }

    /** The difficulty band of a paper row, normalised to a band that exists. */
    private function bandOf(OnlineExamQuestion $row): string
    {
        $question = $row->question;

        return $this->difficulty->normalize(
            $question?->difficulty,
            $question?->school_id ?? $row->school_id
        );
    }
}

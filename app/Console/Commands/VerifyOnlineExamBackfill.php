<?php

namespace App\Console\Commands;

use App\Models\QuestionBank;
use App\Scopes\SchoolScope;
use App\Services\OnlineExam\QuestionPayloadBuilder;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * The gate that has to report clean before the legacy `options` /
 * `correct_answer` columns can be dropped.
 *
 * P0 kept those columns dual-written for one release so old readers (the
 * shipped Flutter build, the pre-rebuild Blade player) kept working while
 * `content` / `answer_key` became the source of truth. Retiring them safely
 * needs proof that the two copies actually agree across every row of every
 * tenant — not a spot check.
 *
 * Two failure kinds, and they are not equally serious:
 *
 *   stale_legacy       the structured data is right and the legacy copy has
 *                      drifted (some path wrote one without the other). Only
 *                      old readers are affected, and `--fix` repairs it by
 *                      rewriting the legacy columns from the structured pair.
 *
 *   missing_structured a row that still has legacy options but no usable
 *                      content/answer_key. This is the dangerous one: grading
 *                      reads the structured pair, so the question is already
 *                      ungradable — the backfill missed it, or it was written
 *                      by a path that predates P0. `--fix` deliberately does
 *                      NOT touch these; rebuilding a question's answer key from
 *                      a guess is not something a batch job should do quietly.
 *
 * Exits non-zero when anything is wrong, so it can gate a deploy.
 */
class VerifyOnlineExamBackfill extends Command
{
    protected $signature = 'online-exam:verify-backfill
                            {--school= : Only this school id}
                            {--fix : Rewrite stale legacy columns from the structured data}
                            {--show=20 : How many offending rows to list per kind}';

    protected $description = 'Diff the legacy options/correct_answer columns against content/answer_key across every question.';

    public function handle(QuestionPayloadBuilder $payloads): int
    {
        // No authenticated school on the CLI, so the tenant scope has to come
        // off or this checks nothing. Reads only; --fix writes each row back to
        // its own school_id, so nothing crosses tenants.
        $query = QuestionBank::withoutGlobalScope(SchoolScope::class);

        if ($school = $this->option('school')) {
            $query->where('school_id', $school);
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('No questions to verify.');

            return self::SUCCESS;
        }

        $stale = [];
        $missing = [];
        $fixed = 0;
        $checked = 0;

        $query->orderBy('id')->chunkById(500, function ($rows) use (
            $payloads, &$stale, &$missing, &$fixed, &$checked
        ) {
            foreach ($rows as $question) {
                $checked++;
                $verdict = $this->inspect($question, $payloads);

                if ($verdict === null) {
                    continue;
                }

                if ($verdict['kind'] === 'missing_structured') {
                    $missing[] = $verdict;
                    continue;
                }

                $stale[] = $verdict;

                if ($this->option('fix')) {
                    // saveQuietly: this is a mechanical repair of a mirrored
                    // column, not an authoring edit, and it should not flood the
                    // audit trail (see QuestionBank $auditExclude).
                    $question->forceFill($verdict['expected'])->saveQuietly();
                    $fixed++;
                }
            }
        });

        return $this->report($checked, $stale, $missing, $fixed);
    }

    /**
     * Compare one row. Returns null when it agrees.
     *
     * @return array{id: int, school_id: int|null, type: string, kind: string,
     *               expected: array<string, mixed>, detail: string}|null
     */
    private function inspect(QuestionBank $question, QuestionPayloadBuilder $payloads): ?array
    {
        $type = (string) ($question->question_type ?: 'mcq_single');
        $content = is_array($question->content) ? $question->content : [];
        $answerKey = is_array($question->answer_key) ? $question->answer_key : [];

        $storedOptions = is_array($question->options) ? $question->options : [];
        $storedCorrect = (string) ($question->correct_answer ?? '');

        // Nothing structured, but legacy data present: the row never made it
        // through the backfill and is ungradable today.
        if ($content === [] && $answerKey === [] && ($storedOptions !== [] || $storedCorrect !== '')) {
            return [
                'id'        => (int) $question->id,
                'school_id' => $question->school_id,
                'type'      => $type,
                'kind'      => 'missing_structured',
                'expected'  => [],
                'detail'    => 'has legacy options/correct_answer but no content/answer_key',
            ];
        }

        // legacyColumns() is the same method every writer uses, so "expected"
        // here is by definition what a save would have produced — the check can
        // never drift from the dual-write itself.
        try {
            $expected = $payloads->legacyColumns($type, $content, $answerKey);
        } catch (\Throwable $e) {
            return [
                'id'        => (int) $question->id,
                'school_id' => $question->school_id,
                'type'      => $type,
                'kind'      => 'stale_legacy',
                'expected'  => [],
                'detail'    => 'could not derive legacy columns: ' . $e->getMessage(),
            ];
        }

        $expectedOptions = $expected['options'] ?? [];
        $expectedCorrect = (string) ($expected['correct_answer'] ?? '');

        // Key order in a JSON column is not meaningful; the mapping is.
        ksort($expectedOptions);
        ksort($storedOptions);

        if ($expectedOptions == $storedOptions && $expectedCorrect === $storedCorrect) {
            return null;
        }

        return [
            'id'        => (int) $question->id,
            'school_id' => $question->school_id,
            'type'      => $type,
            'kind'      => 'stale_legacy',
            'expected'  => $expected,
            'detail'    => $expectedCorrect !== $storedCorrect
                ? "correct_answer: stored [{$storedCorrect}] vs derived [{$expectedCorrect}]"
                : 'options map differs from the derived choices',
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $stale
     * @param array<int, array<string, mixed>> $missing
     */
    private function report(int $checked, array $stale, array $missing, int $fixed): int
    {
        $this->line("Checked {$checked} question(s).");

        if ($stale === [] && $missing === []) {
            $this->info('Clean — every legacy column matches its structured pair.');
            $this->line('The legacy `options` / `correct_answer` columns can be dropped.');

            return self::SUCCESS;
        }

        $show = max(1, (int) $this->option('show'));

        if ($missing !== []) {
            $this->newLine();
            $this->error(count($missing) . ' question(s) have legacy data but NO content/answer_key.');
            $this->line('These are ungradable today. --fix will not touch them: re-run the P0 backfill');
            $this->line('migration, or fix them in the question bank by hand.');
            $this->table(
                ['id', 'school', 'type', 'detail'],
                collect($missing)->take($show)
                    ->map(fn ($r) => [$r['id'], $r['school_id'], $r['type'], $r['detail']])
                    ->all()
            );
        }

        if ($stale !== []) {
            $this->newLine();
            $this->warn(count($stale) . ' question(s) have a stale legacy copy.');
            $this->table(
                ['id', 'school', 'type', 'detail'],
                collect($stale)->take($show)
                    ->map(fn ($r) => [$r['id'], $r['school_id'], $r['type'], $r['detail']])
                    ->all()
            );

            if ($fixed > 0) {
                $this->info("Rewrote {$fixed} legacy column pair(s) from the structured data.");
                $this->line('Re-run without --fix to confirm the diff is now clean.');
            } else {
                $this->line('Re-run with --fix to rewrite these from the structured data.');
            }
        }

        return self::FAILURE;
    }
}

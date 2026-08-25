<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Bulk question import for all nine types.
 *
 * The old importer understood exactly one shape — four options keyed A–D with
 * one correct answer — so every other type would have had to be typed in by
 * hand. This maps a flat spreadsheet row onto whichever type the row declares,
 * then hands the result to QuestionPayloadBuilder and the type's own
 * validateDefinition(), so the importer inherits every validation rule for free
 * and a tenth type needs nothing added here.
 *
 * The compact column grammar, chosen so a teacher can write it in Excel:
 *
 *   choices   "3 | 4 | 5"                     pipe-separated, positional
 *   answer    "2"  (1-based index)            mcq_single
 *             "1,3"                           mcq_multi
 *             "true" / "false"                true_false
 *   pairs     "Dog=Puppy | Cat=Kitten"        match_following
 *   sequence  "First | Second | Third"        ordering (correct order)
 *   blanks    "1: France | 2: Paris, paris"   fill_blanks
 *   accepted  "Newton, Isaac Newton"          short_answer
 */
class QuestionImportService
{
    /** @var array<int, array{line: int, messages: array<int, string>}> */
    private array $errors = [];

    private int $imported = 0;
    private int $skipped = 0;

    /** Whether this run's rows land published or as drafts. Set by import(). */
    private bool $publish = true;

    public function __construct(
        private readonly QuestionTypeRegistry $types,
        private readonly QuestionPayloadBuilder $payloads,
        private readonly DifficultyRegistry $difficulty,
    ) {
    }

    /** The header row for the downloadable template. */
    public function templateHeaders(): array
    {
        return [
            'question_type*', 'class_name*', 'subject_name*', 'question*',
            'choices', 'answer', 'pairs', 'sequence', 'blanks', 'accepted',
            'marks*', 'negative_marks', 'difficulty', 'topic', 'solution', 'tags',
        ];
    }

    /**
     * One example row per type, so the template teaches the grammar instead of
     * needing a separate document nobody reads.
     */
    public function templateSamples(): array
    {
        return [
            [
                'question_type*' => 'mcq_single', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'What is 2 + 2?', 'choices' => '3 | 4 | 5', 'answer' => '2',
                'pairs' => '', 'sequence' => '', 'blanks' => '', 'accepted' => '',
                'marks*' => '1', 'negative_marks' => '0', 'difficulty' => 'easy',
                // The sample teaches the path grammar: "chapter > topic >
                // sub-topic", each level created if it does not exist.
                'topic' => 'Arithmetic > Addition > Single digit',
                'solution' => 'Two plus two is four.', 'tags' => 'basics',
            ],
            [
                'question_type*' => 'mcq_multi', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'Which of these are even?', 'choices' => '2 | 3 | 4 | 5', 'answer' => '1,3',
                'pairs' => '', 'sequence' => '', 'blanks' => '', 'accepted' => '',
                'marks*' => '2', 'negative_marks' => '', 'difficulty' => 'medium',
                'topic' => '', 'solution' => '', 'tags' => '',
            ],
            [
                'question_type*' => 'true_false', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'The sun rises in the east.', 'choices' => '', 'answer' => 'true',
                'pairs' => '', 'sequence' => '', 'blanks' => '', 'accepted' => '',
                'marks*' => '1', 'negative_marks' => '', 'difficulty' => 'easy',
                'topic' => '', 'solution' => '', 'tags' => '',
            ],
            [
                'question_type*' => 'match_following', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'Match the animal to its young.', 'choices' => '', 'answer' => '',
                'pairs' => 'Dog=Puppy | Cat=Kitten | Cow=Calf', 'sequence' => '', 'blanks' => '', 'accepted' => '',
                'marks*' => '3', 'negative_marks' => '', 'difficulty' => 'medium',
                'topic' => '', 'solution' => '', 'tags' => '',
            ],
            [
                'question_type*' => 'ordering', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'Put these in order, smallest first.', 'choices' => '', 'answer' => '',
                'pairs' => '', 'sequence' => 'One | Two | Three | Four', 'blanks' => '', 'accepted' => '',
                'marks*' => '2', 'negative_marks' => '', 'difficulty' => 'medium',
                'topic' => '', 'solution' => '', 'tags' => '',
            ],
            [
                'question_type*' => 'fill_blanks', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'Complete the sentence.', 'choices' => '', 'answer' => '',
                'pairs' => '', 'sequence' => '', 'blanks' => '1: France | 2: Paris, paris', 'accepted' => '',
                'marks*' => '2', 'negative_marks' => '', 'difficulty' => 'medium',
                'topic' => '', 'solution' => '', 'tags' => '',
                // The template text itself goes in `question*` for this type,
                // written with {{1}} / {{2}} placeholders.
            ],
            [
                'question_type*' => 'short_answer', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'Who discovered gravity?', 'choices' => '', 'answer' => '',
                'pairs' => '', 'sequence' => '', 'blanks' => '', 'accepted' => 'Newton, Isaac Newton',
                'marks*' => '2', 'negative_marks' => '', 'difficulty' => 'hard',
                'topic' => '', 'solution' => '', 'tags' => '',
            ],
            [
                'question_type*' => 'paragraph', 'class_name*' => 'Nursery', 'subject_name*' => 'English',
                'question*' => 'Describe your favourite season in 100 words.', 'choices' => '', 'answer' => '',
                'pairs' => '', 'sequence' => '', 'blanks' => '', 'accepted' => '',
                'marks*' => '5', 'negative_marks' => '', 'difficulty' => 'hard',
                'topic' => '', 'solution' => '', 'tags' => '',
            ],
        ];
    }

    /**
     * Import a collection of associative rows (already header-mapped).
     *
     * @param iterable<int, array<string, mixed>> $rows
     * @return array{imported: int, skipped: int, errors: array<int, array{line: int, messages: array<int, string>}>}
     */
    /**
     * @param bool $publish Publish the rows, or land them as drafts. Drafts are
     *                      the safer default for a bulk upload: a spreadsheet of
     *                      500 questions is exactly the case where you want to
     *                      read them before a paper can pick them up, and until
     *                      this was a choice every import went straight live.
     */
    public function import(School $school, iterable $rows, bool $publish = true): array
    {
        $this->errors = [];
        $this->imported = 0;
        $this->skipped = 0;
        $this->publish = $publish;

        $classes = SchoolClass::where('school_id', $school->id)->pluck('id', 'name')->all();

        foreach ($rows as $index => $row) {
            $line = $index + 2; // 1-based, plus the header row

            if ($this->isBlank($row)) {
                continue;
            }

            try {
                $this->importRow($school, $row, $classes, $line);
            } catch (Throwable $e) {
                $this->errors[] = ['line' => $line, 'messages' => [$e->getMessage()]];
                $this->skipped++;
            }
        }

        return [
            'imported' => $this->imported,
            'skipped'  => $this->skipped,
            'errors'   => $this->errors,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, int> $classes
     */
    private function importRow(School $school, array $row, array $classes, int $line): void
    {
        $typeKey = strtolower(trim((string) ($row['question_type'] ?? 'mcq_single'))) ?: 'mcq_single';

        if (!$this->types->has($typeKey)) {
            throw new \InvalidArgumentException(
                "Unknown question type '{$typeKey}'. Valid types: " . implode(', ', $this->types->keys()) . '.'
            );
        }

        $question = trim((string) ($row['question'] ?? ''));
        if ($question === '') {
            throw new \InvalidArgumentException('The question text is empty.');
        }

        $className = trim((string) ($row['class_name'] ?? ''));
        $classId = $classes[$className] ?? null;

        if (!$classId) {
            throw new \InvalidArgumentException("Class '{$className}' was not found.");
        }

        $subjectName = trim((string) ($row['subject_name'] ?? ''));
        $subject = Subject::where('name', $subjectName)
            ->whereHas('schoolClasses', fn ($q) => $q->where('school_class_id', $classId))
            ->first();

        if (!$subject) {
            throw new \InvalidArgumentException(
                "Subject '{$subjectName}' was not found, or is not assigned to '{$className}'."
            );
        }

        $marks = (float) ($row['marks'] ?? 1);
        if ($marks < 0) {
            throw new \InvalidArgumentException('Marks cannot be negative.');
        }

        // The type's own builder + validator decide whether this is gradable.
        $built = $this->payloads->build($typeKey, $this->payloadFor($typeKey, $row));

        $topicId = $this->resolveTopic($school, $subject->id, (string) ($row['topic'] ?? ''));

        $attributes = [
            'school_class_id'   => $classId,
            'subject_id'        => $subject->id,
            'question_topic_id' => $topicId,
            'question'          => $question,
            'question_type'     => $typeKey,
            'content'           => $built['content'],
            'answer_key'        => $built['answer_key'],
            'marks'             => $marks,
            'negative_marks'    => (float) ($row['negative_marks'] ?? 0),
            'difficulty'        => $this->difficulty->normalize(
                strtolower(trim((string) ($row['difficulty'] ?? ''))) ?: null,
                $school->id
            ),
            'solution_html'     => trim((string) ($row['solution'] ?? '')) ?: null,
            'tags'              => array_values(array_filter(array_map(
                'trim',
                preg_split('/\s*,\s*/', (string) ($row['tags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: []
            ))),
            'is_active'         => $this->publish,
        ] + $this->payloads->legacyColumns($typeKey, $built['content'], $built['answer_key']);

        if ($this->isDuplicate($school, $attributes)) {
            $this->skipped++;
            $this->errors[] = ['line' => $line, 'messages' => ['An identical question already exists — skipped.']];

            return;
        }

        DB::transaction(fn () => $school->questionBanks()->create($attributes));

        $this->imported++;
    }

    /**
     * Translate the flat spreadsheet columns into the nested `payload` shape
     * QuestionPayloadBuilder expects from the authoring form.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function payloadFor(string $typeKey, array $row): array
    {
        $choices = $this->choiceValues($row);

        return match ($typeKey) {
            'mcq_single' => [
                'choices' => $this->indexedChoices($choices, 'c'),
                // 1-based in the sheet; a teacher counting options starts at 1.
                'answer'  => 'c' . $this->answerIndex((string) ($row['answer'] ?? '1')),
            ],
            'mcq_multi' => [
                'choices' => $this->indexedChoices($choices, 'c'),
                'answer'  => array_map(
                    fn ($n) => 'c' . $this->answerIndex(trim($n)),
                    preg_split('/\s*,\s*/', (string) ($row['answer'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: []
                ),
                'partial_credit' => true,
            ],
            'true_false' => [
                'answer' => (string) ($row['answer'] ?? 'true'),
            ],
            'match_following' => $this->matchPayload((string) ($row['pairs'] ?? '')),
            'ordering' => [
                'items' => $this->indexedChoices($this->pipeList((string) ($row['sequence'] ?? '')), 'i'),
            ],
            'fill_blanks' => [
                'template' => (string) ($row['question'] ?? ''),
                'answer'   => $this->blankMap((string) ($row['blanks'] ?? '')),
            ],
            'short_answer' => [
                'answer' => (string) ($row['accepted'] ?? ''),
            ],
            'paragraph' => [
                'min_words' => 0,
                'max_words' => 500,
            ],
            'comprehension' => [
                'passage_html' => (string) ($row['question'] ?? ''),
            ],
            default => [],
        };
    }

    /** "Dog=Puppy | Cat=Kitten" → left/right lists plus the pairing. */
    private function matchPayload(string $raw): array
    {
        $left = [];
        $right = [];
        $answer = [];
        $n = 0;

        foreach ($this->pipeList($raw) as $pair) {
            if (!str_contains($pair, '=')) {
                continue;
            }

            [$l, $r] = array_map('trim', explode('=', $pair, 2));

            if ($l === '' || $r === '') {
                continue;
            }

            $n++;
            $left[] = ['id' => 'l' . $n, 'html' => $l];
            $right[] = ['id' => 'r' . $n, 'html' => $r];
            $answer['l' . $n] = 'r' . $n;
        }

        return ['left' => $left, 'right' => $right, 'answer' => $answer, 'distractors' => []];
    }

    /** "1: France | 2: Paris, paris" → [1 => 'France', 2 => 'Paris, paris'] */
    private function blankMap(string $raw): array
    {
        $out = [];

        foreach ($this->pipeList($raw) as $chunk) {
            if (!str_contains($chunk, ':')) {
                continue;
            }

            [$n, $accepted] = array_map('trim', explode(':', $chunk, 2));

            if (ctype_digit($n) && $accepted !== '') {
                $out[(int) $n] = $accepted;
            }
        }

        return $out;
    }

    /**
     * The option texts for a row, from either template generation.
     *
     * Prefers the new pipe-separated `choices` column, and falls back to the
     * old template's option_a … option_d. Schools have existing files built
     * against that older layout, and silently rejecting them would make this
     * upgrade look like a regression to the one person who kept a spreadsheet.
     *
     * @param array<string, mixed> $row
     * @return array<int, string>
     */
    private function choiceValues(array $row): array
    {
        $choices = $this->pipeList((string) ($row['choices'] ?? ''));

        if ($choices !== []) {
            return $choices;
        }

        $legacy = [];
        foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $letter) {
            $value = trim((string) ($row['option_' . $letter] ?? ''));
            if ($value !== '') {
                $legacy[] = $value;
            }
        }

        return $legacy;
    }

    /**
     * Resolve an answer reference to a 1-based option index.
     *
     * Accepts "2" (the new template) and "B" (the old one, where the answer was
     * a letter). Both have to work for the same reason as choiceValues().
     */
    private function answerIndex(string $raw): int
    {
        $raw = trim($raw);

        if ($raw === '') {
            return 1;
        }

        if (ctype_digit($raw)) {
            return max(1, (int) $raw);
        }

        // 'A' => 1, 'B' => 2 …
        $letter = strtoupper($raw[0]);

        if ($letter >= 'A' && $letter <= 'Z') {
            return ord($letter) - ord('A') + 1;
        }

        return 1;
    }

    /** @return array<int, array{id: string, html: string}> */
    private function indexedChoices(array $values, string $prefix): array
    {
        $out = [];
        foreach (array_values($values) as $i => $value) {
            $out[] = ['id' => $prefix . ($i + 1), 'html' => $value];
        }

        return $out;
    }

    /** @return array<int, string> */
    private function pipeList(string $raw): array
    {
        return array_values(array_filter(
            array_map('trim', explode('|', $raw)),
            static fn ($v) => $v !== ''
        ));
    }

    /**
     * Find or create the topic named in the row, so an import can populate the
     * topic tree rather than requiring it to exist first.
     *
     * Accepts a path — "Algebra > Quadratics > Factorising" — and creates each
     * missing level, returning the deepest. Until this parsed the separator,
     * every imported value became another top-level chapter however it was
     * written, which is how a bank ends up with a flat list of hundreds of
     * chapters that nobody is ever going to curate by hand.
     *
     * Levels past QuestionTopic::MAX_DEPTH are folded into the last one allowed
     * rather than rejecting the row: the question and its tag are worth more
     * than the extra grain, and failing an import over a stray separator is a
     * bad trade.
     */
    private function resolveTopic(School $school, int $subjectId, string $name): ?int
    {
        // ">" and "›" only. An author writing the path by hand types ">", the
        // page renders "›", and a value copied back out of it carries that.
        //
        // Deliberately NOT "/": "Speaking/Listening" and "Pass/Fail" are real
        // topic names, and splitting one into a two-level tree corrupts the
        // bank silently — the row still imports, just filed somewhere nobody
        // asked for. An undocumented separator is not worth that.
        $segments = collect(preg_split('/\s*[>›]\s*/u', trim($name)))
            ->map(fn ($part) => trim($part))
            ->filter()
            ->take(QuestionTopic::MAX_DEPTH)
            ->values();

        if ($segments->isEmpty()) {
            return null;
        }

        $parentId = null;

        foreach ($segments as $segment) {
            $parentId = QuestionTopic::firstOrCreate(
                [
                    'school_id'  => $school->id,
                    'subject_id' => $subjectId,
                    'name'       => $segment,
                    'parent_id'  => $parentId,
                ],
                ['code' => Str::slug($segment)]
            )->id;
        }

        return $parentId;
    }

    /**
     * Duplicate detection on a normalised fingerprint of what makes a question
     * "the same" — not on a raw JSON comparison, which MySQL re-orders on
     * storage so the string never matches.
     *
     * @param array<string, mixed> $attributes
     */
    private function isDuplicate(School $school, array $attributes): bool
    {
        $fingerprint = $this->fingerprint($attributes['question'], $attributes['answer_key']);

        return $school->questionBanks()
            ->where('school_class_id', $attributes['school_class_id'])
            ->where('subject_id', $attributes['subject_id'])
            ->where('question_type', $attributes['question_type'])
            ->get(['id', 'question', 'answer_key'])
            ->contains(fn ($q) => $this->fingerprint($q->question, $q->answer_key ?? []) === $fingerprint);
    }

    private function fingerprint(?string $question, array $answerKey): string
    {
        $text = Str::lower(preg_replace('/\s+/', ' ', trim(strip_tags((string) $question))));

        // Recursive ksort so key order never affects the hash.
        $normalize = function (array $data) use (&$normalize): array {
            ksort($data);
            foreach ($data as $k => $v) {
                if (is_array($v)) {
                    $data[$k] = $normalize($v);
                }
            }

            return $data;
        };

        return md5($text . '|' . json_encode($normalize($answerKey)));
    }

    /** @param array<string, mixed> $row */
    private function isBlank(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Services\OnlineExam\Types\QuestionType;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Turns the authoring form's flat request input into the `content` /
 * `answer_key` pair a question type expects, then hands it to that type's own
 * validateDefinition() for the final say.
 *
 * Keeping this out of the controller matters because the same translation is
 * needed by three callers — the form, the CSV importer and the JSON importer —
 * and it is the step most likely to grow a per-type quirk.
 *
 * Choice ids are generated here rather than in the browser so a form replayed
 * without JavaScript, or a CSV row, still produces stable identifiers.
 */
class QuestionPayloadBuilder
{
    public function __construct(private readonly QuestionTypeRegistry $types)
    {
    }

    /**
     * @param array<string, mixed> $input the `payload` sub-array of the request
     * @return array{content: array<string, mixed>, answer_key: array<string, mixed>}
     */
    public function build(string $typeKey, array $input): array
    {
        $type = $this->types->get($typeKey);

        [$content, $answerKey] = match ($typeKey) {
            'mcq_single'      => $this->mcqSingle($input),
            'mcq_multi'       => $this->mcqMulti($input),
            'true_false'      => $this->trueFalse($input),
            'match_following' => $this->matchFollowing($input),
            'ordering'        => $this->ordering($input),
            'fill_blanks'     => $this->fillBlanks($input),
            'short_answer'    => $this->shortAnswer($input),
            'paragraph'       => $this->paragraph($input),
            'comprehension'   => $this->comprehension($input),
            default           => throw new InvalidArgumentException("No payload builder for [{$typeKey}]."),
        };

        // The type is the authority on whether this is gradable at all.
        $type->validateDefinition($content, $answerKey);

        return ['content' => $content, 'answer_key' => $answerKey];
    }

    /** The legacy MCQ columns, so old readers keep working during the transition. */
    public function legacyColumns(string $typeKey, array $content, array $answerKey): array
    {
        if ($typeKey === 'mcq_single') {
            $options = [];
            foreach ($content['choices'] ?? [] as $choice) {
                $options[$choice['id']] = $choice['html'];
            }

            return [
                'options'        => $options,
                'correct_answer' => (string) ($answerKey['choice'] ?? ''),
            ];
        }

        // Non-single-choice types have no meaningful legacy form. Store an
        // empty map rather than null: the column is NOT NULL on the deployed
        // schema and a null would fail the insert.
        return ['options' => [], 'correct_answer' => ''];
    }

    // ─────────────────────────── per-type builders ───────────────────────────

    private function mcqSingle(array $input): array
    {
        $choices = $this->choiceList($input['choices'] ?? []);

        return [
            ['choices' => $choices],
            ['choice' => (string) ($input['answer'] ?? '')],
        ];
    }

    private function mcqMulti(array $input): array
    {
        $choices = $this->choiceList($input['choices'] ?? []);
        $answer = array_values(array_filter(array_map(
            'strval',
            (array) ($input['answer'] ?? [])
        ), static fn ($v) => $v !== ''));

        sort($answer);

        return [
            [
                'choices'        => $choices,
                'partial_credit' => $this->bool($input['partial_credit'] ?? true),
            ],
            ['choices' => $answer],
        ];
    }

    private function trueFalse(array $input): array
    {
        return [
            [
                'true_label'  => (string) ($input['true_label'] ?? 'True'),
                'false_label' => (string) ($input['false_label'] ?? 'False'),
            ],
            ['value' => $this->bool($input['answer'] ?? null)],
        ];
    }

    private function matchFollowing(array $input): array
    {
        $left = $this->choiceList($input['left'] ?? [], 'l');
        $right = $this->choiceList($input['right'] ?? [], 'r');

        $pairs = [];
        foreach ((array) ($input['answer'] ?? []) as $leftId => $rightId) {
            $leftId = trim((string) $leftId);
            $rightId = trim((string) $rightId);

            if ($leftId !== '' && $rightId !== '') {
                $pairs[$leftId] = $rightId;
            }
        }

        $distractors = array_values(array_filter(
            array_map('strval', (array) ($input['distractors'] ?? [])),
            static fn ($v) => $v !== ''
        ));

        return [
            ['left' => $left, 'right' => $right, 'distractors' => $distractors],
            ['pairs' => $pairs],
        ];
    }

    private function ordering(array $input): array
    {
        // Items are authored IN the correct order; the key is simply that order.
        $items = $this->choiceList($input['items'] ?? [], 'i');

        return [
            ['items' => $items],
            ['order' => array_column($items, 'id')],
        ];
    }

    private function fillBlanks(array $input): array
    {
        $template = (string) ($input['template'] ?? '');

        $blanks = [];
        foreach ((array) ($input['answer'] ?? []) as $n => $accepted) {
            // Accepts either a comma-separated string from the form or a real
            // list from the JSON importer.
            $list = is_array($accepted)
                ? $accepted
                : preg_split('/\s*,\s*/', (string) $accepted, -1, PREG_SPLIT_NO_EMPTY);

            $list = array_values(array_filter(
                array_map(static fn ($v) => trim((string) $v), (array) $list),
                static fn ($v) => $v !== ''
            ));

            if ($list !== []) {
                $blanks[(string) $n] = $list;
            }
        }

        $widths = [];
        foreach (array_keys($blanks) as $n) {
            $widths[] = ['n' => (int) $n, 'width' => 12];
        }

        return [
            ['template' => $template, 'blanks' => $widths],
            [
                'blanks'      => $blanks,
                'ignore_case' => $this->bool($input['ignore_case'] ?? true),
                'trim'        => $this->bool($input['trim'] ?? true),
            ],
        ];
    }

    private function shortAnswer(array $input): array
    {
        $accepted = $input['answer'] ?? [];

        if (!is_array($accepted)) {
            $accepted = preg_split('/\s*,\s*/', (string) $accepted, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        $accepted = array_values(array_filter(
            array_map(static fn ($v) => trim((string) $v), $accepted),
            static fn ($v) => $v !== ''
        ));

        return [
            [
                'max_length'  => (int) ($input['max_length'] ?? 200),
                'placeholder' => (string) ($input['placeholder'] ?? ''),
            ],
            [
                'accepted'    => $accepted,
                'ignore_case' => $this->bool($input['ignore_case'] ?? true),
            ],
        ];
    }

    private function paragraph(array $input): array
    {
        return [
            [
                'min_words'   => (int) ($input['min_words'] ?? 0),
                'max_words'   => (int) ($input['max_words'] ?? 500),
                'rubric_html' => (string) ($input['rubric_html'] ?? ''),
            ],
            [],
        ];
    }

    private function comprehension(array $input): array
    {
        return [
            ['passage_html' => (string) ($input['passage_html'] ?? '')],
            [],
        ];
    }

    // ───────────────────────────────── helpers ─────────────────────────────────

    /**
     * Normalise a repeater into [{id, html}], generating ids for new rows.
     *
     * Existing rows keep the id they arrived with — renumbering them would
     * invalidate the answer key of every question already authored, and every
     * stored student response referencing it.
     *
     * @return array<int, array{id: string, html: string}>
     */
    private function choiceList(mixed $rows, string $prefix = 'c'): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $out = [];
        $index = 0;

        foreach ($rows as $key => $row) {
            $index++;

            if (is_array($row)) {
                $id = trim((string) ($row['id'] ?? ''));
                $html = (string) ($row['html'] ?? '');
            } else {
                // A flat list: the array key is the id (the A/B/C/D form posts
                // this shape), the value is the text.
                $id = trim((string) $key);
                $html = (string) $row;
            }

            if (trim(strip_tags($html)) === '' && trim($html) === '') {
                continue; // an empty repeater row the author left blank
            }

            if ($id === '' || is_numeric($id)) {
                $id = $prefix . $index;
            }

            $out[] = ['id' => $id, 'html' => $html];
        }

        // Guard against an author (or an import) producing duplicate ids, which
        // would make the answer key ambiguous.
        $seen = [];
        foreach ($out as $i => $choice) {
            if (isset($seen[$choice['id']])) {
                $out[$i]['id'] = $choice['id'] . '_' . Str::lower(Str::random(4));
            }
            $seen[$out[$i]['id']] = true;
        }

        return $out;
    }

    private function bool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(
            Str::lower(trim((string) $value)),
            ['1', 'true', 'yes', 'y', 'on', 't'],
            true
        );
    }
}

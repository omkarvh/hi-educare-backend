<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Types\ComprehensionType;
use App\Services\OnlineExam\Types\FillBlanksType;
use App\Services\OnlineExam\Types\MatchFollowingType;
use App\Services\OnlineExam\Types\McqMultiType;
use App\Services\OnlineExam\Types\McqSingleType;
use App\Services\OnlineExam\Types\OrderingType;
use App\Services\OnlineExam\Types\ParagraphType;
use App\Services\OnlineExam\Types\QuestionType;
use App\Services\OnlineExam\Types\ShortAnswerType;
use App\Services\OnlineExam\Types\TrueFalseType;
use RuntimeException;

/**
 * Lookup for the question types. Adding a type is one line in $types plus the
 * class itself — no migration, no controller change, no Blade change (the
 * authoring form is generated from the type's own schema()).
 *
 * P0 registers the three types the module can already express. The remaining
 * six (match_following, ordering, fill_blanks, short_answer, paragraph,
 * comprehension) land in P1 against this same contract.
 */
class QuestionTypeRegistry
{
    /**
     * The registered types, in authoring-menu order.
     *
     * This list is the entire cost of adding a type — the authoring form, the
     * importer columns and the validation all come from the class's own
     * schema().
     *
     * @var array<int, class-string<QuestionType>>
     */
    private const TYPES = [
        McqSingleType::class,
        McqMultiType::class,
        TrueFalseType::class,
        MatchFollowingType::class,
        OrderingType::class,
        FillBlanksType::class,
        ShortAnswerType::class,
        ParagraphType::class,
        ComprehensionType::class,
    ];

    /** @var array<string, QuestionType>|null */
    private ?array $resolved = null;

    /** @return array<string, QuestionType> keyed by type key */
    public function all(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $out = [];
        foreach (self::TYPES as $class) {
            /** @var QuestionType $instance */
            $instance = app($class);
            $out[$instance->key()] = $instance;
        }

        return $this->resolved = $out;
    }

    public function has(?string $key): bool
    {
        return $key !== null && array_key_exists($key, $this->all());
    }

    /**
     * @throws RuntimeException when the key is not registered — a question row
     *                          carrying an unknown type is a data problem that
     *                          must surface loudly, never be graded as wrong.
     */
    public function get(?string $key): QuestionType
    {
        $types = $this->all();

        if ($key === null || !isset($types[$key])) {
            throw new RuntimeException("Unknown online-exam question type [{$key}].");
        }

        return $types[$key];
    }

    /** The type for a stored question, defaulting to the legacy MCQ shape. */
    public function for(QuestionBank $question): QuestionType
    {
        return $this->get($question->question_type ?: 'mcq_single');
    }

    /** The default for a brand-new question. */
    public function defaultKey(): string
    {
        return 'mcq_single';
    }

    /** @return array<string, string> key => label, for form selects */
    public function options(): array
    {
        return collect($this->all())
            ->map(static fn (QuestionType $t) => $t->label())
            ->all();
    }

    /** @return array<int, string> */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    /**
     * Types that can be placed on a paper directly — i.e. everything except the
     * comprehension container, whose children are what actually get answered.
     *
     * @return array<string, string>
     */
    public function assignableOptions(): array
    {
        return collect($this->all())
            ->reject(fn (QuestionType $t) => $t->key() === 'comprehension')
            ->map(fn (QuestionType $t) => $t->label())
            ->all();
    }

    /**
     * Types a machine can score. A paper made only of these returns a final
     * mark the moment it is submitted; anything else routes to the grading
     * queue, and the authoring UI says so.
     *
     * @return array<int, string>
     */
    public function autoGradableKeys(): array
    {
        return collect($this->all())
            ->filter(fn (QuestionType $t) => $t->isAutoGradable())
            ->keys()
            ->all();
    }
}

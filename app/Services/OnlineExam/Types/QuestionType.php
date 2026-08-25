<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;

/**
 * One implementation per question type. Everything type-specific — how a
 * question is authored, validated, shown to a student, and graded — lives
 * behind this contract, so adding a type is one class plus one registry line,
 * never a migration and never a controller edit.
 *
 * Same self-describing plugin shape the payment and SMS gateway registries in
 * this codebase already use.
 *
 * SECURITY: studentPayload() is the ONLY sanctioned way to build a question for
 * a live attempt. It must never emit the answer key, and no caller may
 * substitute $question->toArray() for it. There is a test asserting this for
 * every registered type.
 */
interface QuestionType
{
    /** Stable storage key, e.g. 'mcq_single'. Never renamed once shipped. */
    public function key(): string;

    /** Human label for the authoring UI and reports. */
    public function label(): string;

    /**
     * Describes the authoring form and the importer columns. Drives generated
     * UI so a new type needs no Blade work.
     *
     * @return array<string, mixed>
     */
    public function schema(): array;

    /**
     * Throw an InvalidArgumentException if this content/answer pair could never
     * be graded (no choices, key pointing at a choice that does not exist, …).
     *
     * @param array<string, mixed> $content
     * @param array<string, mixed> $answerKey
     */
    public function validateDefinition(array $content, array $answerKey): void;

    /**
     * Coerce whatever arrived over the wire into this type's canonical response
     * shape, or null when the student effectively answered nothing.
     *
     * Must tolerate the legacy scalar shape ("A") as well as the new structured
     * one, because in-flight attempts and older app builds still send it.
     *
     * @return array<string, mixed>|null
     */
    public function normalizeResponse(mixed $raw): ?array;

    /** False for types that always need a human (paragraph, open short answer). */
    public function isAutoGradable(): bool;

    /**
     * The student-facing question. MUST NOT include the answer key.
     *
     * @param string|null $seed non-null enables deterministic option shuffling;
     *                          the same seed must always yield the same order,
     *                          so a mid-exam refresh does not reshuffle
     * @return array<string, mixed>
     */
    public function studentPayload(QuestionBank $question, ?string $seed = null): array;

    /**
     * @param array<string, mixed>|null $response already normalized
     */
    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult;

    /**
     * The post-submission review shape: question, the student's response, and
     * the correct answer. Only ever rendered after an attempt is submitted and
     * only when the exam's hide_solutions setting allows it.
     *
     * @param array<string, mixed>|null $response
     * @return array<string, mixed>
     */
    public function reviewPayload(QuestionBank $question, ?array $response): array;
}

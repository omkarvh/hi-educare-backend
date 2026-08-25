<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;

/**
 * Shared plumbing for the choice-based types: reading the stored content,
 * stripping answer data out of it, and shuffling deterministically.
 */
abstract class AbstractQuestionType implements QuestionType
{
    public function isAutoGradable(): bool
    {
        return true;
    }

    /**
     * The question fields every type exposes to a student, with nothing
     * type-specific and nothing that hints at the answer.
     *
     * @return array<string, mixed>
     */
    protected function baseStudentPayload(QuestionBank $question): array
    {
        return [
            'id'            => $question->id,
            'code'          => $question->code,
            'question_type' => $this->key(),
            'question'      => $question->question,
            'marks'         => (float) $question->marks,
            // difficulty is intentionally ABSENT here. Telling a student a
            // question is Hard before they read it measurably changes whether
            // they attempt it; practice mode adds it back explicitly.
            'attachments'   => $this->attachments($question),
        ];
    }

    /**
     * Media attached to this question, as signed short-lived URLs.
     *
     * Available to every type, which is the point of modelling audio and video
     * as attachments rather than as their own question types: a listening
     * comprehension can be an MCQ, a video prompt can be a short answer.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function attachments(QuestionBank $question): array
    {
        if (!$question->relationLoaded('attachments') && !$question->exists) {
            return [];
        }

        return $question->attachments->map(fn ($attachment) => [
            'id'      => $attachment->id,
            'kind'    => $attachment->kind,
            'url'     => $attachment->url,
            'caption' => $attachment->caption,
            'mime'    => $attachment->mime,
        ])->all();
    }

    /**
     * Choices as stored: a list of ['id' => 'A', 'html' => '…'].
     *
     * @return array<int, array{id: string, html: string}>
     */
    protected function choices(QuestionBank $question): array
    {
        $content = $question->content;
        $choices = is_array($content) ? ($content['choices'] ?? []) : [];

        if (!is_array($choices)) {
            return [];
        }

        $out = [];
        foreach ($choices as $choice) {
            if (!is_array($choice) || !isset($choice['id'])) {
                continue;
            }

            $out[] = [
                'id'   => (string) $choice['id'],
                'html' => (string) ($choice['html'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return array<int, string> */
    protected function choiceIds(QuestionBank $question): array
    {
        return array_map(static fn ($c) => $c['id'], $this->choices($question));
    }

    /**
     * Deterministic shuffle: the same (seed, question) always produces the same
     * order, so a refresh mid-exam leaves the paper exactly as the student left
     * it. Ordering by a hash rather than mt_srand keeps this from disturbing
     * global RNG state, which matters because the same request also generates
     * tokens.
     *
     * @param array<int, array{id: string, html: string}> $choices
     * @return array<int, array{id: string, html: string}>
     */
    protected function shuffleChoices(array $choices, ?string $seed, int $questionId): array
    {
        if ($seed === null || $seed === '' || $choices === []) {
            return $choices;
        }

        usort($choices, static function ($a, $b) use ($seed, $questionId) {
            return strcmp(
                md5($seed . ':' . $questionId . ':' . $a['id']),
                md5($seed . ':' . $questionId . ':' . $b['id'])
            );
        });

        return $choices;
    }

    /**
     * Normalize a scalar answer to a trimmed string, treating empty as "not
     * answered". Shared by every type that reads a single key off the wire.
     */
    protected function scalar(mixed $raw): ?string
    {
        if (is_array($raw) || is_object($raw)) {
            return null;
        }

        if ($raw === null) {
            return null;
        }

        $value = trim((string) $raw);

        return $value === '' ? null : $value;
    }
}

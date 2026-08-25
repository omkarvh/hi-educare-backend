<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Support;

use RuntimeException;

/**
 * A student may not do this to this paper right now.
 *
 * Carries an HTTP status so the web and API callers can render the same
 * decision in their own idiom without re-deriving it — the previous code had
 * the two surfaces disagreeing (the web silently redirected on a double submit
 * where the API returned 409, and the API skipped the time-window check that
 * the web enforced).
 */
class AttemptNotAllowed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 403,
        public readonly string $reason = 'not_allowed',
    ) {
        parent::__construct($message);
    }

    public static function noSession(): self
    {
        return new self('Student is not enrolled in the current academic session.', 404, 'no_session');
    }

    public static function wrongClass(): self
    {
        return new self('This exam is not for your class or section.', 403, 'wrong_class');
    }

    public static function notPublished(): self
    {
        return new self('This exam is not available yet.', 403, 'not_published');
    }

    public static function notStarted(): self
    {
        return new self('This exam has not started yet.', 403, 'not_started');
    }

    public static function ended(): self
    {
        return new self('This exam has already ended.', 403, 'ended');
    }

    public static function alreadySubmitted(): self
    {
        return new self('You have already submitted this exam.', 409, 'already_submitted');
    }

    public static function attemptsExhausted(int $max): self
    {
        return new self("You have used all {$max} attempt(s) for this exam.", 403, 'attempts_exhausted');
    }

    public static function timeOver(): self
    {
        return new self('Submission failed — the exam time is over.', 422, 'time_over');
    }

    public static function noQuestions(): self
    {
        return new self('This exam has no questions yet.', 422, 'no_questions');
    }
}

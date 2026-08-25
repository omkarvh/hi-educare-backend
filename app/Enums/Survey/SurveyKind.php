<?php

namespace App\Enums\Survey;

/**
 * The UI preset a survey was created as. Purely a builder/labelling hint — all
 * three run on the same engine underneath (a poll is a one-question survey; a
 * feedback form is a survey with rating questions + a recurrence schedule).
 * String-backed so a new preset never needs a migration.
 */
enum SurveyKind: string
{
    case Survey = 'survey';
    case Poll = 'poll';
    case FeedbackForm = 'feedback_form';

    public function label(): string
    {
        return match ($this) {
            self::Survey => 'Survey',
            self::Poll => 'Poll',
            self::FeedbackForm => 'Feedback form',
        };
    }

    /** @return array<string, string> value => label, for <select> options. */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $case) => $carry + [$case->value => $case->label()],
            []
        );
    }
}

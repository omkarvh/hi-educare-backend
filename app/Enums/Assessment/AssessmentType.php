<?php

namespace App\Enums\Assessment;

/**
 * How a continuous assessment is classified. String-backed so new types can
 * be added without a database migration. Drives analytics filters.
 */
enum AssessmentType: string
{
    case Quiz = 'quiz';
    case Test = 'test';
    case Oral = 'oral';
    case Practical = 'practical';
    case Assignment = 'assignment';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Quiz => 'Quiz',
            self::Test => 'Test',
            self::Oral => 'Oral',
            self::Practical => 'Practical',
            self::Assignment => 'Assignment',
            self::Other => 'Other',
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

<?php

namespace App\Enums\Assessment;

/**
 * Record-only note of how the test was conducted. The app is never involved
 * in delivery; this is metadata for reporting only.
 */
enum ConductedVia: string
{
    case Paper = 'paper';
    case Oral = 'oral';
    case OnlineExam = 'online_exam';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Paper => 'Paper',
            self::Oral => 'Oral',
            self::OnlineExam => 'Online Exam module',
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

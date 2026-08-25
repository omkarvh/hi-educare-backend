<?php

namespace App\Enums\Survey;

/**
 * The kinds of question the survey engine can render, score and aggregate.
 * String-backed so adding a type is a one-line change, never a migration.
 *
 * How each answer is stored on survey_answers:
 *   rating                       → rating_value (int; scale/star/nps configured in options)
 *   single_choice / dropdown     → option_ids (single id)
 *   multi_choice                 → option_ids (many ids)
 *   yes_no                       → option_ids (a fixed 2-option set) OR rating_value 0/1
 *   short_text / long_text       → text_value
 *   date                         → date_value
 *   section_break                → not answerable; a layout divider only
 */
enum QuestionType: string
{
    case Rating = 'rating';
    case SingleChoice = 'single_choice';
    case MultiChoice = 'multi_choice';
    case Dropdown = 'dropdown';
    case YesNo = 'yes_no';
    case ShortText = 'short_text';
    case LongText = 'long_text';
    case Date = 'date';
    case SectionBreak = 'section_break';

    public function label(): string
    {
        return match ($this) {
            self::Rating => 'Rating scale',
            self::SingleChoice => 'Single choice',
            self::MultiChoice => 'Multiple choice',
            self::Dropdown => 'Dropdown',
            self::YesNo => 'Yes / No',
            self::ShortText => 'Short text',
            self::LongText => 'Paragraph',
            self::Date => 'Date',
            self::SectionBreak => 'Section heading',
        };
    }

    /** Does this type require a list of options in the builder? */
    public function needsOptions(): bool
    {
        return in_array($this, [self::SingleChoice, self::MultiChoice, self::Dropdown], true);
    }

    /** Is this an answerable question (vs a layout-only element)? */
    public function isAnswerable(): bool
    {
        return $this !== self::SectionBreak;
    }

    /** Numeric answers we can average/aggregate directly. */
    public function isNumeric(): bool
    {
        return in_array($this, [self::Rating, self::YesNo], true);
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

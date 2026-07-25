<?php

namespace App\Landing\Sections;

class WhyUsSplitSection extends SectionType
{
    public static function key(): string { return 'why_us_split'; }
    public static function label(): string { return 'Why Us (Split)'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-thumbs-up'; }
    public static function blurb(): string { return 'Image beside numbered reasons — the classic why-choose-us layout.'; }

    public static function defaultTitle(): ?string { return 'Built for Real Schools. {Really.}'; }

    public static function defaults(): array
    {
        return [
            'image' => '',
            'points' => [
                ['title' => 'Truly all-in-one', 'description' => 'Fees, attendance, exams, transport and communication in one system — no add-on charges.'],
                ['title' => 'Made for parents too', 'description' => 'Dedicated parent app keeps families engaged without extra work for staff.'],
                ['title' => 'You own your data', 'description' => 'Full exports and backups anytime — no lock-in.'],
            ],
            'cta_text' => 'Start Free Trial',
            'cta_link' => '/register',
        ];
    }
}

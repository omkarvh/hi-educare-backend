<?php

namespace App\Landing\Sections;

class FaqSection extends SectionType
{
    public static function key(): string { return 'faq'; }
    public static function label(): string { return 'FAQ Section'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-question-circle'; }
    public static function blurb(): string { return 'Collapsible accordion for frequently asked questions.'; }

    protected static function thumbPattern(): array
    {
        return [['r',14,14,92,10,4,'b'], ['r',14,29,92,10,4,'c'], ['r',14,44,92,22,4,'a'], ['r',20,50,70,4,2,'b'], ['r',20,57,52,4,2,'b']];
    }
}

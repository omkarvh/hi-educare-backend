<?php

namespace App\Landing\Sections;

class PricingSection extends SectionType
{
    public static function key(): string { return 'pricing'; }
    public static function label(): string { return 'Pricing Table'; }
    public static function group(): string { return 'Conversion'; }
    public static function icon(): string { return 'fa-tags'; }
    public static function blurb(): string { return 'Comparison tables for your subscription plans.'; }

    protected static function thumbPattern(): array
    {
        return [['r',14,14,26,52,4,'b'], ['r',47,10,26,60,4,'a'], ['r',80,14,26,52,4,'b'], ['r',18,22,18,4,2,'c'], ['r',51,18,18,4,2,'b'], ['r',84,22,18,4,2,'c'], ['r',18,54,18,6,3,'c'], ['r',51,58,18,6,3,'b'], ['r',84,54,18,6,3,'c']];
    }
}

<?php

namespace App\Landing\Sections;

class StatsCounterSection extends SectionType
{
    public static function key(): string { return 'stats_counter'; }
    public static function label(): string { return 'Statistics Counter'; }
    public static function group(): string { return 'Social proof'; }
    public static function icon(): string { return 'fa-chart-line'; }
    public static function blurb(): string { return 'Animated number counters to show off your achievements.'; }

    protected static function thumbPattern(): array
    {
        return [['r',12,26,20,16,3,'a'], ['r',40,26,20,16,3,'a'], ['r',68,26,20,16,3,'a'], ['r',96,26,12,16,3,'a'], ['r',12,48,20,4,2,'c'], ['r',40,48,20,4,2,'c'], ['r',68,48,20,4,2,'c'], ['r',96,48,12,4,2,'c']];
    }
}

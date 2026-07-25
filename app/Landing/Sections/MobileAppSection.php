<?php

namespace App\Landing\Sections;

class MobileAppSection extends SectionType
{
    public static function key(): string { return 'mobile_app'; }
    public static function label(): string { return 'Mobile App Section'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-mobile-alt'; }
    public static function blurb(): string { return 'Promote your mobile app with download buttons.'; }

    protected static function thumbPattern(): array
    {
        return [['r',14,20,50,7,3,'a'], ['r',14,32,40,5,2,'c'], ['r',14,41,34,4,2,'b'], ['r',14,52,26,9,4,'a'], ['r',78,10,28,60,6,'a'], ['r',82,16,20,44,2,'b'], ['c',92,64,3,'b']];
    }
}

<?php

namespace App\Landing\Sections;

class PanelPreviewSection extends SectionType
{
    public static function key(): string { return 'panel_preview'; }
    public static function label(): string { return 'Panel Preview'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-desktop'; }
    public static function blurb(): string { return 'Showcase admin and parent panel screenshots.'; }
}

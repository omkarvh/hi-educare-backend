<?php

namespace App\Landing\Sections;

class KnowledgeBaseSection extends SectionType
{
    public static function key(): string { return 'knowledge_base'; }
    public static function label(): string { return 'Knowledge Base / Resources'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-book'; }
    public static function blurb(): string { return 'Help center or resource links grid.'; }
}

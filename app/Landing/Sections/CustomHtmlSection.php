<?php

namespace App\Landing\Sections;

class CustomHtmlSection extends SectionType
{
    public static function key(): string { return 'custom_html'; }
    public static function label(): string { return 'Custom HTML (Visual Editor)'; }
    public static function group(): string { return 'Advanced'; }
    public static function icon(): string { return 'fa-code'; }
    public static function blurb(): string { return 'Custom HTML section with a visual rich text editor (Summernote).'; }

    public static function defaultTitle(): ?string { return 'Custom HTML Block'; }

    public static function defaults(): array
    {
        return [
            'custom_html' => '<div class="text-center py-5"><h3>Custom HTML Section</h3><p class="text-muted">Edit this section to add your own custom HTML content.</p></div>',
            'container_type' => 'container',
            'padding_y' => 'py-5',
        ];
    }
}

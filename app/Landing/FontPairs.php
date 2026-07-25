<?php

namespace App\Landing;

/**
 * Curated public-site font pairs (setting: front_font_pair).
 * Deliberately a short list, not a free Google Fonts picker.
 */
final class FontPairs
{
    public const DEFAULT = 'poppins-nunito';

    /** @return array<string, array{label: string, head: string, body: string, query: string}> */
    public static function all(): array
    {
        return [
            'poppins-nunito' => [
                'label' => 'Poppins + Nunito (default)',
                'head' => "'Poppins', sans-serif",
                'body' => "'Nunito', sans-serif",
                'query' => 'poppins:400,600,700,800|nunito:400,600,700,800',
            ],
            'outfit-jakarta' => [
                'label' => 'Outfit + Plus Jakarta Sans (tech)',
                'head' => "'Outfit', sans-serif",
                'body' => "'Plus Jakarta Sans', sans-serif",
                'query' => 'outfit:400,600,700,800|plus-jakarta-sans:400,600,700,800',
            ],
            'playfair-nunito' => [
                'label' => 'Playfair Display + Nunito (classic)',
                'head' => "'Playfair Display', serif",
                'body' => "'Nunito', sans-serif",
                'query' => 'playfair-display:600,700,800|nunito:400,600,700,800',
            ],
        ];
    }

    /** @return array{label: string, head: string, body: string, query: string} */
    public static function get(?string $key): array
    {
        return self::all()[$key] ?? self::all()[self::DEFAULT];
    }
}

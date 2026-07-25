<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

/**
 * Curated typography pairings. A theme picks a pairing key; the public layout
 * resolves it to heading/body font stacks + the Google Fonts URL to load.
 * Adding a new pairing here instantly makes it available to every template.
 */
class FontPairings
{
    /**
     * @return array<string, array{label: string, heading: string, body: string, google: ?string}>
     */
    public static function all(): array
    {
        return [
            'heritage' => [
                'label'   => 'Heritage (Playfair + Inter)',
                'heading' => "'Playfair Display', Georgia, 'Times New Roman', serif",
                'body'    => "'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif",
                'google'  => 'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap',
            ],
            'academic' => [
                'label'   => 'Academic (Georgia + Outfit)',
                'heading' => "Georgia, 'Times New Roman', serif",
                'body'    => "'Outfit', system-ui, -apple-system, 'Segoe UI', sans-serif",
                'google'  => 'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap',
            ],
            'modern' => [
                'label'   => 'Modern (Sora + Inter)',
                'heading' => "'Sora', system-ui, sans-serif",
                'body'    => "'Inter', system-ui, -apple-system, sans-serif",
                'google'  => 'https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap',
            ],
            'elegant' => [
                'label'   => 'Elegant (Cormorant + Jost)',
                'heading' => "'Cormorant Garamond', Georgia, serif",
                'body'    => "'Jost', system-ui, sans-serif",
                'google'  => 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Jost:wght@300;400;500;600&display=swap',
            ],
        ];
    }

    /**
     * Resolve a pairing key to its definition (falls back to 'academic').
     *
     * @return array{label: string, heading: string, body: string, google: ?string}
     */
    public static function resolve(?string $key): array
    {
        $all = self::all();

        return $all[$key] ?? $all['academic'];
    }
}

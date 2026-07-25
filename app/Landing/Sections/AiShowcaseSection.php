<?php

namespace App\Landing\Sections;

class AiShowcaseSection extends SectionType
{
    public static function key(): string { return 'ai_showcase'; }
    public static function label(): string { return 'AI Assistant Showcase'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-robot'; }
    public static function blurb(): string { return 'Dark split with a chat preview and AI capability bullets.'; }

    public static function defaultTitle(): ?string { return "Your School's {AI Assistant}"; }
    public static function defaultSubtitle(): ?string { return 'Works 24x7'; }

    public static function defaults(): array
    {
        return [
            'bullets' => [
                ['icon' => 'fas fa-comments', 'title' => 'Answers parent queries instantly', 'desc' => 'Fees, timings, homework — without staff time.'],
                ['icon' => 'fas fa-chart-line', 'title' => 'Insights on demand', 'desc' => 'Ask about attendance trends or fee collection in plain language.'],
                ['icon' => 'fas fa-language', 'title' => 'Speaks your language', 'desc' => 'Multi-language chat out of the box.'],
            ],
            'sample_question' => 'When is the next fee installment due?',
            'sample_answer' => 'The next installment of Rs 4,500 is due on 5 August. Would you like the payment link?',
        ];
    }
}

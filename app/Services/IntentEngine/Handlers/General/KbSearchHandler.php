<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\General;

use App\Models\KnowledgeBase\KbArticle;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Illuminate\Support\Str;

class KbSearchHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'general.kb_search';
    }

    public function description(): string
    {
        return 'Search the school knowledge base/policies';
    }

    public function domain(): string
    {
        return 'general';
    }

    public function keywords(): array
    {
        return ['policy', 'rules', 'guidelines', 'how to', 'procedure', 'handbook'];
    }

    public function priority(): int
    {
        return 20; // Lower priority, acts as a fallback for general questions
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $query = $params->rawMessage;

        // Break the query into significant words for better matching. Without
        // this guard an all-short-word query would produce an empty WHERE group
        // and return arbitrary articles.
        $words = array_filter(
            explode(' ', str_replace(['?', '.', ','], '', $query)),
            fn ($w) => strlen($w) > 3
        );

        if (empty($words)) {
            return ['error' => 'I couldn\'t find any specific information about that in the school policies.'];
        }

        // Published articles for this school (incl. global platform articles),
        // restricted to what this audience is allowed to see.
        $articles = KbArticle::forSchool($schoolId)
            ->published()
            ->visibleTo(match ($portal) {
                'parent' => 'parent',
                'staff'  => 'staff',
                default  => 'admin',
            })
            ->where(function ($q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('title', 'like', "%{$word}%")
                      ->orWhere('content', 'like', "%{$word}%");
                }
            })
            ->limit(3)
            ->get();

        if ($articles->isEmpty()) {
            return ['error' => 'I couldn\'t find any specific information about that in the school policies.'];
        }

        return [
            'query' => $query,
            'data'  => $articles->map(fn($a) => [
                'title'   => $a->title,
                'content' => Str::limit(strip_tags($a->content), 250),
            ])->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return ''; // Return empty string so other handlers or fallback can take over
        }

        $lines = [
            "📚 **From the School Handbook:**",
            '',
        ];

        foreach ($data['data'] as $article) {
            $lines[] = "**{$article['title']}**";
            $lines[] = "_{$article['content']}_";
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}

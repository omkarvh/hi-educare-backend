<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\General;

use App\Models\Notice;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Handles notice/announcement queries:
 *   - "Latest notices"
 *   - "Any announcements?"
 *   - "Recent circulars"
 *   - "School news"
 */
class NoticesHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'notices.recent';
    }

    public function description(): string
    {
        return 'View recent notices, announcements, and circulars';
    }

    public function domain(): string
    {
        return 'general';
    }

    public function keywords(): array
    {
        return ['notice', 'notices', 'announcement', 'announcements', 'circular', 'news', 'bulletin'];
    }

    public function priority(): int
    {
        return 35;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $limit = $params->getEffectiveLimit(5);

        $query = Notice::where('school_id', $schoolId)
            ->where('published_at', '<=', Carbon::now())
            ->orderBy('published_at', 'desc')
            ->limit($limit);

        // Portal-specific filtering
        if ($this->isParentPortal($portal)) {
            $query->whereIn('recipient_type', ['all', 'student', 'parent']);
        } else {
            $query->whereIn('recipient_type', ['all', 'staff', 'teacher', 'admin']);
        }

        $notices = $query->get(['title', 'content', 'published_at', 'recipient_type']);

        if ($notices->isEmpty()) {
            return ['notices' => [], 'count' => 0];
        }

        return [
            'notices' => $notices->map(fn(Notice $n) => [
                'title'   => $n->title,
                'date'    => $n->published_at?->format('d M Y') ?? 'N/A',
                'preview' => Str::limit(strip_tags($n->content ?? ''), 120),
                'for'     => ucfirst($n->recipient_type ?? 'all'),
            ])->toArray(),
            'count' => $notices->count(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if ($data['count'] === 0) {
            return '📢 No recent notices found.';
        }

        $lines = [
            "📢 **Recent Notices** ({$data['count']})\n",
        ];

        foreach ($data['notices'] as $i => $notice) {
            $num = $i + 1;
            $lines[] = "**{$num}. {$notice['title']}**";
            $lines[] = "   📅 {$notice['date']} • 👤 For: {$notice['for']}";

            if (!empty($notice['preview'])) {
                $lines[] = "   _{$notice['preview']}_";
            }

            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}

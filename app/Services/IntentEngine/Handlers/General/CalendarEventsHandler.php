<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\General;

use App\Models\Event;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;
use Illuminate\Support\Str;

class CalendarEventsHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'general.calendar_events';
    }

    public function description(): string
    {
        return 'View upcoming school events, holidays, and calendar activities';
    }

    public function domain(): string
    {
        return 'general';
    }

    public function keywords(): array
    {
        return ['event', 'events', 'holiday', 'holidays', 'calendar', 'vacation', 'festival'];
    }

    public function priority(): int
    {
        return 30;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $limit = $params->getEffectiveLimit(5);
        $dateRange = $params->getEffectiveDateRange();
        
        // If a specific period was requested (e.g., "this month"), use it.
        // Otherwise, default to upcoming from today.
        if ($params->hasDateRange()) {
            $start = $dateRange->start;
            $end = $dateRange->end;
            $periodLabel = $dateRange->label;
        } else {
            $start = Carbon::today();
            $end = Carbon::today()->addMonths(3);
            $periodLabel = 'Upcoming';
        }

        $query = Event::where('school_id', $schoolId)
            ->where(function ($q) use ($start, $end) {
                // Event overlaps with the requested date range
                $q->whereBetween('start_date', [$start, $end])
                  ->orWhereBetween('end_date', [$start, $end])
                  ->orWhere(function ($q2) use ($start, $end) {
                      $q2->where('start_date', '<=', $start)
                         ->where('end_date', '>=', $end);
                  });
            })
            ->orderBy('start_date', 'asc')
            ->limit($limit);

        // Filter by user portal
        if ($this->isParentPortal($portal)) {
            $query->whereIn('applies_to', ['all', 'student']);
        } else {
            $query->whereIn('applies_to', ['all', 'staff', 'teacher']);
        }

        $events = $query->get();

        if ($events->isEmpty()) {
            return [
                'period' => $periodLabel,
                'count'  => 0,
                'data'   => [],
            ];
        }

        return [
            'period' => $periodLabel,
            'count'  => $events->count(),
            'data'   => $events->map(function ($e) {
                $isMultiDay = !$e->start_date->isSameDay($e->end_date);
                
                return [
                    'title'       => $e->title,
                    'type'        => $e->type, // 'event' or 'holiday'
                    'description' => Str::limit(strip_tags($e->description ?? ''), 100),
                    'date'        => $isMultiDay 
                        ? "{$e->start_date->format('d M')} - {$e->end_date->format('d M Y')}"
                        : $e->start_date->format('d M Y (D)'),
                    'is_multi'    => $isMultiDay,
                ];
            })->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "⚠️ {$data['error']}";
        }

        if ($data['count'] === 0) {
            return "🗓️ No events or holidays found for {$data['period']}.";
        }

        $lines = [
            "🗓️ **{$data['period']} Events & Holidays** ({$data['count']})\n",
        ];

        foreach ($data['data'] as $event) {
            $emoji = $event['type'] === 'holiday' ? '🏖️' : '🎉';
            $typeLabel = ucfirst($event['type']);

            $lines[] = "**{$emoji} {$event['title']}** ({$typeLabel})";
            $lines[] = "   📅 {$event['date']}";

            if (!empty($event['description'])) {
                $lines[] = "   _{$event['description']}_";
            }

            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}

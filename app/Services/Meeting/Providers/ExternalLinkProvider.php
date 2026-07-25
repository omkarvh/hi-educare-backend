<?php

declare(strict_types=1);

namespace App\Services\Meeting\Providers;

use App\Models\LiveClass;
use App\Models\User;
use App\Services\Meeting\AbstractMeetingProvider;

/**
 * External link — the teacher pastes a Zoom / Google Meet / Teams URL.
 *
 * We don't create or control the meeting, so attendance can't be tracked
 * automatically (auto_attendance = 'none'); the manual roll / self-mark path
 * covers it. The join surface is a plain redirect to the pasted URL.
 */
class ExternalLinkProvider extends AbstractMeetingProvider
{
    public function key(): string
    {
        return 'external_link';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'External Link (Zoom / Meet / Teams)',
            'flow'         => 'redirect',
            'capabilities' => [
                'auto_attendance' => 'none',
                'recordings'      => 'manual',
            ],
            'fields'      => [], // configured per-class, not per-school
            'setup_steps' => [
                'When scheduling a class, paste the full meeting URL from Zoom, Google Meet or Teams.',
                'Attendance for external links is recorded manually (teacher roll or student self-mark).',
            ],
        ]);
    }

    public function provision(LiveClass $liveClass): void
    {
        // The link comes straight from the schedule form; mirror it into join_url
        // for the provider-agnostic consumers without altering existing behaviour.
        if (! empty($liveClass->meeting_link) && empty($liveClass->join_url)) {
            $liveClass->join_url = $liveClass->meeting_link;
            $liveClass->save();
        }
    }

    public function hostJoinContext(LiveClass $liveClass, User $user): array
    {
        return ['mode' => 'redirect', 'url' => (string) ($liveClass->meeting_link ?? '')];
    }

    public function attendeeJoinContext(LiveClass $liveClass, User $user): array
    {
        return ['mode' => 'redirect', 'url' => (string) ($liveClass->meeting_link ?? '')];
    }
}

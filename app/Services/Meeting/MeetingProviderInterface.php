<?php

declare(strict_types=1);

namespace App\Services\Meeting;

use App\Models\LiveClass;
use App\Models\User;

/**
 * A live-class meeting provider (Jitsi, external link, Zoom, Google Meet, ...).
 *
 * Adding a provider = implement this interface + declare schema() + add one
 * catalog row (see the meeting_providers table). The rest of the system —
 * scheduling, the settings UI, join flows — is driven off schema()/capabilities()
 * so it never needs per-provider branching.
 */
interface MeetingProviderInterface
{
    /**
     * Stable catalog key, e.g. 'jitsi', 'external_link', 'zoom'.
     */
    public function key(): string;

    /**
     * Self-describing metadata that drives the settings UI and scheduling form.
     * Static so it can be read without instantiating (no credentials needed).
     *
     * @return array<string,mixed>
     */
    public static function schema(): array;

    /**
     * Provision the meeting for a freshly-saved (or updated) LiveClass:
     * set provider-specific fields (room_name, meeting_link, join_url,
     * provider_meeting_id, host_url, provider_meta) and persist them.
     *
     * Must be idempotent — safe to call again on an already-provisioned class.
     */
    public function provision(LiveClass $liveClass): void;

    /**
     * Join context for the host (teacher/moderator).
     *
     * @return array{mode:string, url?:string, embed?:array<string,mixed>}
     *   mode: 'embed' | 'redirect' | 'native_sdk'
     */
    public function hostJoinContext(LiveClass $liveClass, User $user): array;

    /**
     * Join context for an attendee (student/parent).
     *
     * @return array{mode:string, url?:string, embed?:array<string,mixed>}
     */
    public function attendeeJoinContext(LiveClass $liveClass, User $user): array;

    /**
     * Cancel/delete the underlying meeting when a class is removed.
     * No-op for providers that don't create a meeting via API.
     */
    public function cancelMeeting(LiveClass $liveClass): void;
}

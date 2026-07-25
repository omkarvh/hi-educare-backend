<?php

declare(strict_types=1);

namespace App\Services\Meeting\Providers;

use App\Models\LiveClass;
use App\Models\User;
use App\Services\JitsiService;
use App\Services\Meeting\AbstractMeetingProvider;

/**
 * Jitsi Meet — embedded iframe room. Self-hosted or 8x8 JaaS via JWT.
 *
 * Attendance is captured client-side from the embedded conference join/leave
 * events (see the room Blade), so auto_attendance = 'events'.
 */
class JitsiProvider extends AbstractMeetingProvider
{
    public function key(): string
    {
        return 'jitsi';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Jitsi Meet',
            'flow'         => 'embedded',
            'capabilities' => [
                'auto_attendance' => 'events',
                'recordings'      => 'manual',
            ],
            'fields' => [
                ['key' => 'domain',  'label' => 'Server Domain', 'help' => 'e.g. meet.jit.si or your self-hosted / 8x8 JaaS domain.', 'type' => 'text',     'required' => false],
                ['key' => 'app_id',  'label' => 'App ID (JaaS)', 'help' => 'Only for 8x8 JaaS / JWT-secured servers.',               'type' => 'text',     'required' => false],
                ['key' => 'secret',  'label' => 'App Secret',    'help' => 'JWT signing secret for JaaS / secured servers.',         'type' => 'password', 'required' => false],
            ],
            'setup_steps' => [
                'Leave blank to use the shared public server (limited — sign-in required).',
                'For reliable rooms, run a self-hosted Jitsi or use 8x8 JaaS and fill in the domain, App ID and secret.',
            ],
            'docs_url' => 'https://jaas.8x8.vc/',
        ]);
    }

    public function provision(LiveClass $liveClass): void
    {
        $jitsi = app(JitsiService::class);

        if (empty($liveClass->room_name)) {
            $liveClass->room_name = $jitsi->generateRoomName($liveClass);
        }

        // The joinable surface for Jitsi is our own moderated room page.
        $liveClass->meeting_link = route('school.study-center.live-classes.room', $liveClass);
        $liveClass->join_url = $liveClass->meeting_link;
        $liveClass->save();
    }

    public function hostJoinContext(LiveClass $liveClass, User $user): array
    {
        return $this->embedContext($liveClass, $user, true);
    }

    public function attendeeJoinContext(LiveClass $liveClass, User $user): array
    {
        return $this->embedContext($liveClass, $user, false);
    }

    private function embedContext(LiveClass $liveClass, User $user, bool $isModerator): array
    {
        // Prefer the school's own Jitsi credentials; fall back to platform config.
        $jitsi = app(JitsiService::class)->usingCredentials($this->credentials);

        return [
            'mode'  => 'embed',
            'embed' => [
                'domain'    => $jitsi->getJitsiDomain(),
                'room_name' => $liveClass->room_name ?? '',
                'jwt'       => $jitsi->generateJwt($user, $liveClass->room_name ?? '', $isModerator),
                'moderator' => $isModerator,
            ],
        ];
    }
}

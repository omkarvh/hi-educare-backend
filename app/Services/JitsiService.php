<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LiveClass;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Str;

class JitsiService
{
    protected string $domain;
    protected string $appId;
    protected string $secret;

    public function __construct()
    {
        $this->domain = config('services.jitsi.domain', 'meet.jit.si');
        $this->appId = config('services.jitsi.app_id', '');
        $this->secret = config('services.jitsi.secret', '');
    }

    /**
     * Return a copy configured with a school's own Jitsi credentials, falling
     * back to the platform defaults for any value the school left blank.
     *
     * @param array<string,mixed> $credentials
     */
    public function usingCredentials(array $credentials): self
    {
        $clone = clone $this;

        if (! empty($credentials['domain'])) {
            $clone->domain = (string) $credentials['domain'];
        }
        if (! empty($credentials['app_id'])) {
            $clone->appId = (string) $credentials['app_id'];
        }
        if (! empty($credentials['secret'])) {
            $clone->secret = (string) $credentials['secret'];
        }

        return $clone;
    }

    /**
     * Generate a unique room name for a live class.
     */
    public function generateRoomName(LiveClass $liveClass): string
    {
        $className = Str::slug($liveClass->schoolClass->name ?? 'class');
        $subjectName = Str::slug($liveClass->subject->name ?? 'subject');
        
        return sprintf(
            'school-%d-%s-%s-%s',
            $liveClass->school_id,
            $className,
            $subjectName,
            Str::random(8)
        );
    }

    /**
     * Generate Jitsi JWT token for a user.
     */
    public function generateJwt(User $user, string $roomName, bool $isModerator): string
    {
        if (empty($this->appId) || empty($this->secret)) {
            return '';
        }

        $now = time();
        
        $payload = [
            'iss' => $this->appId,
            'sub' => $this->domain,
            'aud' => $this->appId,
            'nbf' => $now - 10,
            'exp' => $now + 7200, // 2 hours validity
            'room' => $roomName,
            'context' => [
                'user' => [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'email' => $user->email ?? '',
                    'avatar' => '',
                    'affiliation' => $isModerator ? 'owner' : 'member',
                ],
                'features' => [
                    'livestreaming' => true,
                    'recording' => true,
                    'transcription' => false,
                    'outbound-call' => false,
                ]
            ]
        ];

        // A malformed/too-short school-supplied secret must not 500 the room.
        // Fall back to an unsigned join (works on open servers) and log it.
        try {
            return JWT::encode($payload, $this->secret, 'HS256');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Jitsi JWT generation failed: ' . $e->getMessage());

            return '';
        }
    }

    /**
     * Get the Jitsi domain.
     */
    public function getJitsiDomain(): string
    {
        return $this->domain;
    }
}

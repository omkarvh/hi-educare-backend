<?php

declare(strict_types=1);

namespace App\Services\Meeting;

/**
 * Shared plumbing for meeting providers: schema defaults + capability helpers.
 *
 * Concrete providers call self::mergeSchema([...]) from their static schema()
 * so every provider advertises a complete, uniform shape even when it only
 * overrides a couple of keys.
 */
abstract class AbstractMeetingProvider implements MeetingProviderInterface
{
    /**
     * Credentials as stored for the school (decrypted), or [] for providers
     * that need none (jitsi public / external link).
     *
     * @var array<string,mixed>
     */
    protected array $credentials;

    /**
     * @param array<string,mixed> $credentials
     */
    public function __construct(array $credentials = [])
    {
        $this->credentials = $credentials;
    }

    /**
     * Default schema shape merged under each provider's overrides.
     *
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    protected static function mergeSchema(array $overrides): array
    {
        $defaults = [
            'display_name' => 'Provider',
            'flow'         => 'embedded',        // 'embedded' | 'redirect' | 'native_sdk'
            'capabilities' => [
                'api_create_meeting' => false,   // provider creates the meeting via API
                'auto_attendance'    => 'none',  // 'events' | 'webhook' | 'report_api' | 'none'
                'recordings'         => 'none',  // 'api' | 'manual' | 'none'
                'host_key_separate'  => false,   // distinct host vs join URLs
            ],
            'fields'      => [],                 // per-school credential fields (same shape as gateways)
            'setup_steps' => [],
            'docs_url'    => null,
            'needs_credentials' => false,        // true → school must configure before use
        ];

        // Shallow-merge capabilities so a provider can override just one flag.
        $capabilities = array_merge($defaults['capabilities'], $overrides['capabilities'] ?? []);

        return array_merge($defaults, $overrides, ['capabilities' => $capabilities]);
    }

    /**
     * Convenience: the auto-attendance strategy this provider supports.
     */
    public function attendanceMode(): string
    {
        return static::schema()['capabilities']['auto_attendance'] ?? 'none';
    }

    /**
     * Default: nothing to cancel (providers with no API-created meeting).
     * Providers that create meetings (Zoom, Meet, ...) override this.
     */
    public function cancelMeeting(\App\Models\LiveClass $liveClass): void
    {
        // no-op
    }
}

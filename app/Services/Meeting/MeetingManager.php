<?php

declare(strict_types=1);

namespace App\Services\Meeting;

use App\Models\School;
use App\Services\Meeting\Providers\ExternalLinkProvider;
use App\Services\Meeting\Providers\JitsiProvider;
use App\Services\Meeting\Providers\ZoomProvider;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Resolves the meeting provider to use for a school / live class.
 *
 * Registry-driven so adding a provider is one class + one alias entry + one
 * catalog row. Mirrors GatewayManager for payments.
 */
class MeetingManager
{
    /**
     * Canonical key => provider class.
     *
     * @var array<string,class-string<MeetingProviderInterface>>
     */
    protected array $providers = [
        'jitsi'         => JitsiProvider::class,
        'external_link' => ExternalLinkProvider::class,
        'zoom'          => ZoomProvider::class,
    ];

    /**
     * Legacy / synonym keys => canonical key. 'external' is the value stored in
     * the existing live_classes.provider column and the schedule form.
     *
     * @var array<string,string>
     */
    protected array $aliases = [
        'external' => 'external_link',
    ];

    /**
     * Normalise a provider key (handles legacy aliases).
     */
    public function canonicalKey(string $key): string
    {
        return $this->aliases[$key] ?? $key;
    }

    /**
     * @return class-string<MeetingProviderInterface>|null
     */
    public function providerClass(string $key): ?string
    {
        return $this->providers[$this->canonicalKey($key)] ?? null;
    }

    /**
     * Instantiate a provider by key with the given (already-decrypted) creds.
     *
     * @param array<string,mixed> $credentials
     */
    public function make(string $key, array $credentials = []): ?MeetingProviderInterface
    {
        $class = $this->providerClass($key);
        if (! $class) {
            return null;
        }

        return new $class($credentials);
    }

    /**
     * The active provider for a class, honouring the per-class choice first,
     * then the school default, then the platform default (Jitsi).
     */
    public function forSchool(School $school, ?string $preferredKey = null): MeetingProviderInterface
    {
        // 1. Per-class provider choice.
        if ($preferredKey) {
            $provider = $this->make($preferredKey, $this->schoolCredentials($school, $preferredKey));
            if ($provider) {
                return $provider;
            }
        }

        // 2. School default.
        $default = $this->defaultKeyForSchool($school);
        if ($default) {
            $provider = $this->make($default, $this->schoolCredentials($school, $default));
            if ($provider) {
                return $provider;
            }
        }

        // 3. Platform default — Jitsi with global config.
        return new JitsiProvider();
    }

    /**
     * The catalog of active providers with their self-describing schema,
     * for the settings UI and scheduling form.
     *
     * @return array<int,array{key:string,name:string,schema:array<string,mixed>}>
     */
    public function catalog(): array
    {
        $out = [];
        $rows = DB::table('meeting_providers')->where('is_active', true)->get();

        foreach ($rows as $row) {
            $class = $this->providerClass($row->key);
            if (! $class) {
                continue; // catalog row without a code implementation yet
            }
            $out[] = [
                'key'    => $row->key,
                'name'   => $row->name,
                'schema' => $class::schema(),
            ];
        }

        return $out;
    }

    /**
     * The providers to offer a teacher when scheduling: credential-free ones
     * (Jitsi, External Link) are always available; credentialed ones (Zoom, ...)
     * only once the school has enabled them.
     *
     * @return array<int,array{key:string,name:string,needs_link:bool,flow:string,is_default:bool}>
     */
    public function optionsForSchool(School $school): array
    {
        $enabledKeys = DB::table('school_meeting_provider as smp')
            ->join('meeting_providers as mp', 'mp.id', '=', 'smp.meeting_provider_id')
            ->where('smp.school_id', $school->id)
            ->where('smp.is_active', true)
            ->pluck('mp.key')
            ->all();

        $defaultKey = $this->defaultKeyForSchool($school);

        $options = [];
        foreach ($this->catalog() as $entry) {
            $schema = $entry['schema'];
            $needsCreds = (bool) ($schema['needs_credentials'] ?? false);

            if ($needsCreds && ! in_array($entry['key'], $enabledKeys, true)) {
                continue; // hide credentialed providers the school hasn't set up
            }

            $flow = $schema['flow'] ?? 'embedded';
            $apiCreates = (bool) ($schema['capabilities']['api_create_meeting'] ?? false);

            $options[] = [
                'key'        => $entry['key'],
                'name'       => $schema['display_name'] ?? $entry['name'],
                'needs_link' => $flow === 'redirect' && ! $apiCreates, // only manual-link providers
                'flow'       => $flow,
                'is_default' => $entry['key'] === $defaultKey,
            ];
        }

        return $options;
    }

    /**
     * The school's default provider key, or null if none configured.
     */
    public function defaultKeyForSchool(School $school): ?string
    {
        $row = DB::table('school_meeting_provider as smp')
            ->join('meeting_providers as mp', 'mp.id', '=', 'smp.meeting_provider_id')
            ->where('smp.school_id', $school->id)
            ->where('smp.is_active', true)
            ->where('smp.is_default', true)
            ->orderByDesc('smp.updated_at')
            ->value('mp.key');

        return $row ?: null;
    }

    /**
     * Decrypted per-school credentials for a provider (empty if none/unset).
     *
     * @return array<string,mixed>
     */
    public function schoolCredentials(School $school, string $key): array
    {
        $canonical = $this->canonicalKey($key);

        $raw = DB::table('school_meeting_provider as smp')
            ->join('meeting_providers as mp', 'mp.id', '=', 'smp.meeting_provider_id')
            ->where('smp.school_id', $school->id)
            ->where('mp.key', $canonical)
            ->where('smp.is_active', true)
            ->value('smp.credentials');

        if (! $raw) {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($raw), true);
        } catch (\Throwable $e) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}

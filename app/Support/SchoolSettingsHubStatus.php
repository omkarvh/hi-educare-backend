<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Computes setup-completion for the SCHOOL Settings Command Center.
 *
 * Mirrors App\Support\SettingsHubStatus but scopes every check to the logged-in
 * user's School (columns/relations) instead of the platform Setting store.
 *
 * A section is "tracked" when its config/school_settings_hub.php entry declares a
 * `required` list of sentinels (all resolved here). Untracked sections are ignored.
 * Every check is defensive: any missing column/relation simply reads as
 * "not configured" rather than throwing.
 */
class SchoolSettingsHubStatus
{
    /**
     * @return array{tracked:int, done:int, percent:int, attention:array<int,array>, status:array<string,bool>}
     */
    public static function summary(): array
    {
        return once(function () {
            $school = Auth::user()?->school;

            $status = [];      // key => bool (done)
            $attention = [];   // sections tracked but not done

            foreach (config('school_settings_hub.groups', []) as $group) {
                foreach (($group['sections'] ?? []) as $key => $section) {
                    if (empty($section['required'])) {
                        continue; // untracked
                    }

                    $done = true;
                    foreach ((array) $section['required'] as $req) {
                        if (!self::check($req, $school)) {
                            $done = false;
                            break;
                        }
                    }

                    $status[$key] = $done;

                    if (!$done) {
                        $attention[] = [
                            'key'   => $key,
                            'label' => $section['label'],
                            'icon'  => $section['icon'] ?? 'fas fa-cog',
                        ];
                    }
                }
            }

            $tracked = count($status);
            $done    = count(array_filter($status));

            return [
                'tracked'   => $tracked,
                'done'      => $done,
                'percent'   => $tracked ? (int) round($done / $tracked * 100) : 100,
                'attention' => $attention,
                'status'    => $status,
            ];
        });
    }

    /**
     * Resolve a single `required` sentinel against the school. Any failure to
     * read a column/relation is treated as "not configured".
     */
    private static function check(string $req, $school): bool
    {
        if (!$school) {
            return false;
        }

        try {
            return match ($req) {
                // Branding basics filled in.
                '@school_profile' => filled($school->logo) && filled($school->address),

                // SMTP host configured (mail_config is an array/json cast).
                '@mail_configured' => filled(data_get($school->mail_config, 'host')),

                // Telegram bot token present.
                '@telegram' => filled($school->telegram_bot_token),

                // At least one payment gateway attached to the school.
                '@active_gateway' => $school->gateways()
                    ->where('gateways.type', 'payment')
                    ->exists(),

                default => false,
            };
        } catch (\Throwable $e) {
            return false;
        }
    }
}

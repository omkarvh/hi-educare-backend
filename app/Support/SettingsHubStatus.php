<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Computes setup-completion for the Settings Command Center.
 *
 * A section is "tracked" when its config/settings_hub.php entry declares a
 * `required` list. Each requirement is either a Setting key (must be present
 * and not '0'/empty) or a sentinel handled here (@active_gateways, @sms_gateways).
 * Untracked sections (tools/workspaces) are ignored.
 */
class SettingsHubStatus
{
    /**
     * @return array{tracked:int, done:int, percent:int, attention:array<int,array>, status:array<string,bool>}
     */
    public static function summary(): array
    {
        return once(function () {
            $settings = Setting::all()->pluck('value', 'key');

            $filled = function (string $key) use ($settings): bool {
                $v = $settings[$key] ?? null;
                return $v !== null && $v !== '' && $v !== '0';
            };

            $status = [];      // key => bool (done)
            $attention = [];   // sections tracked but not done

            foreach (config('settings_hub.groups', []) as $group) {
                foreach (($group['sections'] ?? []) as $key => $section) {
                    if (empty($section['required'])) {
                        continue; // untracked
                    }

                    $done = true;
                    foreach ((array) $section['required'] as $req) {
                        $ok = match ($req) {
                            '@active_gateways' => self::hasActive(\App\Models\Gateway::class),
                            '@sms_gateways'    => self::hasActive(\App\Models\SmsGateway::class),
                            default            => $filled($req),
                        };
                        if (!$ok) {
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
     * True if the model's table has at least one active row. Defensive: any
     * schema/table issue simply means "not configured" rather than a crash.
     */
    private static function hasActive(string $model): bool
    {
        try {
            return $model::query()->where('is_active', true)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
}

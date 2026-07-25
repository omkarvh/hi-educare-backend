<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use Illuminate\Support\Facades\Cache;
use Spatie\Health\ResultStores\ResultStore;

/**
 * Turns Server Health self-test results into Telegram alerts — but only on
 * STATE TRANSITIONS (ok→failed sends one 🔴, failed→ok sends one ✅).
 * A check that keeps failing stays silent after its first alert, so it is
 * safe to call this after every health:check run (scheduler AND the page's
 * "Run Now" button) without spamming.
 *
 * Deliberately bypasses Spatie Health's own notification layer: that one is
 * mail-based, has no recovery message, and re-alerts on a timer instead of
 * on transitions.
 */
class HealthAlertEvaluator
{
    private const STATE_KEY = 'alerts:health:last-state';

    /** Spatie Status values treated as "failing". */
    private const FAILING = ['failed', 'crashed'];

    public function __construct(private AlertService $alerts)
    {
    }

    public function evaluate(): void
    {
        if (!class_exists(ResultStore::class) || !app()->bound(ResultStore::class)) {
            return;
        }

        $latest = app(ResultStore::class)->latestResults();
        if (!$latest) {
            return;
        }

        $current = [];
        foreach ($latest->storedCheckResults as $result) {
            $current[$result->name] = [
                'label'   => $result->label ?: $result->name,
                'status'  => $result->status,
                'message' => $result->notificationMessage ?: $result->shortSummary,
            ];
        }

        $previous = Cache::get(self::STATE_KEY, []);
        Cache::put(self::STATE_KEY, $current, now()->addDays(7));

        $newlyFailing = [];
        $recovered    = [];

        foreach ($current as $name => $check) {
            $isFailing  = in_array($check['status'], self::FAILING, true);
            $wasFailing = in_array($previous[$name]['status'] ?? 'ok', self::FAILING, true);

            if ($isFailing && !$wasFailing) {
                $newlyFailing[] = $check;
            } elseif (!$isFailing && $wasFailing && $check['status'] === 'ok') {
                $recovered[] = $check;
            }
        }

        if ($newlyFailing) {
            $lines = ['🔴 <b>Server Health — check failing</b>', ''];
            foreach ($newlyFailing as $check) {
                $lines[] = '❌ <b>' . e($check['label']) . '</b>';
                if (!empty($check['message'])) {
                    $lines[] = e(\Illuminate\Support\Str::limit($check['message'], 300));
                }
                $lines[] = '';
            }
            $lines[] = '🔗 ' . url('/superadmin/system-health');

            $this->alerts->send(AlertService::CATEGORY_HEALTH, implode("\n", $lines));
        }

        if ($recovered) {
            $names = implode(', ', array_map(fn ($c) => e($c['label']), $recovered));
            $this->alerts->send(
                AlertService::CATEGORY_HEALTH,
                "✅ <b>Server Health — recovered</b>\n{$names} back to healthy."
            );
        }
    }
}

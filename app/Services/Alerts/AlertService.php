<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Models\Setting;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Cache;

/**
 * Superadmin Telegram alerting — thin gate in front of
 * TelegramService::sendToSuperadmin() adding the two things raw sends lack:
 *
 *  1. Per-category opt-out via Setting keys (telegram_alert_{category},
 *     default ON so alerts flow as soon as the bot itself is configured).
 *  2. Cache-based dedup so a repeating condition alerts once per window
 *     instead of flooding the chat until the superadmin mutes the bot.
 *
 * Categories: health (self-test transitions), errors (log digest),
 * security (Phase 3: failed-login bursts, impersonation, .env edits).
 */
class AlertService
{
    public const CATEGORY_HEALTH   = 'health';
    public const CATEGORY_ERRORS   = 'errors';
    public const CATEGORY_SECURITY = 'security';

    public function __construct(private TelegramService $telegram)
    {
    }

    /**
     * Send an alert synchronously. Returns false when the category is
     * disabled, the dedup window is still open, or Telegram delivery failed
     * (never throws). Use from CLI/queue contexts.
     */
    public function send(string $category, string $message, ?string $dedupKey = null, int $dedupMinutes = 60): bool
    {
        if (!$this->enabled($category) || !$this->passDedup($category, $dedupKey, $dedupMinutes)) {
            return false;
        }

        return $this->telegram->sendToSuperadmin($message);
    }

    /**
     * Send an alert via the queue. Use from web requests: the enabled/dedup
     * checks run now (cheap), but the Telegram HTTP call happens on a worker
     * so a slow/down Telegram never delays the user's request.
     */
    public function sendQueued(string $category, string $message, ?string $dedupKey = null, int $dedupMinutes = 60): void
    {
        if (!$this->enabled($category) || !$this->passDedup($category, $dedupKey, $dedupMinutes)) {
            return;
        }

        dispatch(function () use ($message) {
            app(\App\Services\TelegramService::class)->sendToSuperadmin($message);
        });
    }

    /**
     * True when this alert may fire; claims the dedup slot as a side effect.
     */
    private function passDedup(string $category, ?string $dedupKey, int $dedupMinutes): bool
    {
        if ($dedupKey === null) {
            return true;
        }

        $cacheKey = "alerts:dedup:{$category}:" . md5($dedupKey);
        if (Cache::has($cacheKey)) {
            return false;
        }
        Cache::put($cacheKey, 1, now()->addMinutes($dedupMinutes));

        return true;
    }

    /**
     * Master switch (superadmin bot configured + enabled) AND the category
     * toggle. Missing setting = enabled, so new categories work by default.
     */
    public function enabled(string $category): bool
    {
        if (!$this->telegram->getSuperadminConfig()['enabled']) {
            return false;
        }

        $value = Setting::where('key', "telegram_alert_{$category}")->value('value');

        return $value === null || $value === '1';
    }
}

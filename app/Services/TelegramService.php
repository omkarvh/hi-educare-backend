<?php

namespace App\Services;

use App\Models\School;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private const API_BASE = 'https://api.telegram.org/bot';
    private const TIMEOUT_SECONDS = 10;
    private const RETRY_TIMES = 2;
    private const RETRY_SLEEP_MS = 500;

    /**
     * Send a message via Telegram Bot API.
     * Returns true on success, false on failure. Never throws.
     */
    public function sendMessage(string $botToken, string $chatId, string $message): bool
    {
        if (empty($botToken) || empty($chatId) || empty($message)) {
            Log::warning('TelegramService: Missing bot token, chat ID, or message.');
            return false;
        }

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
                ->post(self::API_BASE . $botToken . '/sendMessage', [
                    'chat_id'    => $chatId,
                    'text'       => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && ($response->json('ok') === true)) {
                return true;
            }

            Log::error('TelegramService: API returned error.', [
                'status'   => $response->status(),
                'response' => $response->json(),
                'chat_id'  => $chatId,
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('TelegramService: HTTP request failed.', [
                'error'   => $e->getMessage(),
                'chat_id' => $chatId,
            ]);
            return false;
        }
    }

    /**
     * Send a message to the Superadmin Telegram bot.
     */
    public function sendToSuperadmin(string $message): bool
    {
        $config = $this->getSuperadminConfig();

        if (!$config['enabled']) {
            return false;
        }

        return $this->sendMessage($config['bot_token'], $config['chat_id'], $message);
    }

    /**
     * Send a message to a School's Telegram bot.
     */
    public function sendToSchool(School $school, string $message): bool
    {
        if (!$school->telegram_enabled || empty($school->telegram_bot_token) || empty($school->telegram_chat_id)) {
            return false;
        }

        return $this->sendMessage($school->telegram_bot_token, $school->telegram_chat_id, $message);
    }

    /**
     * Validate a bot token by calling the getMe endpoint.
     *
     * @return array{ok: bool, bot_name: string|null, bot_username: string|null, error: string|null}
     */
    public function validateBotToken(string $token): array
    {
        if (empty($token)) {
            return ['ok' => false, 'bot_name' => null, 'bot_username' => null, 'error' => 'Token is empty.'];
        }

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->get(self::API_BASE . $token . '/getMe');

            if ($response->successful() && $response->json('ok') === true) {
                $result = $response->json('result');
                return [
                    'ok'           => true,
                    'bot_name'     => $result['first_name'] ?? 'Unknown',
                    'bot_username' => $result['username'] ?? 'Unknown',
                    'error'        => null,
                ];
            }

            return [
                'ok'           => false,
                'bot_name'     => null,
                'bot_username' => null,
                'error'        => $response->json('description') ?? 'Unknown error from Telegram.',
            ];
        } catch (\Exception $e) {
            return [
                'ok'           => false,
                'bot_name'     => null,
                'bot_username' => null,
                'error'        => 'Connection failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get the superadmin Telegram configuration from the settings table.
     *
     * @return array{enabled: bool, bot_token: string, chat_id: string}
     */
    public function getSuperadminConfig(): array
    {
        return Cache::remember('telegram_superadmin_config', 300, function (): array {
            $settings = Setting::whereIn('key', [
                'telegram_enabled',
                'telegram_bot_token',
                'telegram_chat_id',
            ])->pluck('value', 'key');

            return [
                'enabled'   => ($settings['telegram_enabled'] ?? '0') === '1',
                'bot_token' => $settings['telegram_bot_token'] ?? '',
                'chat_id'   => $settings['telegram_chat_id'] ?? '',
            ];
        });
    }

    /**
     * Clear cached superadmin Telegram config.
     */
    public function clearSuperadminConfigCache(): void
    {
        Cache::forget('telegram_superadmin_config');
    }
}

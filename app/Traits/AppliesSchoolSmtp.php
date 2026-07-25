<?php

namespace App\Traits;

use App\Models\School;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

trait AppliesSchoolSmtp
{
    /**
     * Dynamically apply the school's SMTP settings to the mailer.
     * This ensures that queued notifications use the school's private SMTP
     * instead of the platform defaults.
     *
     * @param School|null $school
     * @return void
     */
    protected function applySchoolSmtp(?School $school): void
    {
        // 1. Capture original global settings if not already cached
        // This ensures we can always "Reset to Global"
        static $originalConfig = null;

        if ($originalConfig === null) {
            $originalConfig = [
                'host'       => Config::get('mail.mailers.smtp.host'),
                'port'       => Config::get('mail.mailers.smtp.port'),
                'encryption' => Config::get('mail.mailers.smtp.encryption'),
                'username'   => Config::get('mail.mailers.smtp.username'),
                'password'   => Config::get('mail.mailers.smtp.password'),
                'from_addr'  => Config::get('mail.from.address'),
                'from_name'  => Config::get('mail.from.name'),
            ];
        }

        // 2. Default Case: Restore Global SMTP if no school or personal SMTP disabled
        if (!$school || !$school->mail_enabled || !is_array($school->mail_config)) {
            $this->restoreGlobalSmtp($originalConfig);
            return;
        }

        $config = $school->mail_config;

        // 3. Validate essential fields to prevent mailer crashes
        if (empty($config['host']) || empty($config['username']) || empty($config['password'])) {
            Log::warning("SaaS SMTP skipped: School [ID: {$school->id}] has incomplete mail_config. Falling back to Global.");
            $this->restoreGlobalSmtp($originalConfig);
            return;
        }

        // 4. Set global mail configuration at runtime
        Config::set('mail.mailers.smtp.host', $config['host']);
        Config::set('mail.mailers.smtp.port', $config['port'] ?? 587);
        Config::set('mail.mailers.smtp.encryption', $config['encryption'] ?? 'tls');
        Config::set('mail.mailers.smtp.username', $config['username']);
        Config::set('mail.mailers.smtp.password', $config['password']);

        // 5. Set the global 'From' address and name
        Config::set('mail.from.address', $config['from_address'] ?? $school->email);
        Config::set('mail.from.name', $config['from_name'] ?? $school->name);

        // 6. Force Laravel to re-read settings by purging the mailer instance
        Mail::purge('smtp');
    }

    /**
     * Restore the original global SMTP settings.
     */
    private function restoreGlobalSmtp(array $config): void
    {
        Config::set('mail.mailers.smtp.host', $config['host']);
        Config::set('mail.mailers.smtp.port', $config['port']);
        Config::set('mail.mailers.smtp.encryption', $config['encryption']);
        Config::set('mail.mailers.smtp.username', $config['username']);
        Config::set('mail.mailers.smtp.password', $config['password']);
        Config::set('mail.from.address', $config['from_addr']);
        Config::set('mail.from.name', $config['from_name']);

        Mail::purge('smtp');
    }
}

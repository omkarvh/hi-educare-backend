<?php

namespace App\Services\Comms;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/**
 * Reads the superadmin-owned platform Meta (WhatsApp) + DLT (SMS) credentials used
 * by the Communication Wallet sending path. Secrets are stored encrypted by
 * SuperAdmin\SettingController::updateCommsConfig() and decrypted here.
 */
class PlatformCommsConfig
{
    /**
     * Platform Meta Cloud config, or null when not fully configured. Shaped for
     * MetaWhatsAppGateway::sendTemplate() ($cfg requires phone_number_id + access_token).
     *
     * @return array{phone_number_id:string, access_token:string, api_version:string}|null
     */
    public function meta(): ?array
    {
        $s = Setting::whereIn('key', [
            'platform_meta_phone_number_id',
            'platform_meta_access_token',
            'platform_meta_api_version',
        ])->pluck('value', 'key');

        $phone = $s['platform_meta_phone_number_id'] ?? null;
        $token = $this->decrypt($s['platform_meta_access_token'] ?? null);

        if (empty($phone) || empty($token)) {
            return null;
        }

        return [
            'phone_number_id' => $phone,
            'access_token'    => $token,
            'api_version'     => $s['platform_meta_api_version'] ?? 'v21.0',
        ];
    }

    /**
     * Platform DLT SMS header/PE.
     *
     * @return array{sender_id:string, pe_id:string}
     */
    public function dlt(): array
    {
        $s = Setting::whereIn('key', ['platform_dlt_sender_id', 'platform_dlt_pe_id'])
            ->pluck('value', 'key');

        return [
            'sender_id' => (string) ($s['platform_dlt_sender_id'] ?? ''),
            'pe_id'     => (string) ($s['platform_dlt_pe_id'] ?? ''),
        ];
    }

    private function decrypt(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Crypt::decrypt($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

<?php
namespace App\Services;

use App\Models\SmsGateway;
use App\Services\SmsGateways\AbstractSmsGateway;
use App\Services\SmsGateways\SmsGatewayRegistry;
use Illuminate\Support\Facades\Log;

class SmsGatewayManager
{
    /**
     * Resolve the platform-default SMS gateway instance, or null when none
     * is configured. Class resolution goes through SmsGatewayRegistry, so a
     * row whose name matches no registered gateway logs an error instead of
     * throwing deep inside a notification send.
     */
    public function get(): ?AbstractSmsGateway
    {
        $gatewaySetting = SmsGateway::where('is_active', true)
            ->where('is_platform_default', true)
            ->first();

        if (!$gatewaySetting) {
            Log::error("CRITICAL: No active SMS gateway has been marked as the 'Platform Default'.");
            return null;
        }

        return $this->makeFor($gatewaySetting);
    }

    /**
     * Instantiate the gateway class for one sms_gateways row.
     */
    public function makeFor(SmsGateway $gatewaySetting): ?AbstractSmsGateway
    {
        $gateway = SmsGatewayRegistry::make($gatewaySetting->name, $gatewaySetting->credentials);

        if (!$gateway) {
            Log::error("SMS gateway [{$gatewaySetting->name}] has no registered gateway class.", [
                'known' => array_keys(SmsGatewayRegistry::map()),
            ]);
        }

        return $gateway;
    }
}

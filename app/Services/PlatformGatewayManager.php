<?php

namespace App\Services;

use App\Models\Gateway;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PlatformGatewayManager
{
    /**
     * Get ALL globally active payment gateways for the platform subscription checkout.
     * This method is used to show the choice to the School Admin.
     */
    public function getActivePlatformGateways(): \Illuminate\Support\Collection
    {
        Log::info("Fetching all active platform gateways.");

        return Gateway::where('type', 'payment')
            ->where('is_active', true)
            ->get();
    }

    /**
     * Get a specific platform gateway instance by name.
     */
    public function getInstanceByName(string $name): ?array
    {
        $gateway = Gateway::where('type', 'payment')
            ->where('name', $name)
            ->where('is_active', true)
            ->first();

        if (!$gateway) {
            return null;
        }

        $storedCredentials = $gateway->credentials ?? [];

        // Determine platform mode (sandbox/live) for subscription payments.
        $platformSettings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        $mode = $platformSettings->get('platform_payment_mode', 'sandbox');

        $className = "App\\Services\\Gateways\\{$gateway->name}Gateway";

        if (!class_exists($className)) {
            Log::error("Gateway class {$className} not found.");
            return null;
        }

        // Map stored credentials to the runtime shape via the gateway's own schema.
        $credentials = $className::runtimeCredentials($storedCredentials, $mode);

        return [
            'gateway' => new $className($credentials),
            'name' => $gateway->name,
            'credentials' => $credentials,
        ];
    }
}

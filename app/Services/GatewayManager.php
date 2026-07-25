<?php

namespace App\Services;

use App\Interfaces\PaymentGatewayInterface;
use App\Models\Gateway;
use App\Models\School;
use Illuminate\Support\Facades\Log;

class GatewayManager
{
    public function forSchool(School $school, string $type = 'payment'): ?array
    {
        Log::info("Attempting to find gateway for School ID: {$school->id}");

        // 1. Get the school's active mode
        $mode = $school->payment_mode ?? 'sandbox';
        Log::info("School {$school->id} payment mode is set to: {$mode}");

        $gatewaySetting = $school->gateways()->where('gateways.type', $type)->where('school_gateway.is_active', true)->first();

        $allCredentials = null;
        if ($gatewaySetting) {
            $allCredentials = is_string($gatewaySetting->pivot->credentials) ? json_decode($gatewaySetting->pivot->credentials, true) : $gatewaySetting->pivot->credentials;
            Log::info("Found school-specific gateway: {$gatewaySetting->name}");
        } else {
            Log::warning("No school-specific gateway found for School ID {$school->id}. Falling back to global default.");
            $gatewaySetting = Gateway::where('type', $type)->where('is_active', true)->first();
            if ($gatewaySetting) {
                $allCredentials = $gatewaySetting->credentials;
                Log::info("Using global gateway: {$gatewaySetting->name}");
            }
        }

        if (!$gatewaySetting) {
            Log::error("FATAL: No active payment gateway found for School ID: {$school->id} or globally.");
            return null;
        }

        $gatewayClass = "App\\Services\\Gateways\\" . ucfirst($gatewaySetting->name) . "Gateway";

        if (!class_exists($gatewayClass)) {
            throw new \Exception("Gateway class [{$gatewayClass}] does not exist.");
        }

        // 2. Map the school's stored credentials to the runtime shape this
        //    gateway expects, driven entirely by the gateway's own schema.
        $activeCredentials = $gatewayClass::runtimeCredentials($allCredentials ?? [], $mode);

        // 3. Fail fast if any credential the gateway declares as required is missing.
        $missing = [];
        foreach ($gatewayClass::requiredRuntimeKeys($mode) as $requiredKey) {
            if (empty($activeCredentials[$requiredKey])) {
                $missing[] = $requiredKey;
            }
        }
        if ($missing !== []) {
            Log::error("FATAL: {$mode} credentials for [{$gatewaySetting->name}] are incomplete for School ID: {$school->id}. Missing: " . implode(', ', $missing));
            return null;
        }

        return [
            'gateway' => new $gatewayClass($activeCredentials),
            'credentials' => $activeCredentials,
            'name' => $gatewaySetting->name,
        ];
    }
    /**
     * NEW HELPER: Get an instance of a single, specific gateway by its ID using its global keys.
     * This will be used by the SubscriptionController.
     */
    public function getInstanceById(int $gatewayId, string $mode = 'sandbox'): ?array
    {
        Log::info("Instantiating global gateway ID {$gatewayId} in {$mode} mode.");

        $gatewaySetting = Gateway::find($gatewayId);

        if (!$gatewaySetting) {
            Log::error("FATAL: Could not find gateway with ID: {$gatewayId}.");
            return null;
        }

        $allCredentials = $gatewaySetting->credentials;

        $gatewayClass = "App\\Services\\Gateways\\" . ucfirst($gatewaySetting->name) . "Gateway";
        if (!class_exists($gatewayClass)) {
            throw new \Exception("Gateway class [{$gatewayClass}] does not exist.");
        }

        $activeCredentials = $gatewayClass::runtimeCredentials($allCredentials ?? [], $mode);

        $missing = [];
        foreach ($gatewayClass::requiredRuntimeKeys($mode) as $requiredKey) {
            if (empty($activeCredentials[$requiredKey])) {
                $missing[] = $requiredKey;
            }
        }
        if ($missing !== []) {
            Log::error("FATAL: Global {$mode} credentials for [{$gatewaySetting->name}] are incomplete. Missing: " . implode(', ', $missing));
            return null;
        }

        return [
            'gateway' => new $gatewayClass($activeCredentials),
            'credentials' => $activeCredentials,
            'name' => $gatewaySetting->name,
        ];
    }
}

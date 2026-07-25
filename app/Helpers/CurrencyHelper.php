<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

if (!function_exists('platform_currency_code')) {
    /**
     * Get the global platform currency code.
     */
    function platform_currency_code(): string
    {
        return Cache::remember('platform_currency_code', 86400, function () {
            return Setting::where('key', 'currency_code')->value('value') ?? 'INR';
        });
    }
}

if (!function_exists('platform_currency_symbol')) {
    /**
     * Get the global platform currency symbol.
     */
    function platform_currency_symbol(): string
    {
        return Cache::remember('platform_currency_symbol', 86400, function () {
            return Setting::where('key', 'currency_symbol')->value('value') ?? '₹';
        });
    }
}

if (!function_exists('school_currency_code')) {
    /**
     * Get the currency code for a specific school, falling back to the platform code.
     */
    function school_currency_code($school = null): string
    {
        if ($school && !empty($school->currency_code)) {
            return $school->currency_code;
        }

        return platform_currency_code();
    }
}

if (!function_exists('school_currency_symbol')) {
    /**
     * Get the currency symbol for a specific school, falling back to the platform symbol.
     */
    function school_currency_symbol($school = null): string
    {
        if ($school && !empty($school->currency_symbol)) {
            return $school->currency_symbol;
        }

        return platform_currency_symbol();
    }
}

<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        '/webhooks/razorpay',
        'webhooks/sms/*', // SMS delivery-report callbacks (token-guarded)
        'auth/login-from-app',
        '/api/v1/biometric/push-log',
        'school/webhooks/*', // All webhook providers (PayU, Cashfree, etc.)
        'parent/fees/payment/payu/callback', // PayU surl/furl POST redirect
        'parent/fees/payment/cashfree/callback', // Cashfree return_url
    ];
}

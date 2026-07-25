<?php

use App\Models\Gateway;
use Illuminate\Support\Facades\Crypt;

Route::get('/debug-gateway', function () {
    try {
        $gateway = Gateway::where('name', 'Razorpay')->first();
        if (!$gateway) {
            return 'Gateway not found';
        }

        echo "<h2>Gateway Found: {$gateway->name}</h2>";
        echo "<pre>";
        echo "Raw Attributes Credentials: " . $gateway->getAttributes()['credentials'] . "\n";

        try {
            $decrypted = $gateway->credentials;
            echo "Decrypted Credentials: " . json_encode($decrypted, JSON_PRETTY_PRINT) . "\n";
        } catch (\Exception $e) {
            echo "Decryption Failed: " . $e->getMessage() . "\n";
        }

        echo "</pre>";
    } catch (\Exception $e) {
        echo "Error: " . $e->getMessage();
    }
});

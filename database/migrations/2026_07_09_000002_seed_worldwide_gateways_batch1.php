<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Worldwide gateway rollout — batch 1 (all `redirect` flow).
 * Each name maps to a self-describing class in app/Services/Gateways.
 * Schools fill in the actual credentials via the settings form, so we seed the
 * empty credential shape. IMPORTANT: encode with Crypt::encryptString(json_encode())
 * — the Gateway model casts credentials as `encrypted:array` (JSON); using
 * encrypt() would PHP-serialize and the cast would read it back as null.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $gateways = [
            'Paddle'     => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'public_key' => ''],
            'Iyzico'     => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => ''],
            'Mollie'     => ['live_key_secret' => '', 'sandbox_key_secret' => ''],
            'Payfast'    => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'passphrase' => ''],
            'Sslcommerz' => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => ''],
            'Midtrans'   => ['live_key_secret' => '', 'live_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_key_id' => ''],
            'Jazzcash'   => ['live_key_id' => '', 'live_key_secret' => '', 'live_salt' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_salt' => ''],
            'Instamojo'  => ['live_key_id' => '', 'live_key_secret' => '', 'live_salt' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_salt' => ''],
        ];

        foreach ($gateways as $name => $credentials) {
            if (DB::table('gateways')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('gateways')->insert([
                'name'        => $name,
                'type'        => 'payment',
                'credentials' => Crypt::encryptString(json_encode($credentials)),
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('gateways')->whereIn('name', [
            'Paddle', 'Iyzico', 'Mollie', 'Payfast', 'Sslcommerz', 'Midtrans', 'Jazzcash', 'Instamojo',
        ])->delete();
    }
};

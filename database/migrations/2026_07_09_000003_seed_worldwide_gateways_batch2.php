<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Worldwide gateway rollout — batch 2 (all `redirect` flow).
 * MercadoPago (LATAM), Tap (GCC), Paytm (India), Pesapal (East Africa),
 * Xendit (SEA aggregator), Checkout.com (global/MENA).
 * Encoded with Crypt::encryptString(json_encode()) to match the model's
 * `encrypted:array` cast — never encrypt() (that serializes → reads back null).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $gateways = [
            'Mercadopago' => ['live_key_secret' => '', 'live_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_key_id' => ''],
            'Tap'         => ['live_key_secret' => '', 'live_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_key_id' => ''],
            'Paytm'       => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'website' => ''],
            'Pesapal'     => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => ''],
            'Xendit'      => ['live_key_secret' => '', 'sandbox_key_secret' => '', 'webhook_token' => ''],
            'Checkoutcom' => ['live_key_secret' => '', 'live_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_key_id' => '', 'webhook_secret' => ''],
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
            'Mercadopago', 'Tap', 'Paytm', 'Pesapal', 'Xendit', 'Checkoutcom',
        ])->delete();
    }
};

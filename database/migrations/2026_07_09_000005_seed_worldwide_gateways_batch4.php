<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Worldwide gateway rollout — batch 4 (all `redirect` flow).
 * PhonePe (India), PayHere (Sri Lanka), CinetPay (Francophone Africa),
 * PayTabs (MENA), ToyyibPay (Malaysia), Moyasar (Saudi Arabia).
 * Encoded with Crypt::encryptString(json_encode()) to match the model's
 * `encrypted:array` cast — never encrypt() (serializes → reads back null).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $gateways = [
            'Phonepe'   => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'salt_index' => ''],
            'Payhere'   => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => ''],
            'Cinetpay'  => ['api_key' => '', 'site_id' => ''],
            'Paytabs'   => ['profile_id' => '', 'live_key_secret' => '', 'sandbox_key_secret' => '', 'region_endpoint' => ''],
            'Toyyibpay' => ['live_key_secret' => '', 'live_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_key_id' => ''],
            'Moyasar'   => ['live_key_secret' => '', 'sandbox_key_secret' => '', 'webhook_token' => ''],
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
            'Phonepe', 'Payhere', 'Cinetpay', 'Paytabs', 'Toyyibpay', 'Moyasar',
        ])->delete();
    }
};

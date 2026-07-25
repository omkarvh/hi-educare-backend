<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Worldwide gateway rollout — batch 3 (all `redirect` flow).
 * Square (US/global), Authorize.Net (US), Coinbase Commerce + NOWPayments
 * (crypto), PayMongo (Philippines), Billplz (Malaysia).
 * Encoded with Crypt::encryptString(json_encode()) to match the model's
 * `encrypted:array` cast — never encrypt() (serializes → reads back null).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $gateways = [
            'Square'           => ['live_key_secret' => '', 'live_key_id' => '', 'sandbox_key_secret' => '', 'sandbox_key_id' => '', 'webhook_secret' => ''],
            'Authorizenet'     => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'signature_key' => ''],
            'Coinbasecommerce' => ['api_key' => '', 'webhook_secret' => ''],
            'Nowpayments'      => ['live_key_secret' => '', 'sandbox_key_secret' => '', 'ipn_secret' => ''],
            'Paymongo'         => ['live_key_secret' => '', 'sandbox_key_secret' => '', 'webhook_secret' => ''],
            'Billplz'          => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'x_signature_key' => ''],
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
            'Square', 'Authorizenet', 'Coinbasecommerce', 'Nowpayments', 'Paymongo', 'Billplz',
        ])->delete();
    }
};
